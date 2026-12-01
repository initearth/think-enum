<?php

declare(strict_types=1);

use Initearth\ThinkEnum\Tests\Fixtures\ArrayTranslationEnum;
use Initearth\ThinkEnum\Tests\Fixtures\NoContainerEnum;
use Initearth\ThinkEnum\Tests\Fixtures\RealLangIntEnum;
use Initearth\ThinkEnum\Tests\Fixtures\TestStringEnum;

return [
    'enums' => [
        TestStringEnum::class . '.s:' . TestStringEnum::ACTIVE->value   => '激活',
        TestStringEnum::class . '.s:' . TestStringEnum::INACTIVE->value => '停用',
        RealLangIntEnum::class . '.i:1'                                 => '启用',
        NoContainerEnum::class . '.s:active'                           => '容器内翻译',
        ArrayTranslationEnum::class . '.s:active'                      => ['label' => '启用'],
    ],
];
