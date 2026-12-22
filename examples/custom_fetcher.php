<?php

/**
 * Custom fetcher example
 *
 * Plugs a custom transport into the analyzer through FetcherInterface. The
 * fetcher below adds an Authorization header and delegates the request to the
 * built-in client; Analyzer accepts a fetcher wherever it accepts a client
 * until ClientInterface is phased out.
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use SeoAnalyzer\Analyzer;
use SeoAnalyzer\HttpClient\Client;
use SeoAnalyzer\HttpClient\ClientFetcher;
use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\HttpClient\FetcherInterface;
use SeoAnalyzer\HttpClient\FetchResponse;

/**
 * Adds a bearer token to every request of the wrapped fetcher.
 */
final class AuthorizedFetcher implements FetcherInterface
{
    public function __construct(
        private readonly FetcherInterface $inner,
        private readonly string $token,
    ) {
    }

    public function fetch(string $url, array $options = []): FetchResponse
    {
        $headers = $options['headers'] ?? [];
        $headers['Authorization'] = 'Bearer ' . $this->token;
        $options['headers'] = $headers;

        return $this->inner->fetch($url, $options);
    }
}

try {
    $fetcher = new AuthorizedFetcher(new ClientFetcher(new Client()), 'your-api-token');
    $report = (new Analyzer($fetcher))->analyzeUrl('https://example.com');
    print_r($report->toArray());
} catch (HttpException $e) {
    echo 'Error loading page: ' . $e->getMessage() . PHP_EOL;
}
