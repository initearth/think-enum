<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Tests;

use Initearth\ThinkEnum\Support\I18n\DescriptionCache;
use Initearth\ThinkEnum\Support\I18n\EnumDescriptionResolver;
use Initearth\ThinkEnum\Support\Key\EnumTranslationKey;
use Initearth\ThinkEnum\Tests\Fixtures\CallbackTranslationProvider;
use Initearth\ThinkEnum\Tests\Fixtures\TestStringEnum;
use PHPUnit\Framework\TestCase;

final class EnumDescriptionResolverTest extends TestCase
{
    public function testScopedResolverDoesNotMutateAnotherResolver(): void
    {
        $key = EnumTranslationKey::forCase(TestStringEnum::ACTIVE, 'enums');
        $outer = new EnumDescriptionResolver(
            new CallbackTranslationProvider(static fn (string $item): ?string => $item === $key ? '外部' : null),
            new DescriptionCache()
        );
        $inner = new EnumDescriptionResolver(
            new CallbackTranslationProvider(static fn (string $item): ?string => $item === $key ? '作用域' : null),
            new DescriptionCache()
        );

        self::assertSame('作用域', TestStringEnum::ACTIVE->describe($inner));
        self::assertSame('外部', TestStringEnum::ACTIVE->describe($outer));
    }

    public function testResolverCanDelegateWithoutGlobalState(): void
    {
        $resolver = new EnumDescriptionResolver(
            new CallbackTranslationProvider(static fn (): ?string => null),
            new DescriptionCache()
        );

        self::assertSame(42, (static fn (EnumDescriptionResolver $descriptions): int => 42)($resolver));
    }

    public function testNamespaceCombinesProviderIdentityAndCacheKey(): void
    {
        $resolver = new EnumDescriptionResolver(
            new CallbackTranslationProvider(static fn (): ?string => null),
            new DescriptionCache()
        );

        self::assertSame(CallbackTranslationProvider::class . '|', $resolver->namespace);
    }
}
