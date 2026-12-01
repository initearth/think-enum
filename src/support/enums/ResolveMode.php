<?php

declare(strict_types=1);

namespace Initearth\enum\think\support\enums;

/**
 * resolve() 的匹配策略。
 */
enum ResolveMode: string
{
    /** 先按名称匹配，再按值匹配。 */
    case AUTO = 'auto';

    /** 仅按名称匹配，且要求输入为字符串。 */
    case NAME = 'name';

    /** 仅按 backing value 匹配，严格区分类型。 */
    case VALUE = 'value';
}
