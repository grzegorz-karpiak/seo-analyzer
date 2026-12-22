<?php

declare(strict_types=1);

namespace SeoAnalyzer\HttpClient;

use Psr\Http\Message\ResponseInterface;

/**
 * Adapts the built-in ClientInterface transport to the FetcherInterface
 * extension point.
 */
final class ClientFetcher implements FetcherInterface
{
    public function __construct(private readonly ClientInterface $client)
    {
    }

    public function fetch(string $url, array $options = []): FetchResponse
    {
        $startTime = microtime(true);
        $response = $this->client->get($url, $options);
        $loadTime = microtime(true) - $startTime;

        $redirectChain = array_values(array_map(strval(...), $this->redirectHistory($response)));
        $finalUrl = $redirectChain === [] ? $url : (string) end($redirectChain);

        $headers = [];
        foreach ($response->getHeaders() as $name => $values) {
            $headers[(string) $name] = array_map(strval(...), $values);
        }

        $body = $response->getBody();
        try {
            $content = $body->getContents();
        } finally {
            // Release the connection even when the size limit aborts the read.
            $body->close();
        }

        return new FetchResponse(
            finalUrl: $finalUrl,
            statusCode: $response->getStatusCode(),
            headers: $headers,
            body: $content,
            redirectChain: $redirectChain,
            loadTime: round($loadTime, 4),
        );
    }

    /**
     * Returns the redirect history of a response.
     *
     * Falls back to the redirect header for clients not implementing
     * RedirectHistoryAwareInterface.
     *
     * @return string[]
     */
    private function redirectHistory(ResponseInterface $response): array
    {
        if ($this->client instanceof RedirectHistoryAwareInterface) {
            return $this->client->getRedirectHistory($response);
        }
        return $response->getHeader('X-Guzzle-Redirect-History');
    }
}
