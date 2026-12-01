<?php

declare(strict_types=1);

namespace Initearth\enum\think\support\integration;

/**
 * 在模型的 initialize() 中调用 initializeEnumCast()，
 * 让声明为枚举类型的字段在读取时输出 description()。
 *
 * @phpstan-require-extends \think\Model
 */
trait EnumModelCast
{
    /**
     * 在模型的 initialize() 中调用，让枚举字段读取时输出描述。
     */
    public function initializeEnumCast(): void
    {
        $this->withEnumRead('description');
    }
}
