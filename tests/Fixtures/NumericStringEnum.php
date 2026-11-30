<?php

declare(strict_types=1);

namespace Initearth\enum\think\tests\Fixtures;

use Initearth\enum\think\support\traits\EnumEnhanceCore;

enum NumericStringEnum: string
{
    use EnumEnhanceCore;

    case ONE = '1';
    case LEAD = '01';
}
