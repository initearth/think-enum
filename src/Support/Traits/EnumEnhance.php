<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Support\Traits;

use Initearth\ThinkEnum\Support\Contracts\EnhancedEnum;
use Initearth\ThinkEnum\Support\Contracts\TranslationProvider;
use Initearth\ThinkEnum\Support\Enums\ResolveMode;
use Initearth\ThinkEnum\Support\Exception\DuplicateValueException;
use Initearth\ThinkEnum\Support\I18n\TranslationProviderRegistry;
use Initearth\ThinkEnum\Support\Internal\DescriptionCache;
use Initearth\ThinkEnum\Support\Internal\EnumIndex;
use Initearth\ThinkEnum\Support\Key\EnumTranslationKey;

/**
 * 枚举增强 trait：枚举语义由本 trait 提供，翻译来源由 TranslationProvider 提供。
 *
 * @phpstan-require-implements EnhancedEnum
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
     * 可覆写此方法为单个枚举指定独立的翻译来源。
     */
    protected function translationProvider(): TranslationProvider
    {
        return TranslationProviderRegistry::get();
    }

    /**
     * 返回当前 case 的描述文案，未配置翻译时回退为根据 name 生成的文案。
     *
     * @param string $localizationGroup 语言包分组名
     */
    public function description(string $localizationGroup = self::DEFAULT_LOCALIZATION_GROUP): string
    {
        self::assertSupported();

        $provider = $this->translationProvider();
        $translationKey = $this->localizationKey($localizationGroup);
        $cacheKey = get_class($provider) . "\0" . $translationKey . "\0" . $provider->cacheKey();

        $cached = DescriptionCache::get(static::class, $cacheKey);
        if ($cached !== null) {
            return $cached;
        }

        $description = $this->normalizeTranslation(
            $provider->translate($translationKey)
        ) ?? ucwords(strtolower(str_replace('_', ' ', $this->name)));

        DescriptionCache::set(static::class, $cacheKey, $description);

        return $description;
    }

    /**
     * 清空当前枚举类的描述缓存。
     */
    public static function clearDescriptionCache(): void
    {
        DescriptionCache::clear(static::class);
    }

    private function normalizeTranslation(?string $value): ?string
    {
        return ($value === null || $value === '') ? null : $value;
    }

    /**
     * 构造翻译键；歧义值追加 case 名称以区分同值 case。
     */
    protected function localizationKey(string $localizationGroup): string
    {
        $ambiguous = EnumIndex::forClass(static::class)->hasDuplicateValue($this->value);

        return EnumTranslationKey::forCase($this, $localizationGroup, $ambiguous ? $this->name : null);
    }

    /**
     * 与另一个枚举实例比较；跨枚举比较返回 false。
     */
    public function is(\BackedEnum $enum): bool
    {
        self::assertSupported();

        return $this === $enum;
    }

    /**
     * is() 的否定形式。
     */
    public function isNot(\BackedEnum $enum): bool
    {
        return !$this->is($enum);
    }

    /**
     * @param list<\BackedEnum> $enums
     */
    public function isAny(array $enums): bool
    {
        self::assertSupported();

        return array_any($enums, fn (\BackedEnum $enum): bool => $this === $enum);
    }

    /**
     * @return list<string>
     */
    public static function names(): array
    {
        return EnumIndex::forClass(static::class)->names();
    }

    /**
     * @return list<int|string>
     */
    public static function values(): array
    {
        return EnumIndex::forClass(static::class)->values();
    }

    /**
     * 枚举 case 名是标识符，始终区分大小写。
     */
    public static function hasName(string $name): bool
    {
        return EnumIndex::forClass(static::class)->caseByName($name) !== null;
    }

    /**
     * 严格匹配类型；歧义值返回 false，可用 hasAmbiguousValue() 单独判断。
     */
    public static function hasValue(int|string $value): bool
    {
        return EnumIndex::forClass(static::class)->caseByValue($value) !== null;
    }

    /**
     * 判断给定值是否命中多个 case（重复 backing value）。
     */
    public static function hasAmbiguousValue(int|string $value): bool
    {
        return EnumIndex::forClass(static::class)->hasDuplicateValue($value);
    }

    /**
     * 供测试或启动自检使用：枚举定义中存在重复 backing value 时抛出异常。
     */
    public static function assertUniqueValues(): void
    {
        $index = EnumIndex::forClass(static::class);
        if ($index->duplicateValues() !== []) {
            throw DuplicateValueException::forEnum(static::class, $index->duplicateValues());
        }
    }

    /**
     * 按名称查找 case，未找到返回 null。
     */
    public static function tryFromName(string $name): ?static
    {
        self::assertSupported();

        /** @var static|null $case */
        $case = EnumIndex::forClass(static::class)->caseByName($name);

        return $case;
    }

    /**
     * 严格按类型查找 case，未找到或存在歧义时返回 null。
     */
    public static function tryFromValue(int|string $value): ?static
    {
        self::assertSupported();

        /** @var static|null $case */
        $case = EnumIndex::forClass(static::class)->caseByValue($value);

        return $case;
    }

    /**
     * 先按 name 匹配，再按 value 匹配；name 优先。
     */
    public static function tryGuess(int|string $key): ?static
    {
        return (is_string($key) ? self::tryFromName($key) : null)
            ?? self::tryFromValue($key);
    }

    /**
     * 按名称实例化 case。
     *
     * @throws \ValueError 名称不存在时抛出
     */
    public static function fromName(string $name): static
    {
        return self::tryFromName($name)
            ?? throw new \ValueError("$name is not a valid backing name for enum \"" . static::class . '"');
    }

    /**
     * 严格按类型实例化 case。
     *
     * @throws \ValueError            值不存在时抛出
     * @throws DuplicateValueException 值存在歧义时抛出
     */
    public static function fromValue(int|string $value): static
    {
        if (self::hasAmbiguousValue($value)) {
            throw DuplicateValueException::forValue(static::class, $value);
        }

        return self::tryFromValue($value)
            ?? throw new \ValueError("$value is not a valid backing value for enum \"" . static::class . '"');
    }

    /**
     * 先按 name、再按 value 实例化 case，name 优先。
     *
     * @throws \ValueError            未匹配时抛出
     * @throws DuplicateValueException 值存在歧义时抛出
     */
    public static function guess(int|string $key): static
    {
        if (is_string($key)) {
            $case = self::tryFromName($key);
            if ($case !== null) {
                return $case;
            }
        }

        return self::fromValue($key);
    }

    /**
     * 按指定模式查找 case，未匹配时返回 null。
     */
    public static function tryResolve(int|string $key, ResolveMode $mode = ResolveMode::AUTO): ?static
    {
        return match ($mode) {
            ResolveMode::NAME => is_string($key) ? self::tryFromName($key) : null,
            ResolveMode::VALUE => self::tryFromValue($key),
            ResolveMode::AUTO => self::tryGuess($key),
        };
    }

    /**
     * tryResolve() 的异常版本，未匹配时抛出 \ValueError。
     *
     * @throws \ValueError            未匹配或 NAME 模式收到非字符串时抛出
     * @throws DuplicateValueException 值存在歧义时抛出
     */
    public static function resolve(int|string $key, ResolveMode $mode = ResolveMode::AUTO): static
    {
        if ($mode === ResolveMode::NAME && !is_string($key)) {
            throw new \ValueError("Name must be a string for enum \"" . static::class . '"');
        }

        $case = self::tryResolve($key, $mode);
        if ($case !== null) {
            return $case;
        }

        if ($mode !== ResolveMode::NAME && self::hasAmbiguousValue($key)) {
            throw DuplicateValueException::forValue(static::class, $key);
        }

        throw new \ValueError("$key is illegal for enum \"" . static::class . '"');
    }

    /**
     * 批量按 backing value 实例化；普通非法值聚合报告，歧义值立即中断。
     *
     * @param list<int|string> $values 待实例化的值列表
     *
     * @return list<static>
     *
     * @throws \ValueError            存在非法值时抛出
     * @throws DuplicateValueException 值存在歧义时抛出
     */
    public static function fromValues(array $values): array
    {
        $cases = [];
        $errors = [];

        foreach ($values as $value) {
            if (!is_int($value) && !is_string($value)) {
                $errors[] = get_debug_type($value) . ' is not a valid backing value';
                continue;
            }

            if (self::hasAmbiguousValue($value)) {
                throw DuplicateValueException::forValue(static::class, $value);
            }

            $case = self::tryFromValue($value);
            if ($case === null) {
                $errors[] = "$value is not a valid backing value";
                continue;
            }

            $cases[] = $case;
        }

        if ($errors !== []) {
            throw new \ValueError(sprintf(
                'Invalid backing values for enum "%s": %s',
                static::class,
                implode('; ', $errors)
            ));
        }

        return $cases;
    }

    /**
     * 按值建立 case 映射。歧义值会被跳过；纯数字字符串键会被 PHP 转为整数。
     *
     * @return array<int|string, static>
     */
    public static function map(): array
    {
        $index = EnumIndex::forClass(static::class);
        $result = [];

        /** @var list<static> $cases */
        $cases = $index->cases();
        foreach ($cases as $case) {
            if (!$index->hasDuplicateValue($case->value)) {
                $result[$case->value] = $case;
            }
        }

        return $result;
    }

    /**
     * 返回 case 名称到描述的映射。
     *
     * @return array<string, string>
     */
    public static function labels(string $localizationGroup = self::DEFAULT_LOCALIZATION_GROUP): array
    {
        /** @var list<static> $cases */
        $cases = EnumIndex::forClass(static::class)->cases();
        $result = [];

        foreach ($cases as $case) {
            $result[$case->name] = $case->description($localizationGroup);
        }

        return $result;
    }

    /**
     * 返回适合文档展示的 case 明细列表。
     *
     * @return list<array{name: string, value: int|string, description: string}>
     */
    public static function toArray(string $localizationGroup = self::DEFAULT_LOCALIZATION_GROUP): array
    {
        /** @var list<static> $cases */
        $cases = EnumIndex::forClass(static::class)->cases();

        return array_map(
            static fn (self $item): array => [
                'name'        => $item->name,
                'value'       => $item->value,
                'description' => $item->description($localizationGroup),
            ],
            $cases
        );
    }

    /**
     * 面向前端组件的 label/value 列表，天然保留字符串值类型。
     *
     * @return list<array{label: string, value: int|string}>
     */
    public static function options(string $localizationGroup = self::DEFAULT_LOCALIZATION_GROUP): array
    {
        /** @var list<static> $cases */
        $cases = EnumIndex::forClass(static::class)->cases();

        return array_map(
            static fn (self $item): array => [
                'label' => $item->description($localizationGroup),
                'value' => $item->value,
            ],
            $cases
        );
    }

    /**
     * 注意：PHP 数组会把纯数字字符串键转成整数，键类型可能与 $case->value 不同。
     *
     * @return array<int|string, string>
     *
     * @throws DuplicateValueException 存在重复值时抛出
     */
    public static function toSelectArray(string $localizationGroup = self::DEFAULT_LOCALIZATION_GROUP): array
    {
        self::assertUniqueValues();

        return array_reduce(self::toArray($localizationGroup), static function (array $carry, array $item): array {
            $carry[$item['value']] = $item['description'];

            return $carry;
        }, []);
    }

    private static function assertSupported(): void
    {
        EnumIndex::assertBackedEnum(static::class);
    }
}
