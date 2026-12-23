<?php

declare(strict_types=1);

namespace Tests\TestCase;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\NetworkTimeoutException;
use GuzzleHttp\Handler\CurlHandler;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\FulfilledPromise;
use GuzzleHttp\Psr7\PumpStream;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use SeoAnalyzer\Factor;
use SeoAnalyzer\HttpClient\Client;
use SeoAnalyzer\HttpClient\Exception\ErrorCode;
use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\HttpClient\Exception\InputException;
use SeoAnalyzer\HttpClient\FetcherInterface;
use SeoAnalyzer\HttpClient\FetchPolicy;
use SeoAnalyzer\HttpClient\HostResolverInterface;
use SeoAnalyzer\HttpClient\SystemHostResolver;
use SeoAnalyzer\Page;
use Tests\TestCase;

final class UrlPolicyTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        // The redirect tests fake the handler, so libcurl never runs; define its
        // option constants when ext-curl is not loaded (local and CI images).
        if (!defined('CURLOPT_PROXY')) {
            define('CURLOPT_PROXY', 10004);
        }
        if (!defined('CURLOPT_RESOLVE')) {
            define('CURLOPT_RESOLVE', 10203);
        }
    }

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
        $fetcherMock = $this->createMock(FetcherInterface::class);
        $fetcherMock->expects(self::never())->method('fetch');

        try {
            new Page($url, null, $fetcherMock);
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
        $page = new Page($url, null, $this->getFetcherMock());

        self::assertSame($url, $page->url);
    }

    public function testPageAddsHttpSchemeWhenMissing(): void
    {
        $page = new Page('example.com', null, $this->getFetcherMock());

        self::assertSame('http://example.com', $page->url);
    }

    public function testPageMarksHttpsUrlAsSsl(): void
    {
        $page = new Page('https://example.com', null, $this->getFetcherMock());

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
        $handlerStack = HandlerStack::create(new MockHandler([new Response(200, ['Content-Type' => 'text/html'])]));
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
        $handlerStack = HandlerStack::create(new MockHandler([new Response(200, ['Content-Type' => 'text/html'])]));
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

    public function testFetchPolicyNormalizesContentTypes(): void
    {
        $policy = new FetchPolicy(allowedContentTypes: [' Text/HTML ', 'application/xhtml+xml']);

        self::assertSame(['text/html', 'application/xhtml+xml'], $policy->allowedContentTypes);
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

    public function testClientRejectsRedirectToProhibitedDestination(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient(
            [new Response(302, ['Location' => 'http://internal.example.com/']), new Response(200, ['Content-Type' => 'text/html'])],
            $requests,
            $options,
            ['example.com' => ['93.184.216.34'], 'internal.example.com' => ['10.0.0.1']]
        );

        try {
            $client->get('http://example.com/');
            self::fail('Expected HttpException for a redirect to a private address.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_DESTINATION_DENIED, $e->errorCode());
        }
        self::assertCount(1, $requests);
    }

    public function testClientCapsRedirectHops(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient(
            [
                new Response(302, ['Location' => '/one']),
                new Response(302, ['Location' => '/two']),
                new Response(302, ['Location' => '/three']),
            ],
            $requests,
            $options,
            ['example.com' => ['93.184.216.34']],
            new FetchPolicy(maxRedirects: 2)
        );

        try {
            $client->get('http://example.com/');
            self::fail('Expected HttpException when the redirect cap is exceeded.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_REDIRECT_POLICY, $e->errorCode());
        }
        // The initial request and the two allowed hops; the third redirect is refused.
        self::assertCount(3, $requests);
    }

    public function testClientResolvesRelativeRedirectsAndTracksHistory(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient(
            [
                new Response(301, ['Location' => '/first']),
                new Response(302, ['Location' => 'second?x=1']),
                new Response(200, ['Content-Type' => 'text/html'], 'ok'),
            ],
            $requests,
            $options
        );

        $response = $client->get('http://example.com/start');

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('ok', (string) $response->getBody());
        self::assertSame('http://example.com/first', (string) $requests[1]->getUri());
        self::assertSame('http://example.com/second?x=1', (string) $requests[2]->getUri());
        self::assertSame(
            ['http://example.com/first', 'http://example.com/second?x=1'],
            $client->getRedirectHistory($response)
        );
        self::assertSame(['301', '302'], $response->getHeader('X-Guzzle-Redirect-Status-History'));
    }

    public function testClientPinsRedirectDestination(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient(
            [new Response(302, ['Location' => 'http://other.example.com/']), new Response(200, ['Content-Type' => 'text/html'])],
            $requests,
            $options,
            [
                'example.com' => ['93.184.216.34'],
                'other.example.com' => ['93.184.216.35'],
            ]
        );

        $client->get('http://example.com/');

        $curlOptions = $options[1]['curl'] ?? null;
        self::assertIsArray($curlOptions);
        self::assertSame(['other.example.com:80:93.184.216.35'], $curlOptions[CURLOPT_RESOLVE]);
    }

    public function testClientDropsCredentialsOnCrossOriginRedirect(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient(
            [new Response(302, ['Location' => 'http://other.example.com/']), new Response(200, ['Content-Type' => 'text/html'])],
            $requests,
            $options,
            [
                'example.com' => ['93.184.216.34'],
                'other.example.com' => ['93.184.216.35'],
            ]
        );

        $client->get('http://example.com/', [
            'headers' => ['Authorization' => 'Bearer secret', 'Cookie' => 'a=b'],
        ]);

        self::assertSame('Bearer secret', $requests[0]->getHeaderLine('Authorization'));
        self::assertSame('a=b', $requests[0]->getHeaderLine('Cookie'));
        self::assertSame('', $requests[1]->getHeaderLine('Authorization'));
        self::assertSame('', $requests[1]->getHeaderLine('Cookie'));
    }

    public function testClientKeepsCredentialsOnSameOriginRedirect(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient(
            [new Response(302, ['Location' => '/next']), new Response(200, ['Content-Type' => 'text/html'])],
            $requests,
            $options
        );

        $client->get('http://example.com/', [
            'headers' => ['Authorization' => 'Bearer secret', 'Cookie' => 'a=b'],
        ]);

        self::assertSame('Bearer secret', $requests[1]->getHeaderLine('Authorization'));
        self::assertSame('a=b', $requests[1]->getHeaderLine('Cookie'));
    }

    public function testClientRejectsRedirectToDisallowedScheme(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient(
            [new Response(302, ['Location' => 'ftp://example.com/file']), new Response(200, ['Content-Type' => 'text/html'])],
            $requests,
            $options
        );

        try {
            $client->get('http://example.com/');
            self::fail('Expected InputException for a redirect to a disallowed scheme.');
        } catch (InputException $e) {
            self::assertSame(ErrorCode::INPUT_SCHEME_NOT_ALLOWED, $e->errorCode());
        }
        self::assertCount(1, $requests);
    }

    public function testClientRejectsRedirectWithCredentials(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient(
            [new Response(302, ['Location' => 'http://user:pass@example.com/']), new Response(200, ['Content-Type' => 'text/html'])],
            $requests,
            $options
        );

        try {
            $client->get('http://example.com/');
            self::fail('Expected InputException for a redirect carrying credentials.');
        } catch (InputException $e) {
            self::assertSame(ErrorCode::INPUT_CREDENTIALS_NOT_ALLOWED, $e->errorCode());
        }
        self::assertCount(1, $requests);
    }

    public function testClientReturnsRedirectWhenFollowingIsDisabled(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient(
            [new Response(302, ['Location' => '/next'])],
            $requests,
            $options
        );

        $response = $client->get('http://example.com/', ['allow_redirects' => false]);

        self::assertSame(302, $response->getStatusCode());
        self::assertCount(1, $requests);
        self::assertSame([], $client->getRedirectHistory($response));
    }

    public function testClientReturnsRedirectWithoutLocation(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient([new Response(302)], $requests, $options);

        $response = $client->get('http://example.com/');

        self::assertSame(302, $response->getStatusCode());
        self::assertCount(1, $requests);
    }

    public function testClientAppliesFetchPolicyTimeouts(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient([new Response(200, ['Content-Type' => 'text/html'])], $requests, $options);

        $client->get('http://example.com/');

        self::assertSame(5.0, $options[0]['connect_timeout']);
        self::assertSame(10.0, $options[0]['timeout']);
    }

    public function testClientAppliesCustomFetchPolicyTimeouts(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient(
            [new Response(200, ['Content-Type' => 'text/html'])],
            $requests,
            $options,
            fetchPolicy: new FetchPolicy(connectTimeout: 2.0, totalTimeout: 3.0)
        );

        $client->get('http://example.com/');

        self::assertSame(2.0, $options[0]['connect_timeout']);
        self::assertSame(3.0, $options[0]['timeout']);
    }

    public function testCallerCanOnlyTightenTheTotalTimeout(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient([new Response(200, ['Content-Type' => 'text/html']), new Response(200, ['Content-Type' => 'text/html'])], $requests, $options);

        $client->get('http://example.com/', ['timeout' => 1.5]);
        $client->get('http://example.com/', ['timeout' => 30]);

        self::assertSame(1.5, $options[0]['timeout']);
        self::assertSame(10.0, $options[1]['timeout']);
    }

    public function testZeroTimeoutDoesNotDisableThePolicy(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient([new Response(200, ['Content-Type' => 'text/html'])], $requests, $options);

        $client->get('http://example.com/', ['timeout' => 0]);

        self::assertSame(10.0, $options[0]['timeout']);
    }

    public function testClientMapsTimeoutToTimeoutErrorCode(): void
    {
        $handlerStack = HandlerStack::create(new CurlHandler());
        $handlerStack->push(
            static fn (callable $handler): callable => static function (
                RequestInterface $request,
                array $requestOptions
            ): never {
                throw new NetworkTimeoutException('cURL error 28: Operation timed out', $request);
            }
        );
        $client = new Client($handlerStack, $this->getResolverMock(['93.184.216.34']));

        try {
            $client->get('http://example.com/');
            self::fail('Expected HttpException for a timeout.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_TIMEOUT, $e->errorCode());
        }
    }

    public function testClientKeepsNetworkFailureForOtherTransportErrors(): void
    {
        $handlerStack = HandlerStack::create(new CurlHandler());
        $handlerStack->push(
            static fn (callable $handler): callable => static function (
                RequestInterface $request,
                array $requestOptions
            ): never {
                throw new ConnectException('cURL error 7: Connection refused', $request);
            }
        );
        $client = new Client($handlerStack, $this->getResolverMock(['93.184.216.34']));

        try {
            $client->get('http://example.com/');
            self::fail('Expected HttpException for a transport error.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_NETWORK_FAILURE, $e->errorCode());
        }
    }

    public function testClientRejectsADeclaredOversizedBody(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient(
            [new Response(200, ['Content-Length' => '11'], 'short')],
            $requests,
            $options,
            fetchPolicy: new FetchPolicy(maxBodyBytes: 10)
        );

        try {
            $client->get('http://example.com/');
            self::fail('Expected HttpException for a declared oversized body.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_RESPONSE_TOO_LARGE, $e->errorCode());
        }
    }

    public function testClientRejectsABufferedOversizedBody(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient(
            [new Response(200, [], str_repeat('a', 11))],
            $requests,
            $options,
            fetchPolicy: new FetchPolicy(maxBodyBytes: 10)
        );

        try {
            $client->get('http://example.com/');
            self::fail('Expected HttpException for a buffered oversized body.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_RESPONSE_TOO_LARGE, $e->errorCode());
        }
    }

    public function testClientStopsReadingAnOversizedStreamedBody(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient(
            [new Response(200, ['Content-Type' => 'text/html'], new PumpStream(static fn (int $length): string => str_repeat('a', 4)))],
            $requests,
            $options,
            fetchPolicy: new FetchPolicy(maxBodyBytes: 10)
        );

        $response = $client->get('http://example.com/');

        try {
            $response->getBody()->getContents();
            self::fail('Expected HttpException while reading an oversized streamed body.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_RESPONSE_TOO_LARGE, $e->errorCode());
        }
    }

    public function testClientAllowsABodyAtTheLimit(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient(
            [new Response(200, ['Content-Type' => 'text/html'], 'abcdefghij')],
            $requests,
            $options,
            fetchPolicy: new FetchPolicy(maxBodyBytes: 10)
        );

        $response = $client->get('http://example.com/');

        self::assertSame('abcdefghij', $response->getBody()->getContents());
    }

    public function testPageRejectsAnOversizedStreamedBody(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient(
            [new Response(200, ['Content-Type' => 'text/html'], new PumpStream(static fn (int $length): string => str_repeat('a', 4)))],
            $requests,
            $options,
            fetchPolicy: new FetchPolicy(maxBodyBytes: 10)
        );

        $page = new Page('http://example.com/', null, $client);
        try {
            $page->parse();
            self::fail('Expected HttpException from Page for an oversized body.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_RESPONSE_TOO_LARGE, $e->errorCode());
        }
    }

    public function testClientAcceptsTheAllowedContentTypes(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient(
            [
                new Response(200, ['Content-Type' => 'text/html; charset=utf-8']),
                new Response(200, ['Content-Type' => 'Application/XHTML+XML']),
            ],
            $requests,
            $options
        );

        $html = $client->get('http://example.com/');
        self::assertSame(200, $html->getStatusCode());
        $xhtml = $client->get('http://example.com/');
        self::assertSame(200, $xhtml->getStatusCode());
    }

    public function testClientRejectsUnsupportedContentType(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient(
            [new Response(200, ['Content-Type' => 'application/json'])],
            $requests,
            $options
        );

        try {
            $client->get('http://example.com/');
            self::fail('Expected HttpException for an unsupported content type.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_UNSUPPORTED_CONTENT_TYPE, $e->errorCode());
        }
    }

    public function testClientRejectsMissingContentType(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient([new Response(200)], $requests, $options);

        try {
            $client->get('http://example.com/');
            self::fail('Expected HttpException for a missing content type.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_UNSUPPORTED_CONTENT_TYPE, $e->errorCode());
        }
    }

    public function testClientRejectsNonSuccessStatus(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient(
            [new Response(404, ['Content-Type' => 'text/html'])],
            $requests,
            $options
        );

        try {
            $client->get('http://example.com/');
            self::fail('Expected HttpException for a 404 response.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_RESPONSE_STATUS, $e->errorCode());
            self::assertStringContainsString('404', $e->getMessage());
        }
    }

    public function testClientReportsStatusBeforeContentType(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient(
            [new Response(500, ['Content-Type' => 'application/json'])],
            $requests,
            $options
        );

        try {
            $client->get('http://example.com/');
            self::fail('Expected HttpException for a 500 response.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_RESPONSE_STATUS, $e->errorCode());
        }
    }

    public function testClientChecksContentTypeAfterRedirects(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient(
            [new Response(302, ['Location' => '/data.json']), new Response(200, ['Content-Type' => 'application/json'])],
            $requests,
            $options
        );

        try {
            $client->get('http://example.com/');
            self::fail('Expected HttpException for a redirected non-HTML response.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_UNSUPPORTED_CONTENT_TYPE, $e->errorCode());
        }
        self::assertCount(2, $requests);
    }

    public function testPerRequestFetchPolicyOverridesContentTypes(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient(
            [new Response(200, ['Content-Type' => 'text/plain'])],
            $requests,
            $options
        );

        $response = $client->get('http://example.com/', [
            'fetch_policy' => new FetchPolicy(allowedContentTypes: ['text/plain']),
        ]);

        self::assertSame(200, $response->getStatusCode());
    }

    public function testPerRequestFetchPolicyReplacesTheClientPolicy(): void
    {
        $requests = [];
        $options = [];
        $client = $this->getRedirectingClient(
            [new Response(302, ['Location' => '/one']), new Response(200, ['Content-Type' => 'text/html'])],
            $requests,
            $options,
            fetchPolicy: new FetchPolicy(maxRedirects: 5)
        );

        try {
            $client->get('http://example.com/', ['fetch_policy' => new FetchPolicy(maxRedirects: 0)]);
            self::fail('Expected HttpException when the per-request redirect cap is exceeded.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_REDIRECT_POLICY, $e->errorCode());
        }
        self::assertCount(1, $requests);
    }

    /**
     * Builds a client whose handler passes the destination-pinning check but
     * serves queued responses instead of touching the network.
     *
     * @param list<ResponseInterface> $responses
     * @param list<RequestInterface> $requests Captured requests, filled by the handler.
     * @param list<array<string, mixed>> $options Captured request options, filled by the handler.
     * @param array<string, list<string>> $addresses Resolved addresses per host.
     */
    private function getRedirectingClient(
        array $responses,
        array &$requests,
        array &$options,
        array $addresses = ['example.com' => ['93.184.216.34']],
        ?FetchPolicy $fetchPolicy = null
    ): Client {
        $queue = $responses;
        $handlerStack = HandlerStack::create(new CurlHandler());
        $handlerStack->push(
            static function (callable $handler) use (&$queue, &$requests, &$options): callable {
                return static function (
                    RequestInterface $request,
                    array $requestOptions
                ) use (&$queue, &$requests, &$options): FulfilledPromise {
                    $requests[] = $request;
                    $options[] = $requestOptions;
                    $response = array_shift($queue);

                    return new FulfilledPromise(
                        $response instanceof ResponseInterface ? $response : new Response(200, ['Content-Type' => 'text/html'])
                    );
                };
            }
        );
        $resolver = self::createStub(HostResolverInterface::class);
        $resolver->method('resolve')->willReturnCallback(
            static fn (string $host): array => $addresses[$host] ?? []
        );

        return new Client($handlerStack, $resolver, $fetchPolicy);
    }
}
