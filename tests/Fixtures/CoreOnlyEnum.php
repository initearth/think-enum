<?php

declare(strict_types=1);

namespace Initearth\enum\think\tests\Fixtures;

use Initearth\enum\think\support\traits\EnumEnhanceCore;

enum CoreOnlyEnum: string
{
    use EnumEnhanceCore;

    case ACTIVE = 'active';
}
