<?php

declare(strict_types=1);

namespace Initearth\enum\think\tests\Fixtures;

use Initearth\enum\think\support\traits\EnumEnhance;

enum NoTranslationEnum: string
{
    use EnumEnhance;

    case ACTIVE = 'active';
}
