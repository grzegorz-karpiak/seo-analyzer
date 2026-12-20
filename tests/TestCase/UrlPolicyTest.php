<?php

declare(strict_types=1);

namespace Tests\TestCase;

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use SeoAnalyzer\Factor;
use SeoAnalyzer\HttpClient\Client;
use SeoAnalyzer\HttpClient\ClientInterface;
use SeoAnalyzer\HttpClient\Exception\ErrorCode;
use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\HttpClient\Exception\InputException;
use SeoAnalyzer\HttpClient\FetchPolicy;
use SeoAnalyzer\HttpClient\HostResolverInterface;
use SeoAnalyzer\HttpClient\SystemHostResolver;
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

    /**
     * @return array<string, array{string}>
     */
    public static function prohibitedAddressProvider(): array
    {
        return [
            'unspecified ipv4' => ['0.0.0.0'],
            'private ipv4' => ['10.0.0.1'],
            'cgnat' => ['100.64.0.1'],
            'cloud metadata cgnat' => ['100.100.100.200'],
            'loopback ipv4' => ['127.0.0.1'],
            'link-local metadata' => ['169.254.169.254'],
            'private 172' => ['172.16.0.1'],
            'ietf protocol assignment' => ['192.0.0.192'],
            'documentation ipv4' => ['192.0.2.1'],
            'private 192' => ['192.168.0.1'],
            'benchmarking' => ['198.18.0.1'],
            'documentation 198' => ['198.51.100.1'],
            'documentation 203' => ['203.0.113.1'],
            'multicast ipv4' => ['224.0.0.1'],
            'reserved ipv4' => ['255.255.255.255'],
            'unspecified ipv6' => ['::'],
            'loopback ipv6' => ['::1'],
            'discard ipv6' => ['100::1'],
            'documentation ipv6' => ['2001:db8::1'],
            'unique local ipv6' => ['fc00::1'],
            'cloud metadata ipv6' => ['fd00:ec2::254'],
            'link-local ipv6' => ['fe80::1'],
            'multicast ipv6' => ['ff02::1'],
            'ipv4-mapped loopback' => ['::ffff:127.0.0.1'],
            'ipv4-mapped private' => ['::ffff:10.0.0.1'],
            'nat64 loopback' => ['64:ff9b::7f00:1'],
            '6to4 loopback' => ['2002:7f00:1::'],
            'unparsable address' => ['not-an-ip'],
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

    #[DataProvider('prohibitedAddressProvider')]
    public function testClientRejectsProhibitedDestinationAddress(string $address): void
    {
        $client = new Client(hostResolver: $this->getResolverMock([$address]));

        try {
            $client->get('http://example.com/');
            self::fail(sprintf('Expected HttpException for "%s".', $address));
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_DESTINATION_DENIED, $e->errorCode());
        }
    }

    public function testClientRejectsHostWithAnyProhibitedAddress(): void
    {
        $client = new Client(hostResolver: $this->getResolverMock(['93.184.216.34', '10.0.0.1']));

        try {
            $client->get('http://example.com/');
            self::fail('Expected HttpException for a mixed address list.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_DESTINATION_DENIED, $e->errorCode());
        }
    }

    public function testClientRejectsPrivateIpLiteralHost(): void
    {
        $client = new Client(hostResolver: $this->getResolverMock(['127.0.0.1'], '127.0.0.1'));

        try {
            $client->get('http://127.0.0.1/');
            self::fail('Expected HttpException for a loopback IP literal.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_DESTINATION_DENIED, $e->errorCode());
        }
    }

    public function testClientReportsUnresolvableHostAsNetworkFailure(): void
    {
        $client = new Client(hostResolver: $this->getResolverMock([]));

        try {
            $client->get('http://example.com/');
            self::fail('Expected HttpException for an unresolvable host.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_NETWORK_FAILURE, $e->errorCode());
        }
    }

    public function testClientFailsClosedWhenHandlerCannotPin(): void
    {
        $handlerStack = HandlerStack::create(new MockHandler([new Response(200)]));
        $client = new Client($handlerStack, $this->getResolverMock(['93.184.216.34']));

        try {
            $client->get('http://example.com/');
            self::fail('Expected HttpException for a handler that cannot pin.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_DESTINATION_DENIED, $e->errorCode());
        }
    }

    public function testAllowedPrivateHostSkipsOnlyAddressPolicy(): void
    {
        $handlerStack = HandlerStack::create(new MockHandler([new Response(200)]));
        $client = new Client(
            $handlerStack,
            $this->getResolverMock(['127.0.0.1'], 'localhost'),
            new FetchPolicy(allowedPrivateHosts: ['localhost'])
        );

        try {
            $client->get('http://localhost/');
            self::fail('Expected HttpException because the handler cannot pin.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_DESTINATION_DENIED, $e->errorCode());
            self::assertStringContainsString('cannot pin', $e->getMessage());
        }
    }

    public function testAllowedPrivateHostDoesNotApplyToOtherHosts(): void
    {
        $client = new Client(
            hostResolver: $this->getResolverMock(['127.0.0.1']),
            fetchPolicy: new FetchPolicy(allowedPrivateHosts: ['localhost'])
        );

        try {
            $client->get('http://example.com/');
            self::fail('Expected HttpException for a host outside the test allowlist.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_DESTINATION_DENIED, $e->errorCode());
        }
    }

    public function testAllowedPrivateHostDoesNotBypassUrlChecks(): void
    {
        $resolver = $this->createMock(HostResolverInterface::class);
        $resolver->expects(self::never())->method('resolve');
        $client = new Client(
            hostResolver: $resolver,
            fetchPolicy: new FetchPolicy(allowedPrivateHosts: ['localhost'])
        );

        try {
            $client->get('http://user:pass@localhost/');
            self::fail('Expected InputException for URL credentials.');
        } catch (InputException $e) {
            self::assertSame(ErrorCode::INPUT_CREDENTIALS_NOT_ALLOWED, $e->errorCode());
        }
    }

    public function testFetchPolicyKeepsTheDocumentedDefaults(): void
    {
        $policy = new FetchPolicy();

        self::assertSame(5, $policy->maxRedirects);
        self::assertSame(5.0, $policy->connectTimeout);
        self::assertSame(10.0, $policy->totalTimeout);
        self::assertSame(2097152, $policy->maxBodyBytes);
        self::assertSame(['text/html', 'application/xhtml+xml'], $policy->allowedContentTypes);
        self::assertSame([], $policy->allowedPrivateHosts);
        self::assertFalse($policy->allowsPrivateHost('localhost'));
    }

    public function testSystemHostResolverReturnsIpLiterals(): void
    {
        $resolver = new SystemHostResolver();

        self::assertSame(['127.0.0.1'], $resolver->resolve('127.0.0.1'));
        self::assertSame(['::1'], $resolver->resolve('[::1]'));
    }

    /**
     * @param list<string> $addresses
     */
    private function getResolverMock(array $addresses, string $host = 'example.com'): HostResolverInterface
    {
        $resolver = $this->createMock(HostResolverInterface::class);
        $resolver->expects(self::once())->method('resolve')->with($host)->willReturn($addresses);

        return $resolver;
    }
}
