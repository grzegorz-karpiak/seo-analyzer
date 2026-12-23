<?php

declare(strict_types=1);

namespace SeoAnalyzer\HttpClient;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\ConnectTimeoutException;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\NetworkTimeoutException;
use GuzzleHttp\Exception\ResponseTimeoutException;
use GuzzleHttp\Handler\CurlHandler;
use GuzzleHttp\Handler\CurlMultiHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\StreamDecoratorTrait;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriComparator;
use GuzzleHttp\Psr7\UriResolver;
use GuzzleHttp\Psr7\Utils;
use GuzzleHttp\RedirectMiddleware;
use InvalidArgumentException;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;
use ReflectionProperty;
use RuntimeException;
use SeoAnalyzer\HttpClient\Exception\ErrorCode;
use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\HttpClient\Exception\InputException;
use SeoAnalyzer\Version;

/**
 * @phpstan-type RequestOptions array{
 *     headers?: array<string, string>,
 *     timeout?: float|int,
 *     connect_timeout?: float|int,
 *     allow_redirects?: bool,
 *     http_errors?: bool,
 *     fetch_policy?: FetchPolicy,
 *     proxy?: string,
 *     sink?: StreamInterface,
 *     curl?: array<int|string, mixed>
 * }
 * @phpstan-type RequestHandler callable(RequestInterface, array<array-key, mixed>): PromiseInterface<ResponseInterface, mixed>
 */
class Client implements FetcherInterface
{
    private const USER_AGENT = 'grgk-seo-analyzer/' . Version::VERSION;

    private const DEFAULT_OPTIONS = [
        'headers' => [
            'User-Agent' => self::USER_AGENT
        ],
    ];

    /**
     * @var list<string>
     */
    private const PROHIBITED_IPV4_RANGES = [
        '0.0.0.0/8',
        '10.0.0.0/8',
        '100.64.0.0/10',
        '127.0.0.0/8',
        '169.254.0.0/16',
        '172.16.0.0/12',
        '192.0.0.0/24',
        '192.0.2.0/24',
        '192.88.99.0/24',
        '192.168.0.0/16',
        '198.18.0.0/15',
        '198.51.100.0/24',
        '203.0.113.0/24',
        '224.0.0.0/4',
        '240.0.0.0/4',
    ];

    /**
     * @var list<string>
     */
    private const PROHIBITED_IPV6_RANGES = [
        '::/128',
        '::1/128',
        '100::/64',
        '2001::/23',
        '2001:db8::/32',
        '2002::/16',
        '3fff::/20',
        '5f00::/16',
        '64:ff9b:1::/48',
        'fc00::/7',
        'fe80::/10',
        'ff00::/8',
    ];

    /**
     * @var list<string>
     */
    private const EMBEDDED_IPV4_PREFIXES = [
        '::/96',
        '::ffff:0:0/96',
        '64:ff9b::/96',
    ];

    /**
     * @var HandlerStack<RequestHandler>
     */
    private readonly HandlerStack $handlerStack;

    private readonly HostResolverInterface $hostResolver;

    private readonly FetchPolicy $fetchPolicy;

    private readonly GuzzleClient $httpClient;

    /**
     * @param HandlerStack<RequestHandler>|null $handlerStack
     * @param HostResolverInterface|null $hostResolver
     * @param FetchPolicy|null $fetchPolicy
     */
    public function __construct(
        ?HandlerStack $handlerStack = null,
        ?HostResolverInterface $hostResolver = null,
        ?FetchPolicy $fetchPolicy = null,
    ) {
        $this->handlerStack = $handlerStack ?? HandlerStack::create();
        $this->hostResolver = $hostResolver ?? new SystemHostResolver();
        $this->fetchPolicy = $fetchPolicy ?? new FetchPolicy();
        $this->httpClient = new GuzzleClient(['handler' => $this->handlerStack]);
    }

    /**
     * Fetches a URL and returns the raw PSR-7 response.
     *
     * Redirects are followed here, one validated hop at a time, so every target
     * passes the same scheme, credential and destination checks as the original
     * URL. The hop count is capped by {@see FetchPolicy::$maxRedirects}.
     *
     * @param string $url
     * @param RequestOptions $options Request options, overriding the defaults.
     *        `allow_redirects: false` disables following redirects; the cap comes
     *        from the effective `FetchPolicy`. A `fetch_policy` replaces the
     *        client's policy for this request only.
     * @return ResponseInterface
     * @throws HttpException
     * @throws InputException When the URL is not an absolute http/https URL without credentials.
     */
    public function get(string $url, array $options = []): ResponseInterface
    {
        $followRedirects = ($options['allow_redirects'] ?? true) !== false;
        unset($options['allow_redirects']);
        $fetchPolicy = $options['fetch_policy'] ?? $this->fetchPolicy;
        unset($options['fetch_policy']);
        if (!$fetchPolicy instanceof FetchPolicy) {
            throw new InvalidArgumentException('The fetch policy option must be a FetchPolicy instance.');
        }
        $headers = $options['headers'] ?? [];
        $history = [];
        $statusHistory = [];
        $currentUrl = $url;

        for ($redirects = 0;; $redirects++) {
            $parsedUrl = self::assertAllowedUrl($currentUrl);
            $requestOptions = $this->withFetchLimits($options, $fetchPolicy);
            $requestOptions['headers'] = $headers + self::DEFAULT_OPTIONS['headers'];
            $requestOptions = $this->withDestinationOptions($parsedUrl, $requestOptions, $fetchPolicy);
            $requestOptions['allow_redirects'] = false;
            // Non-2xx responses are classified by assertTerminalResponse, not
            // by Guzzle's http_errors middleware.
            $requestOptions['http_errors'] = false;
            try {
                $response = $this->httpClient->request(
                    'GET',
                    $currentUrl,
                    $requestOptions + self::DEFAULT_OPTIONS
                );
            } catch (GuzzleException $e) {
                throw self::translateGuzzleException($e);
            }
            $response = $this->limitResponseBody($response, $fetchPolicy);

            $location = $response->getHeaderLine('Location');
            if (!$followRedirects || !self::isRedirectStatusCode($response->getStatusCode()) || $location === '') {
                self::assertTerminalResponse($response, $fetchPolicy);
                return self::withRedirectHistory($response, $history, $statusHistory);
            }
            if ($redirects >= $fetchPolicy->maxRedirects) {
                throw new HttpException(
                    sprintf('Too many redirects (maximum %d).', $fetchPolicy->maxRedirects),
                    ErrorCode::HTTP_REDIRECT_POLICY
                );
            }

            $currentUri = new Uri($currentUrl);
            $nextUri = UriResolver::resolve($currentUri, new Uri($location));
            $nextUrl = (string) $nextUri;
            $history[] = $nextUrl;
            $statusHistory[] = (string) $response->getStatusCode();
            if (UriComparator::isCrossOrigin($currentUri, $nextUri)) {
                $headers = self::withoutSensitiveHeaders($headers);
            }
            $currentUrl = $nextUrl;
        }
    }

    /**
     * @inheritdoc
     */
    public function fetch(string $url, array $options = []): FetchResponse
    {
        $startTime = microtime(true);
        $response = $this->get($url, $options);
        $loadTime = microtime(true) - $startTime;

        $redirectChain = array_values(array_map(strval(...), $this->getRedirectHistory($response)));
        $finalUrl = $redirectChain === [] ? $url : (string) end($redirectChain);

        $headers = [];
        foreach ($response->getHeaders() as $name => $values) {
            $headers[(string) $name] = array_map(strval(...), $values);
        }

        $body = $response->getBody();
        try {
            $content = $body->getContents();
        } finally {
            // Release the connection even when the size limit aborts the read.
            $body->close();
        }

        return new FetchResponse(
            finalUrl: $finalUrl,
            statusCode: $response->getStatusCode(),
            headers: $headers,
            body: $content,
            redirectChain: $redirectChain,
            loadTime: round($loadTime, 4),
        );
    }

    /**
     * Applies the fetch policy to a request: capped timeouts and a sink that
     * aborts the transfer once the response body limit is exceeded.
     *
     * @param RequestOptions $options
     * @return RequestOptions
     */
    private function withFetchLimits(array $options, FetchPolicy $fetchPolicy): array
    {
        $options['connect_timeout'] = $fetchPolicy->connectTimeout;
        $options['timeout'] = self::capTimeout($options['timeout'] ?? null, $fetchPolicy->totalTimeout);
        $options['sink'] = $this->createLimitedSink($fetchPolicy->maxBodyBytes);

        return $options;
    }

    /**
     * A caller may tighten a timeout but never exceed the policy.
     *
     * Guzzle treats 0 as "no timeout", so it is not a usable override.
     */
    private static function capTimeout(mixed $requested, float $limit): float
    {
        if ((!is_int($requested) && !is_float($requested)) || $requested <= 0) {
            return $limit;
        }

        return min((float) $requested, $limit);
    }

    /**
     * Wraps the response sink so cURL aborts the transfer once the limit is
     * exceeded; the bytes counted are post-decompression.
     */
    private function createLimitedSink(int $maxBytes): StreamInterface
    {
        return new class(Utils::streamFor(Utils::tryFopen('php://temp', 'w+')), $maxBytes) implements StreamInterface {
            use StreamDecoratorTrait;

            private StreamInterface $stream;

            private int $writtenBytes = 0;

            public function __construct(StreamInterface $stream, private readonly int $maxBytes)
            {
                $this->stream = $stream;
            }

            public function write(string $string): int
            {
                $length = strlen($string);
                if ($this->writtenBytes + $length > $this->maxBytes) {
                    throw new HttpException(
                        sprintf('Response body exceeds the %d-byte limit.', $this->maxBytes),
                        ErrorCode::HTTP_RESPONSE_TOO_LARGE
                    );
                }
                $written = $this->stream->write($string);
                $this->writtenBytes += $written;

                return $written;
            }
        };
    }

    /**
     * Caps the bytes a consumer can read from the response body, including when
     * the handler buffered the whole response instead of writing through the
     * limited sink.
     */
    private function limitResponseBody(ResponseInterface $response, FetchPolicy $fetchPolicy): ResponseInterface
    {
        $maxBytes = $fetchPolicy->maxBodyBytes;
        $declaredLength = $response->getHeaderLine('Content-Length');
        $body = $response->getBody();
        $bodySize = $body->getSize();
        if (
            ($declaredLength !== '' && ctype_digit($declaredLength) && (int) $declaredLength > $maxBytes)
            || ($bodySize !== null && $bodySize > $maxBytes)
        ) {
            throw new HttpException(
                sprintf('Response body exceeds the %d-byte limit.', $maxBytes),
                ErrorCode::HTTP_RESPONSE_TOO_LARGE
            );
        }

        return $response->withBody(new class($body, $maxBytes) implements StreamInterface {
            use StreamDecoratorTrait;

            private StreamInterface $stream;

            private int $readBytes = 0;

            public function __construct(StreamInterface $stream, private readonly int $maxBytes)
            {
                $this->stream = $stream;
            }

            public function read(int $length): string
            {
                if ($length < 0) {
                    throw new RuntimeException('Length parameter cannot be negative');
                }
                $remaining = $this->maxBytes - $this->readBytes;
                if ($remaining <= 0) {
                    if ($this->stream->eof()) {
                        return '';
                    }
                    throw $this->tooLarge();
                }
                $chunk = $this->stream->read(min($length, $remaining + 1));
                $this->readBytes += strlen($chunk);
                if ($this->readBytes > $this->maxBytes) {
                    throw $this->tooLarge();
                }

                return $chunk;
            }

            private function tooLarge(): HttpException
            {
                return new HttpException(
                    sprintf('Response body exceeds the %d-byte limit.', $this->maxBytes),
                    ErrorCode::HTTP_RESPONSE_TOO_LARGE
                );
            }
        });
    }

    /**
     * Rejects terminal responses that are neither successful nor a redirect
     * handed back to the caller, then enforces the content-type allowlist.
     *
     * Redirects reach this point on purpose when following is disabled or the
     * response carries no Location header; their body is not analyzed, so the
     * content-type policy does not apply to them.
     */
    private static function assertTerminalResponse(ResponseInterface $response, FetchPolicy $fetchPolicy): void
    {
        $statusCode = $response->getStatusCode();
        if (self::isRedirectStatusCode($statusCode)) {
            return;
        }
        if ($statusCode < 200 || $statusCode >= 300) {
            throw new HttpException(
                sprintf('Unexpected HTTP status code: %d.', $statusCode),
                ErrorCode::HTTP_RESPONSE_STATUS
            );
        }
        $contentType = strtolower(trim(explode(';', $response->getHeaderLine('Content-Type'), 2)[0]));
        if (!in_array($contentType, $fetchPolicy->allowedContentTypes, true)) {
            throw new HttpException(
                sprintf('Unsupported content type: "%s".', $contentType === '' ? 'missing' : $contentType),
                ErrorCode::HTTP_UNSUPPORTED_CONTENT_TYPE
            );
        }
    }

    private static function translateGuzzleException(GuzzleException $e): HttpException
    {
        for ($previous = $e->getPrevious(); $previous !== null; $previous = $previous->getPrevious()) {
            if ($previous instanceof HttpException && $previous->errorCode() === ErrorCode::HTTP_RESPONSE_TOO_LARGE) {
                return $previous;
            }
        }
        if (self::isTimeout($e)) {
            return new HttpException('Error getting url: ' . $e->getMessage(), ErrorCode::HTTP_TIMEOUT, $e);
        }

        return new HttpException('Error getting url: ' . $e->getMessage(), ErrorCode::HTTP_NETWORK_FAILURE, $e);
    }

    private static function isTimeout(GuzzleException $e): bool
    {
        return $e instanceof ConnectTimeoutException
            || $e instanceof NetworkTimeoutException
            || $e instanceof ResponseTimeoutException;
    }

    private static function isRedirectStatusCode(int $statusCode): bool
    {
        return in_array($statusCode, [301, 302, 303, 307, 308], true);
    }

    /**
     * Stores the redirect history in the response headers.
     *
     * @param list<string> $history
     * @param list<string> $statusHistory
     */
    private static function withRedirectHistory(
        ResponseInterface $response,
        array $history,
        array $statusHistory
    ): ResponseInterface {
        if ($history === []) {
            return $response;
        }

        return $response
            ->withHeader(RedirectMiddleware::HISTORY_HEADER, $history)
            ->withHeader(RedirectMiddleware::STATUS_HISTORY_HEADER, $statusHistory);
    }

    /**
     * Drops credentials and cookies that must not follow a cross-origin redirect.
     *
     * @param array<string, string> $headers
     * @return array<string, string>
     */
    private static function withoutSensitiveHeaders(array $headers): array
    {
        foreach (array_keys($headers) as $name) {
            if (in_array(strtolower($name), ['authorization', 'cookie'], true)) {
                unset($headers[$name]);
            }
        }

        return $headers;
    }

    /**
     * Rejects URLs that are not absolute http/https URLs or that carry credentials.
     *
     * @param string $url
     * @return array{scheme: string, host: string, port?: int}
     * @throws InputException
     */
    private static function assertAllowedUrl(string $url): array
    {
        $parsedUrl = parse_url($url);
        if ($parsedUrl === false || !isset($parsedUrl['scheme'])) {
            throw new InputException(sprintf('Invalid URL: "%s".', $url), ErrorCode::INPUT_INVALID_URL);
        }
        $scheme = $parsedUrl['scheme'];
        if (!in_array(strtolower($scheme), ['http', 'https'], true)) {
            throw new InputException(
                sprintf('URL scheme not allowed: "%s".', $url),
                ErrorCode::INPUT_SCHEME_NOT_ALLOWED
            );
        }
        if (isset($parsedUrl['user']) || isset($parsedUrl['pass'])) {
            throw new InputException(
                'URL credentials are not allowed.',
                ErrorCode::INPUT_CREDENTIALS_NOT_ALLOWED
            );
        }
        if (!isset($parsedUrl['host']) || $parsedUrl['host'] === '') {
            throw new InputException(sprintf('Invalid URL: "%s".', $url), ErrorCode::INPUT_INVALID_URL);
        }

        $allowedUrl = ['scheme' => $scheme, 'host' => $parsedUrl['host']];
        if (isset($parsedUrl['port'])) {
            $allowedUrl['port'] = $parsedUrl['port'];
        }
        return $allowedUrl;
    }

    /**
     * Validates the destination addresses and pins them for the connection.
     *
     * @param array{scheme: string, host: string, port?: int} $parsedUrl
     * @param RequestOptions $options
     * @return RequestOptions
     * @throws HttpException
     */
    private function withDestinationOptions(array $parsedUrl, array $options, FetchPolicy $fetchPolicy): array
    {
        $host = strtolower(trim($parsedUrl['host'], '[]'));
        $addresses = $this->hostResolver->resolve($host);
        if ($addresses === []) {
            throw new HttpException(
                sprintf('Could not resolve host: "%s".', $host),
                ErrorCode::HTTP_NETWORK_FAILURE
            );
        }

        $privateHostAllowed = $fetchPolicy->allowsPrivateHost($host);
        foreach ($addresses as $address) {
            if (filter_var($address, FILTER_VALIDATE_IP) === false) {
                throw new HttpException(
                    sprintf('Invalid destination address: "%s".', $address),
                    ErrorCode::HTTP_DESTINATION_DENIED
                );
            }
            if (!$privateHostAllowed && !self::isPublicAddress($address)) {
                throw new HttpException(
                    sprintf('Destination address is not allowed: "%s".', $address),
                    ErrorCode::HTTP_DESTINATION_DENIED
                );
            }
        }

        $this->assertHandlerCanPin();

        // Guzzle 8 manages CURLOPT_PROXY itself and rejects it in the "curl"
        // option; an empty "proxy" request option overrides libcurl's ambient
        // http(s)_proxy environment settings, which would otherwise resolve
        // the destination themselves.
        $options['proxy'] = '';
        $curlOptions = [];
        if (filter_var($host, FILTER_VALIDATE_IP) === false) {
            $port = $parsedUrl['port'] ?? (strtolower($parsedUrl['scheme']) === 'https' ? 443 : 80);
            $curlOptions[CURLOPT_RESOLVE] = [self::resolveEntry($host, $port, $addresses)];
        }

        $configuredCurlOptions = $options['curl'] ?? null;
        $options['curl'] = $curlOptions + (is_array($configuredCurlOptions) ? $configuredCurlOptions : []);

        return $options;
    }

    /**
     * Fails closed unless the underlying handler is Guzzle's cURL handler,
     * because only that handler can pin a validated address.
     *
     * @throws HttpException
     */
    private function assertHandlerCanPin(): void
    {
        // HandlerStack exposes no getter for its base handler.
        $handlerProperty = new ReflectionProperty(HandlerStack::class, 'handler');
        $handler = $handlerProperty->getValue($this->handlerStack);
        while ($handler instanceof HandlerStack) {
            $handler = $handlerProperty->getValue($handler);
        }
        if (!$handler instanceof CurlHandler && !$handler instanceof CurlMultiHandler) {
            throw new HttpException(
                'The HTTP handler cannot pin destination addresses.',
                ErrorCode::HTTP_DESTINATION_DENIED
            );
        }
    }

    /**
     * @param list<string> $addresses
     */
    private static function resolveEntry(string $host, int $port, array $addresses): string
    {
        $pinnedAddresses = array_map(
            static fn (string $address): string => str_contains($address, ':') ? '[' . $address . ']' : $address,
            $addresses
        );

        return sprintf('%s:%d:%s', $host, $port, implode(',', $pinnedAddresses));
    }

    private static function isPublicAddress(string $address): bool
    {
        $packed = inet_pton($address);
        if ($packed === false) {
            return false;
        }
        if (strlen($packed) === 4) {
            return !self::matchesAnyRange($packed, self::PROHIBITED_IPV4_RANGES);
        }
        if (strlen($packed) !== 16) {
            return false;
        }
        foreach (self::EMBEDDED_IPV4_PREFIXES as $prefix) {
            if (self::matchesAnyRange($packed, [$prefix])) {
                $embedded = inet_ntop(substr($packed, 12, 4));
                if ($embedded === false || !self::isPublicAddress($embedded)) {
                    return false;
                }
            }
        }

        return !self::matchesAnyRange($packed, self::PROHIBITED_IPV6_RANGES);
    }

    /**
     * @param list<string> $ranges
     */
    private static function matchesAnyRange(string $packedAddress, array $ranges): bool
    {
        foreach ($ranges as $range) {
            if (self::cidrContains($range, $packedAddress)) {
                return true;
            }
        }
        return false;
    }

    private static function cidrContains(string $range, string $packedAddress): bool
    {
        $separator = strpos($range, '/');
        if ($separator === false) {
            return false;
        }
        $packedNetwork = inet_pton(substr($range, 0, $separator));
        $bits = (int) substr($range, $separator + 1);
        if ($packedNetwork === false || strlen($packedNetwork) !== strlen($packedAddress)) {
            return false;
        }
        $bytes = intdiv($bits, 8);
        if ($bytes > 0 && substr($packedAddress, 0, $bytes) !== substr($packedNetwork, 0, $bytes)) {
            return false;
        }
        $remainingBits = $bits % 8;
        if ($remainingBits === 0) {
            return true;
        }
        $mask = (0xff << (8 - $remainingBits)) & 0xff;

        return (ord($packedAddress[$bytes]) & $mask) === (ord($packedNetwork[$bytes]) & $mask);
    }

    /**
     * Returns the redirect history stored in a response.
     *
     * @param ResponseInterface $response
     * @return string[]
     */
    public function getRedirectHistory(ResponseInterface $response): array
    {
        return $response->getHeader(RedirectMiddleware::HISTORY_HEADER);
    }
}
