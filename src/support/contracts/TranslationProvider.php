<?php

declare(strict_types=1);

namespace Initearth\enum\think\support\contracts;

/**
 * 枚举描述的翻译来源。
 */
interface TranslationProvider
{
    public function translate(string $key): ?string;

    /**
     * 描述缓存的命名空间；语言切换时必须变化。
     */
    public function cacheKey(): string;
}
