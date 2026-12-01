<?php

declare(strict_types=1);

namespace Initearth\enum\think\support\integration;

use think\Container;
use think\Lang;

/**
 * 显式加载枚举语言包文件；仍需在 ThinkPHP 中开启 allow_group。
 */
final class EnumLangLoader
{
    /**
     * 加载枚举语言包文件；容器不可用时静默跳过。
     *
     * @param string      $file    语言包文件路径
     * @param string|null $langset 语言集，默认使用当前语言集
     */
    public static function load(string $file, ?string $langset = null): void
    {
        if (!class_exists(Container::class) || !class_exists(Lang::class)) {
            return;
        }

        $container = Container::getInstance();
        if (!$container->has('lang')) {
            return;
        }

        $lang = $container->make('lang');
        if ($lang instanceof Lang) {
            $lang->load($file, $langset ?? '');
        }
    }
}
