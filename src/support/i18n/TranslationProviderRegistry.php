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

    public static function get(): TranslationProvider
    {
        return self::$provider ??= new ThinkLangProvider();
    }

    public static function set(TranslationProvider $provider): void
    {
        self::$provider = $provider;
        DescriptionCache::clearAll();
    }

    public static function reset(): void
    {
        self::$provider = null;
        DescriptionCache::clearAll();
    }
}
