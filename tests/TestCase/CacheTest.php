<?php

declare(strict_types=1);

namespace Tests\TestCase;

use SeoAnalyzer\Cache;
use Tests\TestCase;
use Tests\TestCase\Metric\Mock\TestCacheAdapter;

final class CacheTest extends TestCase
{
    public function testRememberPass(): void
    {
        $cache = new Cache();
        $cache->clear();

        $value = $cache->remember('testCacheKey', static fn (): string => 'initialValue');
        self::assertSame('initialValue', $value);

        $valueCached = $cache->remember('testCacheKey', static fn (): string => 'newValue');
        self::assertSame('initialValue', $valueCached);

        $cache->clear();
        $valueRefreshed = $cache->remember('testCacheKey', static fn (): string => 'newValueOneMoreTime');
        self::assertSame('newValueOneMoreTime', $valueRefreshed);
    }

    public function testRememberPassOnInvalidKey(): void
    {
        $cache = new Cache();

        $value = $cache->remember('@', static fn (): string => 'someTestValue');
        self::assertSame('someTestValue', $value);

        $value = $cache->remember('@', static fn (): string => 'someNewTestValue');
        self::assertSame('someNewTestValue', $value);
    }

    public function testGetFailOnInvalidKey(): void
    {
        self::assertFalse((new Cache())->get('@'));
    }

    public function testSetFailOnInvalidKey(): void
    {
        self::assertFalse((new Cache())->set('@', 'value'));
    }

    public function testGetFailOnInvalidArgumentExceptionFromAdapter(): void
    {
        $cache = new Cache(new TestCacheAdapter());
        $cache->set('test', 'test');
        self::assertFalse($cache->get('test'));
    }
}
