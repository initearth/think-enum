<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Tests;

use Initearth\ThinkEnum\Support\I18n\TranslationProviderRegistry;
use Initearth\ThinkEnum\Support\Key\EnumTranslationKey;
use Initearth\ThinkEnum\Tests\Fixtures\CallbackTranslationProvider;
use Initearth\ThinkEnum\Tests\Fixtures\TestStringEnum;
use PHPUnit\Framework\TestCase;

final class TranslationProviderRegistryTest extends TestCase
{
    protected function tearDown(): void
    {
        TranslationProviderRegistry::reset();
    }

    public function testWithProviderRestoresPreviousProvider(): void
    {
        $key = EnumTranslationKey::forCase(TestStringEnum::ACTIVE, 'enums');
        $outer = new CallbackTranslationProvider(static fn (string $item): ?string => $item === $key ? '外部' : null);
        $inner = new CallbackTranslationProvider(static fn (string $item): ?string => $item === $key ? '作用域' : null);

        TranslationProviderRegistry::set($outer);

        $scopedDescription = TranslationProviderRegistry::withProvider(
            $inner,
            static fn (): string => TestStringEnum::ACTIVE->description()
        );

        self::assertSame('作用域', $scopedDescription);
        self::assertSame($outer, TranslationProviderRegistry::get());
        self::assertSame('外部', TestStringEnum::ACTIVE->description());
    }

    public function testWithProviderRestoresDefaultWhenNoPreviousProvider(): void
    {
        TranslationProviderRegistry::reset();

        $result = TranslationProviderRegistry::withProvider(
            new CallbackTranslationProvider(static fn (): ?string => null),
            static fn (): int => 42
        );

        self::assertSame(42, $result);
        self::assertNotSame(null, TranslationProviderRegistry::get());
    }
}
