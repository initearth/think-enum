<?php

declare(strict_types=1);

namespace Initearth\enum\think\tests\Fixtures;

use Initearth\enum\think\support\contracts\EnhancedEnum;
use Initearth\enum\think\support\traits\EnumEnhance;

enum NumericStringEnum: string implements EnhancedEnum
{
    use EnumEnhance;

    case ONE = '1';
    case LEAD = '01';
}
