<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Support\Integration;

use Initearth\ThinkEnum\Support\Contracts\EnhancedEnum;
use think\Validate;

/**
 * 为 ThinkPHP 验证器注册严格枚举规则。
 */
final class EnumValidation
{
    /** 注册到 ThinkPHP 验证器的规则名。 */
    public const string RULE = 'enhanced_enum';

    /**
     * 注册 `enhanced_enum` 规则，按枚举的严格类型匹配校验值。
     */
    public function register(Validate $validate): void
    {
        $validate->extend(
            self::RULE,
            static function (array|bool|float|int|object|string|null $value, string $rule): bool {
                if (!is_int($value) && !is_string($value)) {
                    return false;
                }

                return is_subclass_of($rule, EnhancedEnum::class) && $rule::hasValue($value);
            },
            ':attribute 必须是有效的 :rule 枚举'
        );
    }
}
