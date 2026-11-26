<?php

declare(strict_types=1);

use think\App;
use think\Container;
use think\Lang;

require __DIR__ . '/../vendor/autoload.php';

$app = new App(dirname(__DIR__));
$lang = new Lang($app, ['allow_group' => true]);
$lang->load([
    __DIR__ . '/lang/zh-cn/enums.php',
    __DIR__ . '/lang/zh-cn/custom.php',
]);

Container::getInstance()->instance('lang', $lang);
