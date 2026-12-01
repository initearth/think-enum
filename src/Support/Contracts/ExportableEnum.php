<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Support\Contracts;

/**
 * 提供枚举结构与值映射的导出能力。
 */
interface ExportableEnum
{
    /**
     * @return list<string>
     */
    public static function names(): array;

    /**
     * @return list<int|string>
     */
    public static function values(): array;

    /**
     * 歧义值会被跳过。
     *
     * @return array<int|string, static>
     */
    public static function map(): array;
}
