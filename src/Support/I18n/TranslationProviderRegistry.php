<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Support\I18n;

use Initearth\ThinkEnum\Support\Contracts\TranslationProvider;
use Initearth\ThinkEnum\Support\Internal\DescriptionCache;

/**
 * 全局翻译提供器；默认为 ThinkPHP 语言包实现。
 */
final class TranslationProviderRegistry
{
    private static ?TranslationProvider $provider = null;

    private static int $generation = 1;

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
        ++self::$generation;
        DescriptionCache::clearAll();
    }

    /**
     * 恢复默认提供器，并清空已有描述缓存。
     */
    public static function reset(): void
    {
        self::$provider = null;
        ++self::$generation;
        DescriptionCache::clearAll();
    }

    public static function generation(): int
    {
        return self::$generation;
    }

    /**
     * 在指定作用域内临时替换提供器，结束后自动恢复并清空描述缓存。
     *
     * @template T
     *
     * @param callable(): T $callback
     *
     * @return T
     */
    public static function withProvider(TranslationProvider $provider, callable $callback): mixed
    {
        $previous = self::$provider;
        self::set($provider);

        try {
            return $callback();
        } finally {
            if ($previous === null) {
                self::reset();
            } else {
                self::set($previous);
            }
        }
    }
}
