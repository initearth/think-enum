<?php

declare(strict_types=1);

use Initearth\enum\think\tests\Fixtures\ArrayTranslationEnum;
use Initearth\enum\think\tests\Fixtures\LegacyRealLangEnum;
use Initearth\enum\think\tests\Fixtures\NoContainerEnum;
use Initearth\enum\think\tests\Fixtures\RealLangIntEnum;
use Initearth\enum\think\tests\Fixtures\TestStringEnum;

return [
    'enums' => [
        TestStringEnum::class . '.s:' . TestStringEnum::ACTIVE->value   => '激活',
        TestStringEnum::class . '.s:' . TestStringEnum::INACTIVE->value => '停用',
        RealLangIntEnum::class . '.i:1'                                 => '启用',
        strtolower(LegacyRealLangEnum::class . '.Active')               => '旧键真实翻译',
        NoContainerEnum::class . '.s:active'                           => '容器内翻译',
        ArrayTranslationEnum::class . '.s:active'                      => ['label' => '启用'],
    ],
];
