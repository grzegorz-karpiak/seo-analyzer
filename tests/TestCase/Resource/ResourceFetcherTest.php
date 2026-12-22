<?php

declare(strict_types=1);

namespace Tests\TestCase\Resource;

use SeoAnalyzer\HttpClient\Exception\ErrorCode;
use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\HttpClient\FetcherInterface;
use SeoAnalyzer\HttpClient\FetchPolicy;
use SeoAnalyzer\HttpClient\FetchResponse;
use SeoAnalyzer\Resource\ResourceFetcher;
use Tests\TestCase;

final class ResourceFetcherTest extends TestCase
{
    public function testFetchesRobotsAndSitemapFromTheDocumentOrigin(): void
    {
        /** @var list<array{url: string, options: array<string, mixed>}> $calls */
        $calls = [];
        $fetcher = self::createStub(FetcherInterface::class);
        $fetcher->method('fetch')->willReturnCallback(
            static function (string $url, array $options = []) use (&$calls): FetchResponse {
                $calls[] = ['url' => $url, 'options' => $options];
                return new FetchResponse($url, 200, ['Content-Type' => ['text/plain']], 'body of ' . $url);
            }
        );

        $set = (new ResourceFetcher($fetcher))->fetchFor('https://example.org/some/page?x=1');

        self::assertSame('body of https://example.org/robots.txt', $set->robots);
        self::assertSame('body of https://example.org/sitemap.xml', $set->sitemap);
        self::assertCount(2, $calls);
        self::assertSame('https://example.org/robots.txt', $calls[0]['url']);
        self::assertSame('https://example.org/sitemap.xml', $calls[1]['url']);
        $policy = $calls[0]['options']['fetch_policy'] ?? null;
        self::assertInstanceOf(FetchPolicy::class, $policy);
        self::assertContains('text/plain', $policy->allowedContentTypes);
        self::assertContains('application/xml', $policy->allowedContentTypes);
    }

    public function testKeepsTheDocumentPort(): void
    {
        $fetcher = self::createStub(FetcherInterface::class);
        $fetcher->method('fetch')->willReturnCallback(
            static fn (string $url): FetchResponse => new FetchResponse($url, 200, [], $url)
        );

        $set = (new ResourceFetcher($fetcher))->fetchFor('http://example.org:8080/page');

        self::assertSame('http://example.org:8080/robots.txt', $set->robots);
        self::assertSame('http://example.org:8080/sitemap.xml', $set->sitemap);
    }

    public function testTransportFailuresDegradeToMissingResources(): void
    {
        $fetcher = self::createStub(FetcherInterface::class);
        $fetcher->method('fetch')->willThrowException(
            new HttpException('Not found', ErrorCode::HTTP_RESPONSE_STATUS)
        );

        $set = (new ResourceFetcher($fetcher))->fetchFor('https://example.org');

        self::assertTrue($set->isEmpty());
    }

    public function testOneFailureDoesNotHideTheOtherResource(): void
    {
        $fetcher = self::createStub(FetcherInterface::class);
        $fetcher->method('fetch')->willReturnCallback(
            static function (string $url): FetchResponse {
                if (str_ends_with($url, '/robots.txt')) {
                    throw new HttpException('Blocked', ErrorCode::HTTP_RESPONSE_STATUS);
                }
                return new FetchResponse($url, 200, [], 'sitemap');
            }
        );

        $set = (new ResourceFetcher($fetcher))->fetchFor('https://example.org');

        self::assertNull($set->robots);
        self::assertSame('sitemap', $set->sitemap);
    }

    public function testUnsupportedDocumentUrlFetchesNothing(): void
    {
        $fetcher = $this->createMock(FetcherInterface::class);
        $fetcher->expects(self::never())->method('fetch');

        $set = (new ResourceFetcher($fetcher))->fetchFor('mailto:contact@example.org');

        self::assertTrue($set->isEmpty());
    }
}
