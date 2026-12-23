<?php

declare(strict_types=1);

namespace Tests\TestCase\HttpClient;

use ReflectionClass;
use SeoAnalyzer\HttpClient\FetchResponse;
use Tests\TestCase;

final class FetchResponseTest extends TestCase
{
    public function testExposesTheFetchedValues(): void
    {
        $response = new FetchResponse(
            finalUrl: 'https://example.org/final',
            statusCode: 200,
            headers: ['Content-Type' => ['text/html']],
            body: '<html></html>',
            redirectChain: ['https://example.org/final'],
            loadTime: 0.1234,
        );

        self::assertSame('https://example.org/final', $response->finalUrl);
        self::assertSame(200, $response->statusCode);
        self::assertSame(['Content-Type' => ['text/html']], $response->headers);
        self::assertSame('<html></html>', $response->body);
        self::assertSame(['https://example.org/final'], $response->redirectChain);
        self::assertSame(0.1234, $response->loadTime);
    }

    public function testRedirectChainAndLoadTimeDefaultToEmptyValues(): void
    {
        $response = new FetchResponse('https://example.org', 204, [], '');

        self::assertSame([], $response->redirectChain);
        self::assertSame(0.0, $response->loadTime);
    }

    public function testPropertiesAreReadonly(): void
    {
        $reflection = new ReflectionClass(FetchResponse::class);
        $properties = $reflection->getProperties();

        self::assertNotSame([], $properties);
        foreach ($properties as $property) {
            self::assertTrue($property->isReadOnly(), $property->getName() . ' must be readonly.');
        }
    }
}
