<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Tests\Fixtures;

use Initearth\ThinkEnum\Support\Contracts\EnhancedEnum;
use Initearth\ThinkEnum\Support\Traits\EnumEnhance;

enum AmbiguousGuessEnum: string implements EnhancedEnum
{
    use EnumEnhance;

    case NAME = 'VALUE';
    case VALUE = 'other';
}
