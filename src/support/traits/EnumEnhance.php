<?php

declare(strict_types=1);

namespace Initearth\enum\think\support\traits;

use think\Container;
use think\facade\Lang;

/**
 * ThinkPHP 枚举增强 trait，默认使用 ThinkPHP 语言包读取描述。
 *
 * @phpstan-require-implements \BackedEnum
 *
 * @property-read string $name
 * @property-read int|string $value
 *
 * @method static list<static> cases()
 */
trait EnumEnhance
{
    public const string DEFAULT_LOCALIZATION_GROUP = 'enums';

    /**
     * @deprecated 请直接使用枚举原生只读属性 $name
     */
    #[\Deprecated(message: '请直接使用枚举原生只读属性 $name', since: '2.0')]
    public function name(): string
    {
        self::assertSupported();

        return $this->name;
    }

    /**
     * @deprecated 请直接使用枚举原生只读属性 $value
     */
    #[\Deprecated(message: '请直接使用枚举原生只读属性 $value', since: '2.0')]
    public function value(): int|string
    {
        self::assertSupported();

        return $this->value;
    }

    /**
     * 读取 ThinkPHP 语言包中的描述；未配置或容器未初始化时返回 null。
     * 可覆写此方法以适配其他多语言实现。
     */
    protected function translate(string $key): ?string
    {
        if (!class_exists(Lang::class) || !Container::getInstance()->has('lang')) {
            return null;
        }

        $value = Lang::get($key);

        return is_string($value) && $value !== $key ? $value : null;
    }

    public function description(string $localizationGroup = self::DEFAULT_LOCALIZATION_GROUP): string
    {
        self::assertSupported();

        $description = $this->normalizeTranslation($this->translate($this->localizationKey($localizationGroup)));

        if ($description === null) {
            $description = $this->normalizeTranslation($this->translate($this->legacyLocalizationKey($localizationGroup)));
        }

        return $description
            ?? ucwords(strtolower(str_replace('_', ' ', $this->name)));
    }

    private function normalizeTranslation(?string $value): ?string
    {
        return ($value === null || $value === '') ? null : $value;
    }

    /**
     * 组内键保留枚举类名和值的原始大小写，并用 i:/s: 区分整数与字符串值。
     */
    protected function localizationKey(string $localizationGroup): string
    {
        return strtolower($localizationGroup) . '.' . static::class . '.' . self::valueKey($this->value);
    }

    /**
     * 兼容 v1.0 及更早版本全小写的语言包键。
     */
    protected function legacyLocalizationKey(string $localizationGroup): string
    {
        return strtolower($localizationGroup . '.' . static::class . '.' . $this->value);
    }

    public function is(self $enum): bool
    {
        self::assertSupported();

        return $this === $enum;
    }

    public function isNot(self $enum): bool
    {
        return !$this->is($enum);
    }

    /**
     * @param list<self> $enums
     */
    public function isAny(array $enums): bool
    {
        self::assertSupported();

        return array_any($enums, fn(self $enum): bool => $this === $enum);
    }

    /**
     * @return list<string>
     */
    public static function names(): array
    {
        return self::index()['names'];
    }

    /**
     * @return list<int|string>
     */
    public static function values(): array
    {
        return self::index()['values'];
    }

    /**
     * 两种模式都区分大小写（枚举 case 名是标识符）；$strict=false 仅保留历史实现。
     */
    public static function hasName(string $name, bool $strict = true): bool
    {
        $index = self::index();

        return $strict
            ? isset($index['byName'][$name])
            : array_any($index['names'], static fn(string $item): bool => $item === $name);
    }

    /**
     * 默认严格匹配类型；$strict=false 保留旧版宽松比较，可能把 '1' 当作 1。
     * 当前模式下的歧义值始终返回 false，可用 hasAmbiguousValue() 单独判断。
     */
    public static function hasValue(int|string $value, bool $strict = true): bool
    {
        $index = self::index();
        if (self::isAmbiguous($index, $value, $strict)) {
            return false;
        }

        return $strict
            ? isset($index['byValue'][self::valueKey($value)])
            : array_any($index['values'], static fn(int|string $item): bool => $item == $value);
    }

    /**
     * 判断给定值在当前模式下是否命中多个 case。
     * $strict=true 表示存在重复的 backing value；$strict=false 表示宽松比较命中多个。
     */
    public static function hasAmbiguousValue(int|string $value, bool $strict = true): bool
    {
        return self::isAmbiguous(self::index(), $value, $strict);
    }

    public static function tryFromName(string $name): ?static
    {
        self::assertSupported();

        return array_find(static::cases(), static fn(self $case): bool => $case->name === $name);
    }

    public static function tryFromValue(int|string $value): ?static
    {
        $index = self::index();
        if (self::isAmbiguous($index, $value, true)) {
            return null;
        }

        return $index['byValue'][self::valueKey($value)] ?? null;
    }

    /**
     * 先按 name 匹配，再按 value 匹配；name 优先。
     */
    public static function tryGuess(int|string $key): ?static
    {
        return (is_string($key) ? self::tryFromName($key) : null)
            ?? self::tryFromValue($key);
    }

    public static function fromName(string $name): static
    {
        return self::tryFromName($name)
            ?? throw new \ValueError("$name is not a valid backing name for enum \"" . static::class . '"');
    }

    public static function fromValue(int|string $value): static
    {
        $index = self::index();
        if (self::isAmbiguous($index, $value, true)) {
            throw self::duplicateValueError($value);
        }

        return self::tryFromValue($value)
            ?? throw new \ValueError("$value is not a valid backing value for enum \"" . static::class . '"');
    }

    public static function guess(int|string $key): static
    {
        if (is_string($key)) {
            $case = self::tryFromName($key);
            if ($case !== null) {
                return $case;
            }
        }

        $index = self::index();
        if (self::isAmbiguous($index, $key, true)) {
            throw self::duplicateValueError($key);
        }

        return self::tryFromValue($key)
            ?? throw new \ValueError("$key is illegal for enum \"" . static::class . '"');
    }

    /**
     * @return list<array{name: string, value: int|string, description: string}>
     */
    public static function toArray(string $localizationGroup = self::DEFAULT_LOCALIZATION_GROUP): array
    {
        return array_map(
            fn(self $item): array => [
                'name'        => $item->name,
                'value'       => $item->value,
                'description' => $item->description($localizationGroup),
            ],
            array_values(self::index()['byName'])
        );
    }

    /**
     * 注意：PHP 数组会把纯数字字符串键转成整数，键类型可能与 $case->value 不同。
     *
     * @return array<int|string, string>
     */
    public static function toSelectArray(string $localizationGroup = self::DEFAULT_LOCALIZATION_GROUP): array
    {
        $duplicates = self::index()['duplicateValues'];
        if ($duplicates !== []) {
            throw new \LogicException(sprintf(
                'Enum "%s" has duplicate backing values (%s) and cannot be converted to a select array',
                static::class,
                implode(', ', $duplicates)
            ));
        }

        return array_reduce(self::toArray($localizationGroup), static function (array $carry, array $item): array {
            $carry[$item['value']] = $item['description'];

            return $carry;
        }, []);
    }

    /**
     * @return array{
     *     names: list<string>,
     *     values: list<int|string>,
     *     byName: array<string, static>,
     *     byValue: array<string, static>,
     *     duplicateValues: array<string, int|string>
     * }
     */
    private static function index(): array
    {
        /** @var array<string, array{names: list<string>, values: list<int|string>, byName: array<string, static>, byValue: array<string, static>, duplicateValues: array<string, int|string>}> $cache */
        static $cache = [];

        $class = static::class;
        if (isset($cache[$class])) {
            return $cache[$class];
        }

        self::assertBackedEnum($class);

        $names = [];
        $values = [];
        $byName = [];
        $byValue = [];
        $duplicateValues = [];

        foreach (static::cases() as $case) {
            $names[] = $case->name;
            $values[] = $case->value;
            $byName[$case->name] = $case;

            $key = self::valueKey($case->value);
            if (array_key_exists($key, $byValue)) {
                $duplicateValues[$key] = $case->value;
            } else {
                $byValue[$key] = $case;
            }
        }

        return $cache[$class] = [
            'names'           => $names,
            'values'          => $values,
            'byName'          => $byName,
            'byValue'         => $byValue,
            'duplicateValues' => $duplicateValues,
        ];
    }

    private static function assertSupported(): void
    {
        self::assertBackedEnum(static::class);
    }

    private static function assertBackedEnum(string $class): void
    {
        if (!is_subclass_of($class, \BackedEnum::class)) {
            throw new \LogicException(sprintf('"%s" must be a backed enum to use EnumEnhance', $class));
        }
    }

    /**
     * @param array{
     *     names: list<string>,
     *     values: list<int|string>,
     *     byName: array<string, static>,
     *     byValue: array<string, static>,
     *     duplicateValues: array<string, int|string>
     * } $index
     */
    private static function isAmbiguous(array $index, int|string $value, bool $strict): bool
    {
        if ($strict) {
            return isset($index['duplicateValues'][self::valueKey($value)]);
        }

        $matches = 0;
        foreach ($index['values'] as $caseValue) {
            // 与 hasValue(false) 的宽松比较保持一致
            if ($caseValue == $value && ++$matches > 1) {
                return true;
            }
        }

        return false;
    }

    private static function duplicateValueError(int|string $value): \ValueError
    {
        return new \ValueError(sprintf(
            '%s is a duplicate backing value for enum "%s"; use a case name instead',
            $value,
            static::class
        ));
    }

    private static function valueKey(int|string $value): string
    {
        return (is_int($value) ? 'i:' : 's:') . $value;
    }
}
