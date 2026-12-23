<?php

declare(strict_types=1);

namespace SeoAnalyzer;

use Psr\SimpleCache\CacheInterface;
use Psr\SimpleCache\InvalidArgumentException;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Component\Cache\Psr16Cache;

/**
 * Thin PSR-16 cache helper used internally by the analyzer.
 */
class Cache
{
    public const DEFAULT_NAMESPACE = 'seoanalyzer';

    private const DEFAULT_TTL = 300;

    /**
     * Returns the cache key for a fetched document, shared by the fetchers and
     * the analyzer so an already fetched page is not requested twice.
     */
    public static function pageContentKey(string $url): string
    {
        return 'page_content_' . sha1($url);
    }

    private CacheInterface $adapter;

    /**
     * @param CacheInterface|null $adapter Adapter to use, defaults to a filesystem cache.
     * @param string $namespace Cache namespace, separated per project by default.
     * @param string|null $directory Cache directory, defaults to $SEO_ANALYZER_CACHE_DIR or the system temp dir.
     */
    public function __construct(?CacheInterface $adapter = null, string $namespace = self::DEFAULT_NAMESPACE, ?string $directory = null)
    {
        if ($adapter !== null) {
            $this->adapter = $adapter;
            return;
        }
        if ($directory === null) {
            $envDirectory = getenv('SEO_ANALYZER_CACHE_DIR');
            $directory = is_string($envDirectory) && $envDirectory !== ''
                ? $envDirectory
                : sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'seo-analyzer';
        }
        $this->adapter = new Psr16Cache(new FilesystemAdapter($namespace, self::DEFAULT_TTL, $directory));
    }

    /**
     * Returns cached value for given key, running (and caching) the callback on a miss.
     *
     * @param string $key Cache key
     * @param callable $callback Function returning the data to cache
     * @param int|null $ttl Cache time in seconds. If empty the default ttl is used.
     * @return mixed
     */
    public function remember(string $key, callable $callback, ?int $ttl = null): mixed
    {
        try {
            if ($this->adapter->has($key)) {
                return $this->adapter->get($key);
            }
        } catch (InvalidArgumentException) {
            // Invalid key: compute the value but do not try to cache it.
            return $callback();
        }
        $value = $callback();
        if ($value !== false) {
            $this->set($key, $value, $ttl);
        }
        return $value;
    }

    /**
     * Returns cached item or false if there is no cache entry for that key.
     *
     * @param string $cacheKey
     * @return mixed
     */
    public function get(string $cacheKey): mixed
    {
        try {
            return $this->adapter->get($cacheKey, false);
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /**
     * Stores value in cache.
     *
     * @param string $cacheKey
     * @param mixed $value
     * @param int|null $ttl
     * @return bool
     */
    public function set(string $cacheKey, mixed $value, ?int $ttl = null): bool
    {
        try {
            return $this->adapter->set($cacheKey, $value, $ttl);
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /**
     * Removes all entries from the cache.
     */
    public function clear(): void
    {
        $this->adapter->clear();
    }
}
