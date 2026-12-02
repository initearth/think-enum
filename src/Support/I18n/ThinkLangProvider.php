<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Support\I18n;

use Initearth\ThinkEnum\Support\Contracts\TranslationProvider;
use think\Container;
use think\Lang;

/**
 * 从 ThinkPHP 语言包读取枚举描述。
 */
final class ThinkLangProvider implements TranslationProvider
{
    /**
     * 从 ThinkPHP 语言包读取文案；容器未初始化或键不存在时返回 null。
     */
    public function translate(string $key): ?string
    {
        $lang = self::lang();
        if ($lang === null) {
            return null;
        }

        $value = $lang->get($key);

        return is_string($value) && $value !== '' && $value !== $key ? $value : null;
    }

    public function cacheKey(): string
    {
        return self::lang()?->getLangSet() ?? '';
    }

    public function identity(): string
    {
        return self::class;
    }

    private static function lang(): ?Lang
    {
        if (!class_exists(Container::class) || !class_exists(Lang::class)) {
            return null;
        }

        $container = Container::getInstance();
        if (!$container->has('lang')) {
            return null;
        }

        $lang = $container->make('lang');

        return $lang instanceof Lang ? $lang : null;
    }
}
