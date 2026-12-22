<?php

declare(strict_types=1);

namespace Tests\TestCase\HttpClient;

use GuzzleHttp\Psr7\Response;
use SeoAnalyzer\HttpClient\ClientInterface;
use SeoAnalyzer\HttpClient\FetcherClientAdapter;
use SeoAnalyzer\HttpClient\FetcherInterface;
use SeoAnalyzer\HttpClient\FetchResponse;
use SeoAnalyzer\HttpClient\RedirectHistoryAwareInterface;
use Tests\TestCase;

final class FetcherClientAdapterTest extends TestCase
{
    public function testGetMapsTheFetchResponseToAPsr7Response(): void
    {
        $fetcher = self::createStub(FetcherInterface::class);
        $fetcher->method('fetch')->willReturn(new FetchResponse(
            finalUrl: 'https://example.org/final',
            statusCode: 201,
            headers: ['Content-Type' => ['text/html'], 'X-Test' => ['a', 'b']],
            body: '<html></html>',
            redirectChain: ['https://example.org/final'],
            loadTime: 0.25,
        ));

        $adapter = new FetcherClientAdapter($fetcher);
        $response = $adapter->get('https://example.org/start');

        self::assertSame(201, $response->getStatusCode());
        self::assertSame(['text/html'], $response->getHeader('Content-Type'));
        self::assertSame(['a', 'b'], $response->getHeader('X-Test'));
        self::assertSame('<html></html>', (string) $response->getBody());
        self::assertSame(['https://example.org/final'], $adapter->getRedirectHistory($response));
    }

    public function testGetRedirectHistoryIsEmptyForUnknownResponses(): void
    {
        $adapter = new FetcherClientAdapter(self::createStub(FetcherInterface::class));

        self::assertSame([], $adapter->getRedirectHistory(new Response(200, [], '')));
    }

    public function testGetForwardsTheOptionsToTheFetcher(): void
    {
        $fetcher = $this->createMock(FetcherInterface::class);
        $fetcher->expects(self::once())
            ->method('fetch')
            ->with('https://example.org', ['timeout' => 5])
            ->willReturn(new FetchResponse('https://example.org', 200, [], ''));

        (new FetcherClientAdapter($fetcher))->get('https://example.org', ['timeout' => 5]);
    }

    public function testAdapterStillProvidesTheMainClientInterface(): void
    {
        $adapter = new FetcherClientAdapter(self::createStub(FetcherInterface::class));

        self::assertInstanceOf(ClientInterface::class, $adapter);
        self::assertInstanceOf(RedirectHistoryAwareInterface::class, $adapter);
    }
}
