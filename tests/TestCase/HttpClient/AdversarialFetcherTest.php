<?php

declare(strict_types=1);

namespace Tests\TestCase\HttpClient;

use RuntimeException;
use SeoAnalyzer\Analyzer;
use SeoAnalyzer\HttpClient\Exception\ErrorCode;
use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\HttpClient\FetcherInterface;
use SeoAnalyzer\HttpClient\FetchResponse;
use Tests\TestCase;

/**
 * Hostile or malformed fetcher output must never crash the analyzer silently
 * or be swallowed before it reaches the report.
 */
final class AdversarialFetcherTest extends TestCase
{
    public function testUnusualStatusAndEmptyBodyDoNotCrash(): void
    {
        $report = (new Analyzer($this->fetcherReturning(
            new FetchResponse('https://example.org/final', 599, [], '')
        )))->analyzeUrl('https://example.org/start');

        self::assertSame('url', $report->target['source']);
        $response = $report->response;
        if (!is_array($response)) {
            self::fail('Expected response metadata');
        }
        self::assertSame(599, $response['statusCode'] ?? null);
    }

    public function testMultiValueAndMixedCaseHeadersReachTheReport(): void
    {
        $report = (new Analyzer($this->fetcherReturning(new FetchResponse(
            finalUrl: 'https://example.org',
            statusCode: 200,
            headers: ['X-Multi' => ['a', 'b'], 'content-type' => ['text/html; charset=utf-8']],
            body: '<html lang="en"><title>Example</title></html>',
        ))))->analyzeUrl('https://example.org');

        $response = $report->response;
        if (!is_array($response)) {
            self::fail('Expected response metadata');
        }
        $headers = $response['headers'] ?? null;
        if (!is_array($headers)) {
            self::fail('Expected response headers');
        }
        self::assertSame(['a', 'b'], $headers['X-Multi'] ?? null);
        self::assertSame(['text/html; charset=utf-8'], $headers['content-type'] ?? null);
    }

    public function testNonUrlRedirectEntriesStayStrings(): void
    {
        $chain = ['', 'not a url', 'https://example.org/final'];
        $report = (new Analyzer($this->fetcherReturning(new FetchResponse(
            finalUrl: 'https://example.org/final',
            statusCode: 200,
            headers: ['Content-Type' => ['text/html']],
            body: '<html lang="en"><title>Example</title></html>',
            redirectChain: $chain,
        ))))->analyzeUrl('https://example.org/start');

        $response = $report->response;
        if (!is_array($response)) {
            self::fail('Expected response metadata');
        }
        self::assertSame($chain, $response['redirectChain'] ?? null);
    }

    public function testTransportExceptionsPropagate(): void
    {
        $fetcher = self::createStub(FetcherInterface::class);
        $fetcher->method('fetch')->willThrowException(
            new HttpException('Blocked', ErrorCode::HTTP_RESPONSE_STATUS)
        );

        $this->expectException(HttpException::class);
        (new Analyzer($fetcher))->analyzeUrl('https://example.org');
    }

    public function testUnexpectedFetcherErrorsPropagate(): void
    {
        $fetcher = self::createStub(FetcherInterface::class);
        $fetcher->method('fetch')->willThrowException(new RuntimeException('Broken fetcher'));

        $this->expectException(RuntimeException::class);
        (new Analyzer($fetcher))->analyzeUrl('https://example.org');
    }

    private function fetcherReturning(FetchResponse $response): FetcherInterface
    {
        $fetcher = self::createStub(FetcherInterface::class);
        $fetcher->method('fetch')->willReturn($response);

        return $fetcher;
    }
}
