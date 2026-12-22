<?php

declare(strict_types=1);

namespace SeoAnalyzer\HttpClient;

/**
 * Immutable result of one fetch, independent of the transport implementation.
 */
final readonly class FetchResponse
{
    /**
     * @param array<string, string[]> $headers Response headers keyed by name
     * @param string[] $redirectChain URLs the request was redirected through, in order
     * @param float $loadTime Time spent fetching, in seconds
     */
    public function __construct(
        public string $finalUrl,
        public int $statusCode,
        public array $headers,
        public string $body,
        public array $redirectChain = [],
        public float $loadTime = 0.0,
    ) {
    }
}
