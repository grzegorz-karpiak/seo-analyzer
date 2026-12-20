<?php

declare(strict_types=1);

namespace Tests\TestCase;

use PHPUnit\Framework\Attributes\DataProvider;
use SeoAnalyzer\Factor;
use SeoAnalyzer\HttpClient\Client;
use SeoAnalyzer\HttpClient\ClientInterface;
use SeoAnalyzer\HttpClient\Exception\ErrorCode;
use SeoAnalyzer\HttpClient\Exception\InputException;
use SeoAnalyzer\Page;
use Tests\TestCase;

final class UrlPolicyTest extends TestCase
{
    /**
     * @return array<string, array{string, ErrorCode}>
     */
    public static function rejectedUrlProvider(): array
    {
        return [
            'ftp scheme' => ['ftp://example.com/file', ErrorCode::INPUT_SCHEME_NOT_ALLOWED],
            'file scheme' => ['file:///etc/passwd', ErrorCode::INPUT_SCHEME_NOT_ALLOWED],
            'javascript scheme' => ['javascript:alert(1)', ErrorCode::INPUT_SCHEME_NOT_ALLOWED],
            'data scheme' => ['data:text/html,<h1>x</h1>', ErrorCode::INPUT_SCHEME_NOT_ALLOWED],
            'mailto scheme' => ['mailto:user@example.com', ErrorCode::INPUT_SCHEME_NOT_ALLOWED],
            'uppercase ftp scheme' => ['FTP://example.com', ErrorCode::INPUT_SCHEME_NOT_ALLOWED],
            'user and password' => ['http://user:pass@example.com/', ErrorCode::INPUT_CREDENTIALS_NOT_ALLOWED],
            'user only' => ['http://user@example.com/', ErrorCode::INPUT_CREDENTIALS_NOT_ALLOWED],
            'https credentials' => ['https://user:pass@example.com/', ErrorCode::INPUT_CREDENTIALS_NOT_ALLOWED],
            'missing host' => ['http://', ErrorCode::INPUT_INVALID_URL],
            'missing host https' => ['https://', ErrorCode::INPUT_INVALID_URL],
        ];
    }

    /**
     * @return array<string, array{string, ErrorCode}>
     */
    public static function rejectedClientUrlProvider(): array
    {
        return self::rejectedUrlProvider() + [
            'relative url' => ['example.com', ErrorCode::INPUT_INVALID_URL],
            'empty url' => ['', ErrorCode::INPUT_INVALID_URL],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function acceptedPageUrlProvider(): array
    {
        return [
            'http' => ['http://example.com'],
            'https' => ['https://example.com/path?q=1#fragment'],
            'uppercase scheme' => ['HTTPS://EXAMPLE.COM'],
            'port' => ['https://example.com:8443/'],
            'ipv6 host' => ['http://[::1]/'],
        ];
    }

    #[DataProvider('rejectedUrlProvider')]
    public function testPageRejectsUrl(string $url, ErrorCode $expectedErrorCode): void
    {
        $clientMock = $this->createMock(ClientInterface::class);
        $clientMock->expects(self::never())->method('get');

        try {
            new Page($url, null, $clientMock);
            self::fail(sprintf('Expected InputException for "%s".', $url));
        } catch (InputException $e) {
            self::assertSame($expectedErrorCode, $e->errorCode());
        }
    }

    #[DataProvider('rejectedClientUrlProvider')]
    public function testClientRejectsUrl(string $url, ErrorCode $expectedErrorCode): void
    {
        try {
            (new Client())->get($url);
            self::fail(sprintf('Expected InputException for "%s".', $url));
        } catch (InputException $e) {
            self::assertSame($expectedErrorCode, $e->errorCode());
        }
    }

    #[DataProvider('acceptedPageUrlProvider')]
    public function testPageAcceptsAllowedUrl(string $url): void
    {
        $page = new Page($url, null, $this->getClientMock());

        self::assertSame($url, $page->url);
    }

    public function testPageAddsHttpSchemeWhenMissing(): void
    {
        $page = new Page('example.com', null, $this->getClientMock());

        self::assertSame('http://example.com', $page->url);
    }

    public function testPageMarksHttpsUrlAsSsl(): void
    {
        $page = new Page('https://example.com', null, $this->getClientMock());

        self::assertTrue($page->getFactor(Factor::SSL));
    }
}
