<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Support\Exception;

/**
 * 枚举存在重复 backing value，无法按值唯一确定 case。
 */
final class DuplicateValueException extends \LogicException
{
    private function __construct(string $message)
    {
        parent::__construct($message);
    }

    /**
     * 为按值查找命中歧义创建异常。
     *
     * @param class-string $enumClass 枚举类名
     * @param int|string   $value     重复的 backing value
     */
    public static function forValue(string $enumClass, int|string $value): self
    {
        return new self(sprintf(
            'Enum "%s" has duplicate backing value %s; use a case name instead',
            $enumClass,
            $value
        ));
    }

    /**
     * @param array<string, int|string> $duplicates
     */
    public static function forEnum(string $enumClass, array $duplicates): self
    {
        return new self(sprintf(
            'Enum "%s" has duplicate backing values (%s)',
            $enumClass,
            implode(', ', array_keys($duplicates))
        ));
    }
}
