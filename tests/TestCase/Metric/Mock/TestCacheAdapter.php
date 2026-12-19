<?php

declare(strict_types=1);

namespace Tests\TestCase\Metric\Mock;

use DateInterval;
use Psr\SimpleCache\CacheInterface;

/**
 * Cache adapter throwing an exception on every read, used to test invalid key handling.
 */
final class TestCacheAdapter implements CacheInterface
{
    public function get(string $key, mixed $default = null): mixed
    {
        throw new TestCacheInvalidKeyException(sprintf('Invalid cache key "%s".', $key));
    }

    public function set(string $key, mixed $value, DateInterval|int|null $ttl = null): bool
    {
        return true;
    }

    public function delete(string $key): bool
    {
        return true;
    }

    public function clear(): bool
    {
        return true;
    }

    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        return [];
    }

    /**
     * @param iterable<mixed, mixed> $values
     */
    public function setMultiple(iterable $values, DateInterval|int|null $ttl = null): bool
    {
        return true;
    }

    public function deleteMultiple(iterable $keys): bool
    {
        return true;
    }

    public function has(string $key): bool
    {
        return false;
    }
}
