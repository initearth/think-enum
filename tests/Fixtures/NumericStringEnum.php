<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Tests\Fixtures;

use Initearth\ThinkEnum\Support\Contracts\EnhancedEnum;
use Initearth\ThinkEnum\Support\Traits\EnumEnhance;

enum NumericStringEnum: string implements EnhancedEnum
{
    use EnumEnhance;

    case ONE = '1';
    case LEAD = '01';
}
