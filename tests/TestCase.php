<?php

declare(strict_types=1);

namespace Tests;

use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase as PhpUnitTestCase;
use SeoAnalyzer\Cache;
use SeoAnalyzer\HttpClient\FetcherInterface;
use SeoAnalyzer\HttpClient\FetchResponse;

abstract class TestCase extends PhpUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        (new Cache())->clear();
    }

    /**
     * @param string|null $response Response body content to be returned
     * @param string[] $redirects Redirect history to be returned
     */
    public function getFetcherMock(?string $response = null, array $redirects = ['https://redirect.example.org']): FetcherInterface&Stub
    {
        if ($response === null || $response === '') {
            $response = (string) file_get_contents(__DIR__ . '/data/test.html');
        }
        $fetcherStub = self::createStub(FetcherInterface::class);
        $fetcherStub->method('fetch')->willReturnCallback(
            static function (string $url) use ($response, $redirects): FetchResponse {
                $redirectChain = $redirects;

                return new FetchResponse(
                    finalUrl: $redirectChain === [] ? $url : (string) end($redirectChain),
                    statusCode: 200,
                    headers: ['Content-Type' => ['text/html']],
                    body: $response,
                    redirectChain: $redirectChain,
                    loadTime: 0.01,
                );
            }
        );

        return $fetcherStub;
    }
}
