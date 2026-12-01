<?php

declare(strict_types=1);

use Initearth\ThinkEnum\Tests\Fixtures\RealLangIntEnum;
use Initearth\ThinkEnum\Tests\Fixtures\TestStringEnum;

return [
    'custom' => [
        TestStringEnum::class . '.s:' . TestStringEnum::ACTIVE->value => '已启用',
        RealLangIntEnum::class . '.i:1'                               => '自定义启用',
    ],
];
