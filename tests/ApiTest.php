<?php

declare(strict_types=1);

namespace Initearth\enum\think\tests;

use Initearth\enum\think\support\enums\ResolveMode;
use Initearth\enum\think\support\exception\DuplicateValueException;
use Initearth\enum\think\tests\Fixtures\AmbiguousGuessEnum;
use Initearth\enum\think\tests\Fixtures\DuplicateValueEnum;
use Initearth\enum\think\tests\Fixtures\TestIntEnum;
use PHPUnit\Framework\TestCase;

final class ApiTest extends TestCase
{
    public function testResolveModes(): void
    {
        self::assertSame(TestIntEnum::ADMIN, TestIntEnum::resolve('ADMIN'));
        self::assertSame(TestIntEnum::ADMIN, TestIntEnum::resolve(0, ResolveMode::VALUE));
        self::assertNull(TestIntEnum::tryResolve(0, ResolveMode::NAME));
        self::assertSame(AmbiguousGuessEnum::VALUE, AmbiguousGuessEnum::resolve('other', ResolveMode::VALUE));
        self::assertNull(AmbiguousGuessEnum::tryResolve('other', ResolveMode::NAME));
    }

    public function testResolveThrowsForInvalidInput(): void
    {
        $this->expectException(\ValueError::class);

        TestIntEnum::resolve(0, ResolveMode::NAME);
    }

    public function testFromValues(): void
    {
        self::assertSame(
            [TestIntEnum::ADMIN, TestIntEnum::MODERATOR],
            TestIntEnum::fromValues([0, 1])
        );
    }

    public function testFromValuesAggregatesErrors(): void
    {
        $this->expectException(\ValueError::class);
        $this->expectExceptionMessage('99 is not a valid backing value');

        TestIntEnum::fromValues([0, 99]);
    }

    public function testFromValuesRejectsAmbiguousValue(): void
    {
        $this->expectException(DuplicateValueException::class);

        DuplicateValueEnum::fromValues([1]);
    }

    public function testMap(): void
    {
        self::assertSame([
            0 => TestIntEnum::ADMIN,
            1 => TestIntEnum::MODERATOR,
            2 => TestIntEnum::SUBSCRIBER,
        ], TestIntEnum::map());
    }

    public function testLabels(): void
    {
        self::assertSame([
            'ADMIN'      => '管理员',
            'MODERATOR'  => '主持人',
            'SUBSCRIBER' => '订阅用户',
        ], TestIntEnum::labels());
    }
}
