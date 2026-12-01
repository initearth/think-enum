<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Tests\Fixtures;

use Initearth\ThinkEnum\Support\Contracts\EnhancedEnum;
use Initearth\ThinkEnum\Support\Traits\EnumEnhance;

enum ConstAliasEnum: string implements EnhancedEnum
{
    use EnumEnhance;

    case ACTIVE = 'active';

    public const ALIAS = self::ACTIVE;
}
