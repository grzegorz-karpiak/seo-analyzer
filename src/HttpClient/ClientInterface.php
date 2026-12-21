<?php

declare(strict_types=1);

namespace SeoAnalyzer\HttpClient;

use Psr\Http\Message\ResponseInterface;
use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\HttpClient\Exception\InputException;

interface ClientInterface
{
    /**
     * @param string $url
     * @param array{
     *     headers?: array<string, string>,
     *     timeout?: float|int,
     *     allow_redirects?: bool,
     *     fetch_policy?: FetchPolicy
     * } $options Request options, overriding the defaults. `allow_redirects: false`
     *            disables following redirects; the cap comes from the effective
     *            `FetchPolicy`. A `fetch_policy` replaces the client's policy for
     *            this request only.
     * @return ResponseInterface
     * @throws HttpException
     * @throws InputException When the URL is not an absolute http/https URL without credentials.
     */
    public function get(string $url, array $options = []): ResponseInterface;
}
