<?php

declare(strict_types=1);

namespace Initearth\enum\think\support\contracts;

/**
 * 枚举描述的翻译来源。
 */
interface TranslationProvider
{
    /**
     * 按 key 读取文案；返回 null 时由调用方回退为默认描述。
     *
     * @param string $key 形如 `enums.App\Enums\UserType.i:0` 的翻译键
     */
    public function translate(string $key): ?string;

    /**
     * 描述缓存的命名空间；语言切换时必须变化。
     */
    public function cacheKey(): string;
}
