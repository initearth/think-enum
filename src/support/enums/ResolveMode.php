<?php

declare(strict_types=1);

namespace Initearth\enum\think\support\enums;

/**
 * resolve() 的匹配策略。
 */
enum ResolveMode: string
{
    case AUTO = 'auto';
    case NAME = 'name';
    case VALUE = 'value';
}
