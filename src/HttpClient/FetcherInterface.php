<?php

declare(strict_types=1);

namespace SeoAnalyzer\HttpClient;

use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\HttpClient\Exception\InputException;

/**
 * Extension point for fetching a URL: the default implementation is the
 * built-in HTTP client, and consumers can plug in authenticated, proxied or
 * cached transports.
 */
interface FetcherInterface
{
    /**
     * @param string $url Absolute http/https URL to fetch
     * @param array{
     *     headers?: array<string, string>,
     *     timeout?: float|int,
     *     allow_redirects?: bool,
     *     fetch_policy?: FetchPolicy
     * } $options Transport options, implementation-specific
     * @return FetchResponse
     * @throws HttpException
     * @throws InputException When the URL is not an absolute http/https URL without credentials.
     */
    public function fetch(string $url, array $options = []): FetchResponse;
}
