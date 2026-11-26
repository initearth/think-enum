<?php

declare(strict_types=1);

namespace Initearth\enum\think\support\traits;

use think\facade\Lang;

/**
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
    public function name(): string
    {
        return $this->name;
    }

    /**
     * @deprecated 请直接使用枚举原生只读属性 $value
     */
    public function value(): int|string
    {
        return $this->value;
    }

    /**
     * 读取语言包中的描述，未配置时返回 null。
     * 可覆写此方法以适配其他多语言实现。
     */
    protected function translate(string $key): ?string
    {
        if (!Lang::has($key)) {
            return null;
        }

        $value = Lang::get($key);

        return is_string($value) ? $value : null;
    }

    public function description(string $localizationGroup = self::DEFAULT_LOCALIZATION_GROUP): string
    {
        $key = strtolower($localizationGroup . '.' . static::class . '.' . $this->value);

        return $this->translate($key)
            ?? ucfirst(str_replace('_', '', strtolower($this->name)));
    }

    public function is(self $enum): bool
    {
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
        return in_array($this, $enums, true);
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

    public static function hasName(string $name, bool $strict = false): bool
    {
        $index = self::index();

        return $strict
            ? isset($index['byName'][$name])
            : in_array($name, $index['names'], false);
    }

    public static function hasValue(int|string $value, bool $strict = false): bool
    {
        $index = self::index();

        return $strict
            ? isset($index['byValue'][self::valueKey($value)])
            : in_array($value, $index['values'], false);
    }

    public static function fromName(string $name): static
    {
        if (defined(static::class . '::' . $name)) {
            $case = static::{$name};
            if ($case instanceof static) {
                return $case;
            }
        }

        throw new \ValueError("$name is not a valid backing name for enum \"" . static::class . '"');
    }

    public static function fromValue(int|string $value): static
    {
        $case = self::index()['byValue'][self::valueKey($value)] ?? null;
        if ($case !== null) {
            return $case;
        }

        throw new \ValueError("$value is not a valid backing value for enum \"" . static::class . '"');
    }

    public static function guess(int|string $key): static
    {
        if (is_string($key)) {
            try {
                return self::fromName($key);
            } catch (\ValueError) {
                // 名称未命中，继续按值查找
            }
        }

        try {
            return self::fromValue($key);
        } catch (\ValueError) {
            throw new \ValueError("$key is illegal for enum \"" . static::class . '"');
        }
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
     * @return array<int|string, string>
     */
    public static function toSelectArray(string $localizationGroup = self::DEFAULT_LOCALIZATION_GROUP): array
    {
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
     *     byValue: array<string, static>
     * }
     */
    private static function index(): array
    {
        /** @var array<string, array{names: list<string>, values: list<int|string>, byName: array<string, static>, byValue: array<string, static>}> $cache */
        static $cache = [];

        $class = static::class;
        if (isset($cache[$class])) {
            return $cache[$class];
        }

        $names = [];
        $values = [];
        $byName = [];
        $byValue = [];

        foreach (static::cases() as $case) {
            $names[] = $case->name;
            $values[] = $case->value;
            $byName[$case->name] = $case;
            $byValue[self::valueKey($case->value)] = $case;
        }

        return $cache[$class] = [
            'names'   => $names,
            'values'  => $values,
            'byName'  => $byName,
            'byValue' => $byValue,
        ];
    }

    private static function valueKey(int|string $value): string
    {
        return (is_int($value) ? 'i:' : 's:') . $value;
    }
}
