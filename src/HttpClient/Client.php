<?php

declare(strict_types=1);

namespace SeoAnalyzer\HttpClient;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\RedirectMiddleware;
use Psr\Http\Message\ResponseInterface;
use SeoAnalyzer\HttpClient\Exception\ErrorCode;
use SeoAnalyzer\HttpClient\Exception\HttpException;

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
     * @inheritdoc
     */
    public function getRedirectHistory(ResponseInterface $response): array
    {
        return $response->getHeader(RedirectMiddleware::HISTORY_HEADER);
    }
}
