<?php

declare(strict_types=1);

namespace SeoAnalyzer\HttpClient;

use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use WeakMap;

/**
 * Adapts a FetcherInterface to the ClientInterface the pipeline still expects
 * until Stage 4 replaces it with the fetcher port.
 */
final class FetcherClientAdapter implements ClientInterface, RedirectHistoryAwareInterface
{
    /**
     * @var WeakMap<ResponseInterface, string[]>
     */
    private WeakMap $redirectHistories;

    public function __construct(private readonly FetcherInterface $fetcher)
    {
        $this->redirectHistories = new WeakMap();
    }

    public function get(string $url, array $options = []): ResponseInterface
    {
        $fetched = $this->fetcher->fetch($url, $options);
        $response = new Response($fetched->statusCode, $fetched->headers, $fetched->body);
        $this->redirectHistories[$response] = $fetched->redirectChain;
        return $response;
    }

    /**
     * @return string[]
     */
    public function getRedirectHistory(ResponseInterface $response): array
    {
        return $this->redirectHistories[$response] ?? [];
    }
}
