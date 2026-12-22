<?php

declare(strict_types=1);

namespace SeoAnalyzer;

use InvalidArgumentException;
use SeoAnalyzer\HttpClient\ClientFetcher;
use SeoAnalyzer\HttpClient\ClientInterface;
use SeoAnalyzer\HttpClient\Exception\ErrorCode;
use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\HttpClient\Exception\InputException;
use SeoAnalyzer\Parser\Parser;
use SeoAnalyzer\Parser\ParserInterface;

/**
 * Value object representing the unified analysis input context.
 *
 * Encapsulates all information needed for analysis regardless of input mode
 * (URL, HTML string, or HTML file). This is the single input to the analysis pipeline.
 */
final class AnalysisContext
{
    /**
     * @param string|null $requestedUrl The URL originally requested (URL mode only)
     * @param string|null $finalUrl The final URL after redirects (URL mode only)
     * @param string $source Input source type: 'url' or 'html'
     * @param array<string, mixed>|null $response HTTP response metadata: ['statusCode' => int, 'headers' => array<string, string[]>, 'redirectChain' => string[], 'loadTime' => float]
     * @param string $content HTML content to analyze
     * @param string $locale Locale for translations
     */
    public function __construct(
        public readonly ?string $requestedUrl,
        public readonly ?string $finalUrl,
        public readonly string $source,
        /**
         * @var array{statusCode: int, headers: array<string, string[]>, redirectChain: string[], loadTime: float}|null
         */
        public readonly ?array $response,
        public readonly string $content,
        public readonly string $locale = 'en_GB',
    ) {
        if (!in_array($source, ['url', 'html'], true)) {
            throw new InvalidArgumentException('Source must be "url" or "html"');
        }
        if ($source === 'url' && $requestedUrl === null) {
            throw new InvalidArgumentException('Requested URL is required for URL source');
        }
    }

    /**
     * Creates an AnalysisContext from a URL by fetching the page.
     *
     * @param string $url
     * @param string|null $locale
     * @param ClientInterface|null $client
     * @param ParserInterface|null $parser
     * @return self
     * @throws HttpException
     * @throws InputException
     */
    public static function fromUrl(
        string $url,
        ?string $locale = null,
        ?ClientInterface $client = null,
        ?ParserInterface $parser = null
    ): self {
        $client = $client ?? new \SeoAnalyzer\HttpClient\Client();
        $parser = $parser ?? new Parser();

        // Normalize and validate URL
        $url = self::normalizeUrl($url);
        self::parseAllowedUrl($url);

        $fetched = (new ClientFetcher($client))->fetch($url);

        return new self(
            requestedUrl: $url,
            finalUrl: $fetched->finalUrl,
            source: 'url',
            response: [
                'statusCode' => $fetched->statusCode,
                'headers' => $fetched->headers,
                'redirectChain' => $fetched->redirectChain,
                'loadTime' => $fetched->loadTime,
            ],
            content: $fetched->body,
            locale: $locale ?? 'en_GB',
        );
    }

    /**
     * Creates an AnalysisContext from an HTML string.
     *
     * @param string $htmlString
     * @param string|null $locale
     * @param string|null $documentUrl Optional document URL for relative link resolution
     * @return self
     */
    public static function fromHtml(
        string $htmlString,
        ?string $locale = null,
        ?string $documentUrl = null
    ): self {
        return new self(
            requestedUrl: $documentUrl,
            finalUrl: $documentUrl,
            source: 'html',
            response: null,
            content: $htmlString,
            locale: $locale ?? 'en_GB',
        );
    }

    /**
     * Creates an AnalysisContext from an HTML file.
     *
     * @param string $filename
     * @param string|null $locale
     * @param string|null $documentUrl Optional document URL for relative link resolution
     * @return self
     * @throws InvalidArgumentException
     */
    public static function fromFile(
        string $filename,
        ?string $locale = null,
        ?string $documentUrl = null
    ): self {
        if (!is_readable($filename)) {
            throw new InvalidArgumentException(sprintf('Cannot read file "%s".', $filename));
        }
        $content = file_get_contents($filename);
        if ($content === false) {
            throw new InvalidArgumentException(sprintf('Cannot read file "%s".', $filename));
        }

        return new self(
            requestedUrl: $documentUrl,
            finalUrl: $documentUrl,
            source: 'html',
            response: null,
            content: $content,
            locale: $locale ?? 'en_GB',
        );
    }

    /**
     * Returns whether this context has HTTP transport metadata.
     */
    public function hasTransportMetadata(): bool
    {
        return $this->source === 'url' && $this->response !== null;
    }

    /**
     * Returns the HTTP status code if available.
     *
     * @return int|null
     */
    public function getStatusCode(): ?int
    {
        return $this->response['statusCode'] ?? null;
    }

    /**
     * Returns the HTTP headers if available.
     *
     * @return array<string, string[]>
     */
    public function getHeaders(): array
    {
        return $this->response['headers'] ?? [];
    }

    /**
     * Returns the redirect chain if available.
     *
     * @return string[]
     */
    public function getRedirectChain(): array
    {
        return $this->response['redirectChain'] ?? [];
    }

    /**
     * Returns the page load time if available.
     *
     * @return float|null
     */
    public function getLoadTime(): ?float
    {
        return $this->response['loadTime'] ?? null;
    }

    /**
     * Checks if the page was loaded over HTTPS.
     */
    public function isSecure(): bool
    {
        if ($this->finalUrl === null) {
            return false;
        }
        $parsed = parse_url($this->finalUrl);
        return isset($parsed['scheme']) && strcasecmp($parsed['scheme'], 'https') === 0;
    }

    /**
     * Normalizes a URL by adding http:// scheme if missing.
     */
    private static function normalizeUrl(string $url): string
    {
        $parsedUrl = parse_url($url);
        if ($parsedUrl !== false && isset($parsedUrl['scheme'])) {
            return $url;
        }
        if (preg_match('/^[a-z][a-z0-9+.-]*:\/\//i', $url) === 1) {
            return $url;
        }
        return 'http://' . $url;
    }

    /**
     * Parses a URL, allowing only http/https schemes and rejecting credentials.
     *
     * @return array{scheme: string, host: string, port?: int, path?: string, query?: string, fragment?: string}
     * @throws InputException
     */
    private static function parseAllowedUrl(string $url): array
    {
        $parsedUrl = parse_url($url);
        if ($parsedUrl === false || !isset($parsedUrl['scheme'])) {
            throw new InputException(sprintf('Invalid URL: "%s".', $url), ErrorCode::INPUT_INVALID_URL);
        }
        if (!in_array(strtolower($parsedUrl['scheme']), ['http', 'https'], true)) {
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
        return $parsedUrl;
    }
}
