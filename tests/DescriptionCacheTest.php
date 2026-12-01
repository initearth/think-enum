<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Tests;

use Initearth\ThinkEnum\Support\Internal\DescriptionCache;
use PHPUnit\Framework\TestCase;

final class DescriptionCacheTest extends TestCase
{
    protected function tearDown(): void
    {
        DescriptionCache::clearAll();
        DescriptionCache::configure(256);
    }

    public function testCapacityIsConfigurable(): void
    {
        DescriptionCache::configure(2);
        DescriptionCache::set('Enum', 'a', '1');
        DescriptionCache::set('Enum', 'b', '2');
        DescriptionCache::set('Enum', 'c', '3');

        self::assertSame(2, DescriptionCache::count());
        self::assertSame(2, DescriptionCache::maxEntries());
        self::assertNull(DescriptionCache::get('Enum', 'a'));
    }

    public function testLruEviction(): void
    {
        DescriptionCache::clearAll();

        for ($i = 0; $i < 256; ++$i) {
            DescriptionCache::set('Enum', "k{$i}", "v{$i}");
        }

        self::assertSame(256, DescriptionCache::count());

        // 命中 k0 后将其提升为最近使用，再插入时应淘汰 k1
        self::assertSame('v0', DescriptionCache::get('Enum', 'k0'));
        DescriptionCache::set('Enum', 'k256', 'v256');

        self::assertSame(256, DescriptionCache::count());
        self::assertNull(DescriptionCache::get('Enum', 'k1'));
        self::assertSame('v0', DescriptionCache::get('Enum', 'k0'));
        self::assertSame('v256', DescriptionCache::get('Enum', 'k256'));
    }

    public function testProviderClassIsPartOfKey(): void
    {
        DescriptionCache::clearAll();

        DescriptionCache::set('Enum', 'ProviderA' . "\0" . 'k', 'a');
        DescriptionCache::set('Enum', 'ProviderB' . "\0" . 'k', 'b');

        self::assertSame('a', DescriptionCache::get('Enum', 'ProviderA' . "\0" . 'k'));
        self::assertSame('b', DescriptionCache::get('Enum', 'ProviderB' . "\0" . 'k'));
    }

    public function testClearOnlyAffectsOneEnum(): void
    {
        DescriptionCache::clearAll();
        DescriptionCache::set('EnumA', 'k', 'a');
        DescriptionCache::set('EnumB', 'k', 'b');

        DescriptionCache::clear('EnumA');

        self::assertNull(DescriptionCache::get('EnumA', 'k'));
        self::assertSame('b', DescriptionCache::get('EnumB', 'k'));
    }
}
