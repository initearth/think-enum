<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Tests\Fixtures;

use Initearth\ThinkEnum\Support\Contracts\EnhancedEnum;
use Initearth\ThinkEnum\Support\Traits\EnumEnhance;

enum AmbiguousNameCollisionEnum: string implements EnhancedEnum
{
    use EnumEnhance;

    case dup = 'x';
    case A = 'dup';
    case B = 'dup';
}
