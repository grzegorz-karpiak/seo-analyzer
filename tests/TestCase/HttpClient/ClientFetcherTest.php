<?php

declare(strict_types=1);

namespace Tests\TestCase\HttpClient;

use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use SeoAnalyzer\HttpClient\ClientFetcher;
use SeoAnalyzer\HttpClient\ClientInterface;
use SeoAnalyzer\HttpClient\Exception\ErrorCode;
use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\HttpClient\RedirectHistoryAwareInterface;
use Tests\TestCase;

final class ClientFetcherTest extends TestCase
{
    public function testFetchMapsThePsrResponseToAFetchResponse(): void
    {
        $client = self::createStub(ClientInterface::class);
        $client->method('get')->willReturn(
            new Response(200, ['Content-Type' => ['text/html'], 'X-Test' => ['a', 'b']], '<html></html>')
        );

        $result = (new ClientFetcher($client))->fetch('https://example.org/page');

        self::assertSame('https://example.org/page', $result->finalUrl);
        self::assertSame(200, $result->statusCode);
        self::assertSame(['Content-Type' => ['text/html'], 'X-Test' => ['a', 'b']], $result->headers);
        self::assertSame('<html></html>', $result->body);
        self::assertSame([], $result->redirectChain);
        self::assertGreaterThanOrEqual(0.0, $result->loadTime);
    }

    public function testFetchUsesTheRedirectHistoryOfTheClient(): void
    {
        $client = self::createStubForIntersectionOfInterfaces([
            ClientInterface::class,
            RedirectHistoryAwareInterface::class,
        ]);
        if (!$client instanceof ClientInterface) {
            throw new \LogicException('Expected the client stub to implement ClientInterface.');
        }
        $client->method('get')->willReturn(new Response(200, [], 'final'));
        $client->method('getRedirectHistory')->willReturn(['https://example.org/final']);

        $result = (new ClientFetcher($client))->fetch('https://example.org/start');

        self::assertSame(['https://example.org/final'], $result->redirectChain);
        self::assertSame('https://example.org/final', $result->finalUrl);
    }

    public function testFetchFallsBackToTheRedirectHistoryHeader(): void
    {
        $client = self::createStub(ClientInterface::class);
        $client->method('get')->willReturn(
            new Response(200, ['X-Guzzle-Redirect-History' => ['https://example.org/final']], 'final')
        );

        $result = (new ClientFetcher($client))->fetch('https://example.org/start');

        self::assertSame(['https://example.org/final'], $result->redirectChain);
        self::assertSame('https://example.org/final', $result->finalUrl);
    }

    public function testFetchForwardsTheOptionsToTheClient(): void
    {
        $client = $this->createMock(ClientInterface::class);
        $client->expects(self::once())
            ->method('get')
            ->with('https://example.org', ['timeout' => 5])
            ->willReturn(new Response(200, [], ''));

        (new ClientFetcher($client))->fetch('https://example.org', ['timeout' => 5]);
    }

    public function testFetchClosesTheBodyStream(): void
    {
        $stream = $this->createMock(StreamInterface::class);
        $stream->method('getContents')->willReturn('<html></html>');
        $stream->expects(self::once())->method('close');

        $response = self::createStub(ResponseInterface::class);
        $response->method('getBody')->willReturn($stream);
        $response->method('getStatusCode')->willReturn(200);

        $client = self::createStub(ClientInterface::class);
        $client->method('get')->willReturn($response);

        $result = (new ClientFetcher($client))->fetch('https://example.org');

        self::assertSame('<html></html>', $result->body);
    }

    public function testFetchPropagatesHttpExceptions(): void
    {
        $client = self::createStub(ClientInterface::class);
        $client->method('get')->willThrowException(
            new HttpException('Connection failed', ErrorCode::HTTP_NETWORK_FAILURE)
        );

        $this->expectException(HttpException::class);
        (new ClientFetcher($client))->fetch('https://example.org');
    }
}
