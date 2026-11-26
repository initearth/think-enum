<?php

declare(strict_types=1);

use Initearth\enum\think\tests\Fixtures\TestStringEnum;

return [
    'custom' => [
        strtolower(TestStringEnum::class . '.' . TestStringEnum::ACTIVE->value) => '已启用',
    ],
];
