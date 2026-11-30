<?php

declare(strict_types=1);

use Initearth\enum\think\tests\Fixtures\RealLangIntEnum;
use Initearth\enum\think\tests\Fixtures\TestStringEnum;

return [
    'custom' => [
        TestStringEnum::class . '.s:' . TestStringEnum::ACTIVE->value => '已启用',
        RealLangIntEnum::class . '.i:1'                               => '自定义启用',
    ],
];
