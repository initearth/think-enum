<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Tests\Fixtures;

use Initearth\ThinkEnum\Support\Contracts\EnhancedEnum;
use Initearth\ThinkEnum\Support\Traits\EnumEnhance;

enum DefaultMessageEnum: int implements EnhancedEnum
{
    use EnumEnhance;

    case ACTIVE = 1;
    case INACTIVE = 0;

    /**
     * @return array<int|string, string>
     */
    protected static function defaultMessages(string $localizationGroup): array
    {
        return [
            1 => '内置启用',
            'i:0' => '内置停用',
        ];
    }
}
