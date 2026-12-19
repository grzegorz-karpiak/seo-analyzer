<?php

declare(strict_types=1);

namespace SeoAnalyzer\HttpClient;

use Psr\Http\Message\ResponseInterface;

/**
 * Optional interface for HTTP clients able to expose the redirect history of a response.
 *
 * Kept separate from ClientInterface so existing client implementations stay compatible.
 */
interface RedirectHistoryAwareInterface
{
    /**
     * Returns the list of URLs the request was redirected through.
     *
     * @param ResponseInterface $response
     * @return string[]
     */
    public function getRedirectHistory(ResponseInterface $response): array;
}
