<?php

declare(strict_types=1);

namespace Initearth\ThinkEnum\Tests;

use Initearth\ThinkEnum\Support\I18n\DescriptionCache;
use PHPUnit\Framework\TestCase;

final class DescriptionCacheTest extends TestCase
{
    public function testCapacityIsConfigurable(): void
    {
        $cache = new DescriptionCache(2);
        $cache->set('Enum', 'a', '1');
        $cache->set('Enum', 'b', '2');
        $cache->set('Enum', 'c', '3');

        self::assertSame(2, $cache->count);
        self::assertSame(2, $cache->maxEntries);
        self::assertNull($cache->get('Enum', 'a'));
    }

    public function testLruEviction(): void
    {
        $cache = new DescriptionCache();

        for ($i = 0; $i < 256; ++$i) {
            $cache->set('Enum', "k{$i}", "v{$i}");
        }

        self::assertSame(256, $cache->count);

        // 命中 k0 后将其提升为最近使用，再插入时应淘汰 k1
        self::assertSame('v0', $cache->get('Enum', 'k0'));
        $cache->set('Enum', 'k256', 'v256');

        self::assertSame(256, $cache->count);
        self::assertNull($cache->get('Enum', 'k1'));
        self::assertSame('v0', $cache->get('Enum', 'k0'));
        self::assertSame('v256', $cache->get('Enum', 'k256'));
    }

    public function testProviderNamespaceIsPartOfKey(): void
    {
        $cache = new DescriptionCache();
        $cache->set('Enum', 'ProviderA' . "\0" . 'k', 'a');
        $cache->set('Enum', 'ProviderB' . "\0" . 'k', 'b');

        self::assertSame('a', $cache->get('Enum', 'ProviderA' . "\0" . 'k'));
        self::assertSame('b', $cache->get('Enum', 'ProviderB' . "\0" . 'k'));
    }

    public function testClearOnlyAffectsOneEnum(): void
    {
        $cache = new DescriptionCache();
        $cache->set('EnumA', 'k', 'a');
        $cache->set('EnumB', 'k', 'b');

        $cache->clear('EnumA');

        self::assertNull($cache->get('EnumA', 'k'));
        self::assertSame('b', $cache->get('EnumB', 'k'));
    }

    public function testCapacityMustBePositive(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $cache = new DescriptionCache(0);
        self::assertInstanceOf(DescriptionCache::class, $cache);
    }
}
