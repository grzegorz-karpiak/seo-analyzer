<?php

declare(strict_types=1);

namespace Tests\TestCase;

use GuzzleHttp\Psr7\Response;
use InvalidArgumentException;
use SeoAnalyzer\AnalysisContext;
use SeoAnalyzer\HttpClient\ClientInterface;
use SeoAnalyzer\HttpClient\Exception\ErrorCode;
use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\HttpClient\Exception\InputException;
use Tests\TestCase;

final class AnalysisContextTest extends TestCase
{
    public function testFromHtmlCreatesContext(): void
    {
        $html = '<html lang="en"><title>Test</title></html>';
        $context = AnalysisContext::fromHtml($html, 'en_GB', 'http://example.com');

        self::assertSame('html', $context->source);
        self::assertSame($html, $context->content);
        self::assertSame('en_GB', $context->locale);
        self::assertSame('http://example.com', $context->requestedUrl);
        self::assertSame('http://example.com', $context->finalUrl);
        self::assertNull($context->response);
        self::assertFalse($context->hasTransportMetadata());
    }

    public function testFromHtmlWithDefaults(): void
    {
        $html = '<html></html>';
        $context = AnalysisContext::fromHtml($html);

        self::assertSame('html', $context->source);
        self::assertSame($html, $context->content);
        self::assertSame('en_GB', $context->locale);
        self::assertNull($context->requestedUrl);
        self::assertNull($context->finalUrl);
    }

    public function testFromFileCreatesContext(): void
    {
        $filename = __DIR__ . '/../data/test.html';
        $context = AnalysisContext::fromFile($filename, 'pl_PL', 'http://example.com/file');

        self::assertSame('html', $context->source);
        self::assertStringContainsString('<html', $context->content);
        self::assertSame('pl_PL', $context->locale);
        self::assertSame('http://example.com/file', $context->requestedUrl);
        self::assertNull($context->response);
    }

    public function testFromFileThrowsOnMissingFile(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AnalysisContext::fromFile('/non/existent/file.html');
    }

    public function testFromUrlCreatesContext(): void
    {
        $clientMock = $this->createClientMock();
        $context = AnalysisContext::fromUrl('http://www.example.org', 'en_GB', $clientMock);

        self::assertSame('url', $context->source);
        self::assertSame('http://www.example.org', $context->requestedUrl);
        self::assertSame('http://www.example.org', $context->finalUrl);
        self::assertStringContainsString('<html', $context->content);
        self::assertSame('en_GB', $context->locale);
        self::assertNotNull($context->response);
        self::assertSame(200, $context->getStatusCode());
        self::assertTrue($context->hasTransportMetadata());
        self::assertTrue($context->isSecure() === false); // http, not https
    }

    public function testFromUrlWithRedirect(): void
    {
        $clientMock = $this->createRedirectClientMock();
        $context = AnalysisContext::fromUrl('http://www.example.org', 'en_GB', $clientMock);

        self::assertSame('url', $context->source);
        self::assertSame('http://www.example.org', $context->requestedUrl);
        self::assertSame('http://www.example.org/final', $context->finalUrl);
        self::assertNotNull($context->response);
        self::assertCount(1, $context->getRedirectChain());
        self::assertSame('http://www.example.org/final', $context->getRedirectChain()[0]);
    }

    public function testFromUrlThrowsOnInvalidUrl(): void
    {
        try {
            // URL with empty host after parsing should fail validation
            AnalysisContext::fromUrl('http://');
            self::fail('Expected InputException');
        } catch (InputException $e) {
            self::assertSame(ErrorCode::INPUT_INVALID_URL, $e->errorCode());
        }
    }

    public function testFromUrlThrowsOnDisallowedScheme(): void
    {
        try {
            AnalysisContext::fromUrl('ftp://example.com');
            self::fail('Expected InputException');
        } catch (InputException $e) {
            self::assertSame(ErrorCode::INPUT_SCHEME_NOT_ALLOWED, $e->errorCode());
        }
    }

    public function testFromUrlThrowsOnCredentials(): void
    {
        try {
            AnalysisContext::fromUrl('http://user:pass@example.com');
            self::fail('Expected InputException');
        } catch (InputException $e) {
            self::assertSame(ErrorCode::INPUT_CREDENTIALS_NOT_ALLOWED, $e->errorCode());
        }
    }

    public function testFromUrlThrowsOnNetworkFailure(): void
    {
        $clientMock = self::createStub(ClientInterface::class);
        $clientMock->method('get')->willThrowException(
            new HttpException('Connection failed', ErrorCode::HTTP_NETWORK_FAILURE)
        );

        $this->expectException(HttpException::class);
        AnalysisContext::fromUrl('http://invalid-url', 'en_GB', $clientMock);
    }

    public function testHasTransportMetadata(): void
    {
        $htmlContext = AnalysisContext::fromHtml('<html></html>');
        self::assertFalse($htmlContext->hasTransportMetadata());

        $clientMock = $this->createClientMock();
        $urlContext = AnalysisContext::fromUrl('http://www.example.org', 'en_GB', $clientMock);
        self::assertTrue($urlContext->hasTransportMetadata());
    }

    public function testGettersReturnNullForHtmlMode(): void
    {
        $context = AnalysisContext::fromHtml('<html></html>');

        self::assertNull($context->getStatusCode());
        self::assertEmpty($context->getHeaders());
        self::assertEmpty($context->getRedirectChain());
        self::assertNull($context->getLoadTime());
    }

    public function testGettersReturnValuesForUrlMode(): void
    {
        $clientMock = $this->createClientMock();
        $context = AnalysisContext::fromUrl('http://www.example.org', 'en_GB', $clientMock);

        self::assertSame(200, $context->getStatusCode());
        self::assertIsFloat($context->getLoadTime());
    }

    public function testIsSecure(): void
    {
        $httpContext = AnalysisContext::fromHtml('<html></html>', 'en_GB', 'http://example.com');
        self::assertFalse($httpContext->isSecure());

        $httpsContext = AnalysisContext::fromHtml('<html></html>', 'en_GB', 'https://example.com');
        self::assertTrue($httpsContext->isSecure());

        $noUrlContext = AnalysisContext::fromHtml('<html></html>');
        self::assertFalse($noUrlContext->isSecure());
    }

    public function testConstructorValidatesSource(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new AnalysisContext(null, null, 'invalid', null, '<html></html>');
    }

    public function testConstructorRequiresUrlForUrlSource(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new AnalysisContext(null, null, 'url', null, '<html></html>');
    }

    public function testReadonlyProperties(): void
    {
        $context = AnalysisContext::fromHtml('<html></html>');

        // Properties are readonly, attempting to modify should cause error
        self::assertSame('html', $context->source);
        self::assertSame('<html></html>', $context->content);
    }

    private function createClientMock(): ClientInterface
    {
        $clientMock = self::createStub(ClientInterface::class);
        $clientMock->method('get')->willReturn(
            new Response(200, ['Content-Type' => 'text/html'], '<html lang="en"><title>Test</title></html>')
        );
        return $clientMock;
    }

    private function createRedirectClientMock(): ClientInterface
    {
        $clientMock = self::createStub(ClientInterface::class);
        $clientMock->method('get')->willReturn(
            new Response(200, ['Content-Type' => 'text/html', 'X-Guzzle-Redirect-History' => ['http://www.example.org/final']], '<html lang="en"><title>Final</title></html>')
        );
        // Uses fallback to X-Guzzle-Redirect-History header
        return $clientMock;
    }
}
