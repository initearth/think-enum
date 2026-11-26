<?php

declare(strict_types=1);

use Initearth\enum\think\tests\Fixtures\TestStringEnum;

return [
    'enums' => [
        strtolower(TestStringEnum::class . '.' . TestStringEnum::ACTIVE->value)   => '激活',
        strtolower(TestStringEnum::class . '.' . TestStringEnum::INACTIVE->value) => '停用',
    ],
];
