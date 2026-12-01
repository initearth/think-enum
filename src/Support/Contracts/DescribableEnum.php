<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Support\Contracts;

/**
 * 提供基于翻译的描述与描述导出能力。
 */
interface DescribableEnum
{
    public const string DEFAULT_LOCALIZATION_GROUP = 'enums';

    /**
     * 返回当前 case 的描述文案，未配置翻译时回退为根据 name 生成的文案。
     *
     * @param string $localizationGroup 语言包分组名
     */
    public function description(string $localizationGroup = self::DEFAULT_LOCALIZATION_GROUP): string;

    /**
     * 清空当前枚举类的描述缓存。
     */
    public static function clearDescriptionCache(): void;

    /**
     * @return array<string, string>
     */
    public static function labels(string $localizationGroup = self::DEFAULT_LOCALIZATION_GROUP): array;

    /**
     * @return list<array{name: string, value: int|string, description: string}>
     */
    public static function toArray(string $localizationGroup = self::DEFAULT_LOCALIZATION_GROUP): array;

    /**
     * @return list<array{label: string, value: int|string}>
     */
    public static function options(string $localizationGroup = self::DEFAULT_LOCALIZATION_GROUP): array;

    /**
     * @return array<int|string, string>
     */
    public static function toSelectArray(string $localizationGroup = self::DEFAULT_LOCALIZATION_GROUP): array;
}
