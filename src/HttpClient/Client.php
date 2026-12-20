<?php

declare(strict_types=1);

namespace SeoAnalyzer\HttpClient;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RedirectMiddleware;
use Psr\Http\Message\ResponseInterface;
use SeoAnalyzer\HttpClient\Exception\ErrorCode;
use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\HttpClient\Exception\InputException;

class Client implements ClientInterface, RedirectHistoryAwareInterface
{
    private const USER_AGENT = 'grgk-seo-analyzer/2.0';

    private const DEFAULT_OPTIONS = [
        'allow_redirects' => ['track_redirects' => true],
        'headers' => [
            'User-Agent' => self::USER_AGENT
        ],
        'timeout' => 10
    ];

    /**
     * @inheritdoc
     */
    public function get(string $url, array $options = []): ResponseInterface
    {
        self::assertAllowedUrl($url);
        try {
            return (new GuzzleClient())->request('GET', $url, $options + self::DEFAULT_OPTIONS);
        } catch (GuzzleException $e) {
            throw new HttpException(
                'Error getting url: ' . $e->getMessage(),
                ErrorCode::HTTP_NETWORK_FAILURE,
                $e
            );
        }
    }

    /**
     * Rejects URLs that are not absolute http/https URLs or that carry credentials.
     *
     * @param string $url
     * @throws InputException
     */
    private static function assertAllowedUrl(string $url): void
    {
        $parsedUrl = parse_url($url);
        if ($parsedUrl === false || !isset($parsedUrl['scheme'])) {
            throw new InputException(sprintf('Invalid URL: "%s".', $url), ErrorCode::INPUT_INVALID_URL);
        }
        $scheme = $parsedUrl['scheme'];
        if (!in_array(strtolower($scheme), ['http', 'https'], true)) {
            throw new InputException(
                sprintf('URL scheme not allowed: "%s".', $url),
                ErrorCode::INPUT_SCHEME_NOT_ALLOWED
            );
        }
        if (isset($parsedUrl['user']) || isset($parsedUrl['pass'])) {
            throw new InputException(
                'URL credentials are not allowed.',
                ErrorCode::INPUT_CREDENTIALS_NOT_ALLOWED
            );
        }
        if (!isset($parsedUrl['host']) || $parsedUrl['host'] === '') {
            throw new InputException(sprintf('Invalid URL: "%s".', $url), ErrorCode::INPUT_INVALID_URL);
        }
    }

    /**
     * @inheritdoc
     */
    public function getRedirectHistory(ResponseInterface $response): array
    {
        return $response->getHeader(RedirectMiddleware::HISTORY_HEADER);
    }
}
