<?php

declare(strict_types=1);

namespace Tests\TestCase;

use GuzzleHttp\Handler\CurlHandler;
use GuzzleHttp\HandlerStack;
use SeoAnalyzer\Factor;
use SeoAnalyzer\HttpClient\Client;
use SeoAnalyzer\HttpClient\Exception\ErrorCode;
use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\HttpClient\FetchPolicy;
use SeoAnalyzer\Page;
use Tests\TestCase;

/**
 * End-to-end HTTP behaviour against a real local server: the cURL handler
 * connects, follows validated redirects and enforces the fetch limits.
 */
final class HttpIntegrationTest extends TestCase
{
    private const HOST = '127.0.0.1';

    private const STARTUP_TIMEOUT_SECONDS = 5.0;

    /**
     * @var resource|null The `php -S` process.
     */
    private mixed $serverProcess = null;

    private int $port = 0;

    private string $serverLog = '';

    protected function setUp(): void
    {
        parent::setUp();
        // The real client pins destination addresses through ext-curl; without
        // it the destination policy fails closed and nothing can be fetched.
        if (!extension_loaded('curl')) {
            self::markTestSkipped('The HTTP integration suite needs ext-curl for destination pinning.');
        }
        if (!function_exists('proc_open')) {
            self::markTestSkipped('The HTTP integration suite needs proc_open to start the local server.');
        }
        $this->startServer();
    }

    protected function tearDown(): void
    {
        $this->stopServer();
        parent::tearDown();
    }

    public function testFetchesHtmlPage(): void
    {
        $response = $this->client()->get($this->url('/ok'));

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('text/html', $response->getHeaderLine('Content-Type'));
        self::assertStringContainsString('Local test page', $response->getBody()->getContents());
    }

    public function testFollowsRedirectsAndTracksHistory(): void
    {
        $client = $this->client();

        $response = $client->get($this->url('/redirect'));

        self::assertSame(200, $response->getStatusCode());
        self::assertSame([$this->url('/ok')], $client->getRedirectHistory($response));
    }

    public function testCapsRedirectHops(): void
    {
        $client = $this->client($this->privateHostPolicy(maxRedirects: 2));

        try {
            $client->get($this->url('/loop'));
            self::fail('Expected HttpException when the redirect cap is exceeded.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_REDIRECT_POLICY, $e->errorCode());
        }
    }

    public function testRejectsRedirectToMetadataAddress(): void
    {
        try {
            $this->client()->get($this->url('/redirect-to-metadata'));
            self::fail('Expected HttpException for a redirect to a metadata address.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_DESTINATION_DENIED, $e->errorCode());
        }
    }

    public function testRejectsOversizedBody(): void
    {
        $client = $this->client($this->privateHostPolicy(maxBodyBytes: 1024));

        try {
            $client->get($this->url('/oversized'));
            self::fail('Expected HttpException for an oversized body.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_RESPONSE_TOO_LARGE, $e->errorCode());
        }
    }

    public function testRejectsUnsupportedContentType(): void
    {
        try {
            $this->client()->get($this->url('/json'));
            self::fail('Expected HttpException for an unsupported content type.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_UNSUPPORTED_CONTENT_TYPE, $e->errorCode());
        }
    }

    public function testRejectsNonSuccessStatus(): void
    {
        try {
            $this->client()->get($this->url('/missing'));
            self::fail('Expected HttpException for a 404 response.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_RESPONSE_STATUS, $e->errorCode());
        }
    }

    public function testDefaultPolicyRejectsLoopback(): void
    {
        try {
            $this->pinningClient()->get($this->url('/ok'));
            self::fail('Expected HttpException for loopback under the default policy.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_DESTINATION_DENIED, $e->errorCode());
        }
    }

    public function testRelaxedPolicyFetchesRobotsTxt(): void
    {
        // A per-request policy replaces the client policy entirely, so the
        // private-host exemption has to be repeated here.
        $client = $this->client(new FetchPolicy(
            allowedContentTypes: ['text/plain'],
            allowedPrivateHosts: [self::HOST]
        ));

        $response = $client->get($this->url('/robots.txt'));

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('User-agent: *', $response->getBody()->getContents());
    }

    public function testPageFetchesAndParsesHtml(): void
    {
        $page = new Page($this->url('/ok'), null, $this->client());

        self::assertNull($page->content);

        $page->parse();

        self::assertSame('Local test page', $page->getFactor(Factor::META_TITLE));
        self::assertIsString($page->content);
        self::assertStringContainsString('<h1>Local test page</h1>', $page->content);
    }

    public function testTimesOutOnASlowResponse(): void
    {
        $client = $this->client($this->privateHostPolicy(connectTimeout: 1.0, totalTimeout: 0.5));

        try {
            $client->get($this->url('/slow'));
            self::fail('Expected HttpException for a slow response.');
        } catch (HttpException $e) {
            self::assertSame(ErrorCode::HTTP_TIMEOUT, $e->errorCode());
        }
    }

    private function client(?FetchPolicy $policy = null): Client
    {
        return $this->pinningClient($policy ?? $this->privateHostPolicy());
    }

    /**
     * The stock HandlerStack wraps its handler in a closure when
     * allow_url_fopen is enabled, which the destination pinning check cannot
     * introspect, so the cURL handler is passed explicitly.
     */
    private function pinningClient(?FetchPolicy $policy = null): Client
    {
        return new Client(HandlerStack::create(new CurlHandler()), fetchPolicy: $policy);
    }

    private function privateHostPolicy(
        int $maxRedirects = FetchPolicy::DEFAULT_MAX_REDIRECTS,
        float $connectTimeout = FetchPolicy::DEFAULT_CONNECT_TIMEOUT,
        float $totalTimeout = FetchPolicy::DEFAULT_TOTAL_TIMEOUT,
        int $maxBodyBytes = FetchPolicy::DEFAULT_MAX_BODY_BYTES
    ): FetchPolicy {
        return new FetchPolicy(
            maxRedirects: $maxRedirects,
            connectTimeout: $connectTimeout,
            totalTimeout: $totalTimeout,
            maxBodyBytes: $maxBodyBytes,
            allowedPrivateHosts: [self::HOST]
        );
    }

    private function url(string $path): string
    {
        return sprintf('http://%s:%d%s', self::HOST, $this->port, $path);
    }

    private function startServer(): void
    {
        $this->port = $this->findFreePort();
        $logFile = tempnam(sys_get_temp_dir(), 'seo-analyzer-http-');
        if ($logFile === false) {
            self::fail('Could not create a log file for the local HTTP server.');
        }
        $this->serverLog = $logFile;
        $process = proc_open(
            [PHP_BINARY, '-S', sprintf('%s:%d', self::HOST, $this->port), dirname(__DIR__) . '/data/http-server.php'],
            [0 => ['pipe', 'r'], 1 => ['file', $logFile, 'a'], 2 => ['file', $logFile, 'a']],
            $pipes
        );
        if (!is_resource($process)) {
            self::fail('Could not start the local HTTP server.');
        }
        $this->serverProcess = $process;
        foreach ($pipes as $pipe) {
            fclose($pipe);
        }
        $this->waitForServer();
    }

    private function stopServer(): void
    {
        if (is_resource($this->serverProcess)) {
            proc_terminate($this->serverProcess);
            proc_close($this->serverProcess);
        }
        $this->serverProcess = null;
        if ($this->serverLog !== '' && is_file($this->serverLog)) {
            unlink($this->serverLog);
        }
        $this->serverLog = '';
    }

    private function findFreePort(): int
    {
        $socket = stream_socket_server(sprintf('tcp://%s:0', self::HOST));
        if ($socket === false) {
            self::fail('Could not allocate a free TCP port.');
        }
        $name = stream_socket_get_name($socket, false);
        fclose($socket);
        $separator = is_string($name) ? strrpos($name, ':') : false;
        if ($separator === false) {
            self::fail('Could not read the allocated TCP port.');
        }

        return (int) substr((string) $name, $separator + 1);
    }

    private function waitForServer(): void
    {
        $deadline = microtime(true) + self::STARTUP_TIMEOUT_SECONDS;
        do {
            if ($this->canServeHttp()) {
                return;
            }
            usleep(50_000);
        } while (microtime(true) < $deadline);

        self::fail(sprintf(
            "The local HTTP server did not start on port %d.\n%s",
            $this->port,
            $this->serverLogTail()
        ));
    }

    /**
     * A plain TCP connect is not enough: right after findFreePort() closes its
     * listening socket the kernel can still accept connections on that port, so
     * the probe asks for a real HTTP response.
     */
    private function canServeHttp(): bool
    {
        $errorCode = 0;
        $errorMessage = '';
        $connection = @stream_socket_client(
            sprintf('tcp://%s:%d', self::HOST, $this->port),
            $errorCode,
            $errorMessage,
            0.1
        );
        if (!is_resource($connection)) {
            return false;
        }
        stream_set_timeout($connection, 0, 200_000);
        fwrite($connection, "GET /ok HTTP/1.0\r\nHost: " . self::HOST . "\r\n\r\n");
        $statusLine = fgets($connection);
        fclose($connection);

        return is_string($statusLine) && str_starts_with($statusLine, 'HTTP/');
    }

    private function serverLogTail(): string
    {
        if ($this->serverLog === '' || !is_file($this->serverLog)) {
            return '(no server log)';
        }
        $log = (string) file_get_contents($this->serverLog);

        return $log === '' ? '(empty server log)' : substr($log, -2000);
    }
}
