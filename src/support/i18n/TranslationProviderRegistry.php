<?php

declare(strict_types=1);

namespace Initearth\enum\think\support\i18n;

use Initearth\enum\think\support\contracts\TranslationProvider;
use Initearth\enum\think\support\internal\DescriptionCache;

/**
 * 全局翻译提供器；默认为 ThinkPHP 语言包实现。
 */
final class TranslationProviderRegistry
{
    private static ?TranslationProvider $provider = null;

    /**
     * 返回当前全局提供器，首次调用时惰性创建 ThinkLangProvider。
     */
    public static function get(): TranslationProvider
    {
        return self::$provider ??= new ThinkLangProvider();
    }

    /**
     * 替换全局提供器，并清空已有描述缓存。
     */
    public static function set(TranslationProvider $provider): void
    {
        self::$provider = $provider;
        DescriptionCache::clearAll();
    }

    /**
     * 恢复默认提供器，并清空已有描述缓存。
     */
    public static function reset(): void
    {
        self::$provider = null;
        DescriptionCache::clearAll();
    }
}
