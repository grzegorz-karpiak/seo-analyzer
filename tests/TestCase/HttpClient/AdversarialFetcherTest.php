<?php

declare(strict_types=1);

namespace Tests\TestCase\HttpClient;

use GuzzleHttp\Psr7\Response;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use RuntimeException;
use SeoAnalyzer\HttpClient\ClientFetcher;
use SeoAnalyzer\HttpClient\ClientInterface;
use SeoAnalyzer\HttpClient\Exception\ErrorCode;
use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\HttpClient\Exception\InputException;
use SeoAnalyzer\HttpClient\FetcherClientAdapter;
use SeoAnalyzer\HttpClient\FetcherInterface;
use SeoAnalyzer\HttpClient\FetchResponse;
use Tests\TestCase;

/**
 * Hostile or malformed fetcher output must never crash the analyzer silently,
 * smuggle headers or be swallowed by an adapter.
 */
final class AdversarialFetcherTest extends TestCase
{
    public function testAdapterKeepsAnEmptyBodyAndAnUnusualStatus(): void
    {
        $adapter = new FetcherClientAdapter($this->fetcherReturning(
            new FetchResponse('https://example.org/final', 599, [], '')
        ));

        $response = $adapter->get('https://example.org/start');

        self::assertSame(599, $response->getStatusCode());
        self::assertSame('', (string) $response->getBody());
        self::assertSame([], $response->getHeaders());
    }

    public function testAdapterKeepsMultiValueAndMixedCaseHeaders(): void
    {
        $adapter = new FetcherClientAdapter($this->fetcherReturning(new FetchResponse(
            'https://example.org',
            200,
            ['X-Multi' => ['a', 'b'], 'content-type' => ['text/html; charset=utf-8']],
            '<html></html>',
        )));

        $response = $adapter->get('https://example.org');

        self::assertSame(['a', 'b'], $response->getHeader('X-Multi'));
        self::assertSame('text/html; charset=utf-8', $response->getHeaderLine('Content-Type'));
    }

    public function testAdapterRejectsHeaderInjection(): void
    {
        $adapter = new FetcherClientAdapter($this->fetcherReturning(new FetchResponse(
            'https://example.org',
            200,
            ['X-Test' => ["value\r\nX-Injected: yes"]],
            '',
        )));

        $this->expectException(InvalidArgumentException::class);
        $adapter->get('https://example.org');
    }

    public function testAdapterRejectsAnEmptyHeaderValueList(): void
    {
        $adapter = new FetcherClientAdapter($this->fetcherReturning(new FetchResponse(
            'https://example.org',
            200,
            ['X-Empty' => []],
            '',
        )));

        $this->expectException(InvalidArgumentException::class);
        $adapter->get('https://example.org');
    }

    public function testAdapterKeepsTheWholeRedirectChainInOrder(): void
    {
        $chain = ['https://example.org/a', 'https://example.org/b', 'https://example.org/b', 'not a url'];
        $adapter = new FetcherClientAdapter($this->fetcherReturning(
            new FetchResponse('https://example.org/final', 200, [], '', $chain)
        ));

        $response = $adapter->get('https://example.org/start');

        self::assertSame($chain, $adapter->getRedirectHistory($response));
        self::assertSame([], $adapter->getRedirectHistory(new Response(200, [], '')));
    }

    public function testAdapterPropagatesTransportExceptions(): void
    {
        $fetcher = self::createStub(FetcherInterface::class);
        $fetcher->method('fetch')->willThrowException(
            new HttpException('Blocked', ErrorCode::HTTP_RESPONSE_STATUS)
        );

        $this->expectException(HttpException::class);
        (new FetcherClientAdapter($fetcher))->get('https://example.org');
    }

    public function testAdapterPropagatesUnexpectedFetcherErrors(): void
    {
        $fetcher = self::createStub(FetcherInterface::class);
        $fetcher->method('fetch')->willThrowException(new RuntimeException('Broken fetcher'));

        $this->expectException(RuntimeException::class);
        (new FetcherClientAdapter($fetcher))->get('https://example.org');
    }

    public function testClientFetcherKeepsAnEmptyBody(): void
    {
        $client = self::createStub(ClientInterface::class);
        $client->method('get')->willReturn(new Response(204, [], ''));

        $result = (new ClientFetcher($client))->fetch('https://example.org/page');

        self::assertSame(204, $result->statusCode);
        self::assertSame('', $result->body);
        self::assertSame('https://example.org/page', $result->finalUrl);
    }

    public function testClientFetcherKeepsMultiValueHeaders(): void
    {
        $client = self::createStub(ClientInterface::class);
        $client->method('get')->willReturn(new Response(200, ['X-Multi' => ['a', 'b']], 'body'));

        $result = (new ClientFetcher($client))->fetch('https://example.org');

        self::assertSame(['X-Multi' => ['a', 'b']], $result->headers);
    }

    public function testClientFetcherClosesTheBodyWhenReadingFails(): void
    {
        $stream = $this->createMock(StreamInterface::class);
        $stream->method('getContents')->willThrowException(new RuntimeException('stream failure'));
        $stream->expects(self::once())->method('close');

        $response = self::createStub(ResponseInterface::class);
        $response->method('getBody')->willReturn($stream);
        $response->method('getStatusCode')->willReturn(200);

        $client = self::createStub(ClientInterface::class);
        $client->method('get')->willReturn($response);

        $this->expectException(RuntimeException::class);
        (new ClientFetcher($client))->fetch('https://example.org');
    }

    public function testClientFetcherKeepsNonUrlRedirectEntriesAsStrings(): void
    {
        $client = self::createStub(ClientInterface::class);
        $client->method('get')->willReturn(new Response(
            200,
            ['X-Guzzle-Redirect-History' => ['', 'not a url', 'https://example.org/final']],
            'body'
        ));

        $result = (new ClientFetcher($client))->fetch('https://example.org/start');

        self::assertSame(['', 'not a url', 'https://example.org/final'], $result->redirectChain);
        self::assertSame('https://example.org/final', $result->finalUrl);
    }

    public function testClientFetcherPropagatesInputExceptions(): void
    {
        $client = self::createStub(ClientInterface::class);
        $client->method('get')->willThrowException(
            new InputException('URL credentials are not allowed.', ErrorCode::INPUT_CREDENTIALS_NOT_ALLOWED)
        );

        $this->expectException(InputException::class);
        (new ClientFetcher($client))->fetch('https://user:pass@example.org');
    }

    private function fetcherReturning(FetchResponse $response): FetcherInterface
    {
        $fetcher = self::createStub(FetcherInterface::class);
        $fetcher->method('fetch')->willReturn($response);

        return $fetcher;
    }
}
