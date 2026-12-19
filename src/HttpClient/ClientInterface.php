<?php

declare(strict_types=1);

namespace SeoAnalyzer\HttpClient;

use Psr\Http\Message\ResponseInterface;
use SeoAnalyzer\HttpClient\Exception\HttpException;

interface ClientInterface
{
    /**
     * @param string $url
     * @param array{
     *     headers?: array<string, string>,
     *     timeout?: float|int,
     *     allow_redirects?: bool|array{track_redirects?: bool, max?: int, strict?: bool}
     * } $options Request options, overriding the defaults.
     * @return ResponseInterface
     * @throws HttpException
     */
    public function get(string $url, array $options = []): ResponseInterface;
}
