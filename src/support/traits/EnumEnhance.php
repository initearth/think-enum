<?php

declare(strict_types=1);

namespace Initearth\enum\think\support\traits;

use think\facade\Lang;

/**
 * ThinkPHP 语言包适配器。框架缺失或容器未初始化时自动退化为默认描述。
 *
 * @phpstan-require-implements \BackedEnum
 */
trait EnumEnhance
{
    use EnumEnhanceCore;

    /**
     * 读取 ThinkPHP 语言包中的描述；未配置或容器未初始化时返回 null。
     */
    protected function translate(string $key): ?string
    {
        if (!class_exists(Lang::class)) {
            return null;
        }

        try {
            $value = Lang::get($key);
        } catch (\Throwable) {
            return null;
        }

        return is_string($value) && $value !== $key ? $value : null;
    }
}
