<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Facade;

use Initearth\ThinkEnum\Service\EnumService;
use think\Facade;

/**
 * 枚举描述解析器门面。
 *
 * @see \Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver
 * @mixin \Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver
 * @method static string describe(\BackedEnum&\Initearth\ThinkEnum\Support\Contracts\DescribableEnum $case, string $localizationGroup = 'enums', array<int|string, string> $defaultMessages = []) 解析枚举描述
 * @method static string cacheKey(\BackedEnum&\Initearth\ThinkEnum\Support\Contracts\DescribableEnum $case, string $localizationGroup) 构造描述缓存键
 * @method static void forgetEnum(string $enumClass) 清理指定枚举类的描述缓存
 * @method static void clear() 清空当前解析器的全部描述缓存
 * @method static string fallback(\BackedEnum $case) 根据 case 名称生成回退文案
 * @method static \Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver instance() 获取容器中的解析器实例
 */
final class EnumDescription extends Facade
{
    protected static function getFacadeClass(): string
    {
        return EnumService::ACCESSOR;
    }
}
