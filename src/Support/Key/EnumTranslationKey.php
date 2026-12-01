<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Support\Key;

use Initearth\ThinkEnum\Support\Internal\EnumIndex;

/**
 * 枚举翻译键的公共构造规则，供本包及依赖包复用。
 */
final class EnumTranslationKey
{
    private function __construct()
    {
    }

    /**
     * 按 case 构造翻译键；歧义枚举自动追加 case name。
     */
    public static function forCase(\BackedEnum $case, string $localizationGroup, ?string $name = null): string
    {
        if ($name === null && EnumIndex::forClass($case::class)->hasDuplicateValue($case->value)) {
            $name = $case->name;
        }

        return self::forValue($case::class, $case->value, $localizationGroup, $name);
    }

    /**
     * 按枚举类名与值构造翻译键。
     *
     * @param class-string $enumClass
     */
    public static function forValue(string $enumClass, int|string $value, string $localizationGroup, ?string $name = null): string
    {
        $key = strtolower($localizationGroup) . '.' . $enumClass . '.' . self::valueKey($value);

        return $name === null ? $key : $key . '.' . $name;
    }

    /**
     * 用 i:/s: 前缀区分整数与字符串 backing value。
     */
    public static function valueKey(int|string $value): string
    {
        return (is_int($value) ? 'i:' : 's:') . $value;
    }
}
