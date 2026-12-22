<?php

declare(strict_types=1);

namespace SeoAnalyzer;

use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use SeoAnalyzer\HttpClient\Client;
use SeoAnalyzer\HttpClient\ClientInterface;
use SeoAnalyzer\HttpClient\Exception\ErrorCode;
use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\HttpClient\Exception\InputException;
use SeoAnalyzer\HttpClient\RedirectHistoryAwareInterface;
use SeoAnalyzer\Metric\AbstractMetric;
use SeoAnalyzer\Metric\KeywordBasedMetricInterface;
use SeoAnalyzer\Metric\RuleRegistry;
use SeoAnalyzer\Parser\Parser;
use SeoAnalyzer\Parser\ParserInterface;

class Page
{
    public const LOCALE = 'locale';
    public const STOP_WORDS = 'stop_words';
    public const KEYWORD = 'keyword';
    public const IMPACT = 'impact';
    public const TEXT = 'text';
    public const HEADERS = 'headers';

    /**
     * Factors that only exist when the page was fetched over HTTP.
     */
    private const TRANSPORT_FACTORS = [Factor::SSL, Factor::REDIRECT, Factor::URL_LENGTH, Factor::LOAD_TIME];

    /**
     * @var string|null URL of web page
     */
    public ?string $url = null;

    /**
     * @var array<string, mixed> Configuration
     */
    public array $config = [];

    /**
     * @var string Page locale
     */
    public string $locale = 'en_GB';

    /**
     * @var string|null Keyword to use in analysis
     */
    public ?string $keyword = null;

    /**
     * @var list<string> Stop words used in keyword density analysis
     */
    public array $stopWords = [];

    /**
     * @var string|null Web page content (html)
     */
    public ?string $content = null;

    /**
     * @var array<string, mixed> Web page factors values
     */
    public array $factors = [];

    public ClientInterface $client;

    public ParserInterface $parser;

    public RuleRegistry $ruleRegistry;

    private bool $parsed = false;

    /**
     * Page constructor.
     *
     * @param string|null $url
     * @param string|array<string, mixed>|null $config Due to backwards compatibility: locale if string, config if array
     * @param ClientInterface|null $client
     * @param ParserInterface|null $parser
     * @param RuleRegistry|null $ruleRegistry
     */
    public function __construct(
        ?string $url = null,
        string|array|null $config = [],
        ?ClientInterface $client = null,
        ?ParserInterface $parser = null,
        ?RuleRegistry $ruleRegistry = null,
    ) {
        $this->client = $client ?? new Client();
        $this->parser = $parser ?? new Parser();
        $this->ruleRegistry = $ruleRegistry ?? new RuleRegistry();
        if (is_string($config)) { // Due to backwards compatibility
            $config = [self::LOCALE => $config];
        }
        $this->setConfig($config ?? []);
        if ($url !== null && $url !== '') {
            $this->url = $this->setUpUrl($url);
            $this->getContent();
        }
    }

    /**
     * Verifies URL and sets up some basic factors.
     *
     * @param string $url
     * @return string URL
     */
    protected function setUpUrl(string $url): string
    {
        $url = $this->normalizeUrl($url);
        $parsedUrl = $this->parseAllowedUrl($url);
        $this->setFactor(Factor::URL_PARSED, $parsedUrl);

        if (strcasecmp($parsedUrl['scheme'], 'https') === 0) {
            $this->setFactor(Factor::SSL, true);
        }
        $this->setFactor(
            Factor::URL_LENGTH,
            mb_strlen($parsedUrl['host'] . ($parsedUrl['path'] ?? ''))
        );
        return $url;
    }

    /**
     * Adds the default http scheme to a URL given without one.
     *
     * @param string $url
     * @return string URL with a scheme
     */
    private function normalizeUrl(string $url): string
    {
        $parsedUrl = parse_url($url);
        if ($parsedUrl !== false && isset($parsedUrl['scheme'])) {
            return $url;
        }
        // Keep a malformed absolute URL untouched so validation reports it
        // instead of turning "http://" into "http://http://".
        if (preg_match('/^[a-z][a-z0-9+.-]*:\/\//i', $url) === 1) {
            return $url;
        }
        return 'http://' . $url;
    }

    /**
     * Parses a URL, allowing only http/https schemes and rejecting credentials.
     *
     * @param string $url
     * @return array{scheme: string, host: string, port?: int, path?: string, query?: string, fragment?: string}
     * @throws InputException
     */
    private function parseAllowedUrl(string $url): array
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

    /**
     * Sets configuration.
     *
     * @param array<string, mixed> $config
     */
    public function setConfig(array $config): void
    {
        $defaultConfig = require dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config/default.php';
        $this->config = is_array($defaultConfig) ? $this->stringKeyed($defaultConfig) : [];
        foreach ($config as $configItemKey => $configItemValue) {
            if (is_string($configItemKey) && array_key_exists($configItemKey, $this->config)) {
                $this->config[$configItemKey] = $configItemValue;
            }
        }
        $locale = $this->config[self::LOCALE] ?? null;
        if (is_string($locale)) {
            $this->locale = $locale;
        }
    }

    /**
     * Downloads page content from URL specified and sets up some base factors.
     */
    public function getContent(): void
    {
        $pageLoadFactors = $this->getPageLoadFactors();
        $this->setFactor(Factor::LOAD_TIME, $pageLoadFactors['time']);
        $this->content = $pageLoadFactors['content'];
        $this->setFactor(Factor::REDIRECT, $pageLoadFactors['redirect']);
        if ($this->getFactor(Factor::SSL) !== true && $this->getSSLResponseCode() === 200) {
            $this->setFactor(Factor::SSL, true);
        }
    }

    /**
     * Sets page load related factors.
     *
     * @param int $ttl Cache ttl in seconds.
     * @return array{content: string, time: float, redirect: string|null}
     */
    protected function getPageLoadFactors(int $ttl = 300): array
    {
        if ($this->url === null || $this->url === '') {
            throw new InvalidArgumentException('No URL to load.');
        }
        $url = $this->url;
        $cache = new Cache();
        $factors = $cache->remember('page_content_' . sha1($url), function () use ($url): array {
            $startTime = microtime(true);
            $response = $this->client->get($url);
            $loadTime = microtime(true) - $startTime;
            $redirects = $this->getRedirectHistory($response);
            $redirect = $redirects !== [] ? end($redirects) : null;
            $body = $response->getBody();
            try {
                $content = $body->getContents();
            } finally {
                // Release the connection even when the size limit aborts the read.
                $body->close();
            }
            return [
                'content' => $content,
                'time' => round($loadTime, 4),
                'redirect' => is_string($redirect) ? $redirect : null
            ];
        }, $ttl);
        if (!is_array($factors)) {
            return ['content' => '', 'time' => 0.0, 'redirect' => null];
        }
        $content = $factors['content'] ?? '';
        $time = $factors['time'] ?? 0.0;
        $redirect = $factors['redirect'] ?? null;
        return [
            'content' => is_string($content) ? $content : '',
            'time' => is_numeric($time) ? (float) $time : 0.0,
            'redirect' => is_string($redirect) ? $redirect : null
        ];
    }

    /**
     * Returns the redirect history of a response.
     *
     * Falls back to the redirect header for clients not implementing RedirectHistoryAwareInterface.
     *
     * @param ResponseInterface $response
     * @return string[]
     */
    private function getRedirectHistory(ResponseInterface $response): array
    {
        if ($this->client instanceof RedirectHistoryAwareInterface) {
            return $this->client->getRedirectHistory($response);
        }
        return $response->getHeader('X-Guzzle-Redirect-History');
    }

    /**
     * Returns https response code.
     *
     * @param int $ttl Cache ttl in seconds.
     * @return int|false Http code or false on failure.
     */
    protected function getSSLResponseCode(int $ttl = 300): int|false
    {
        if ($this->url === null || $this->url === '') {
            return false;
        }
        $httpsUrl = preg_replace('/^http:/i', 'https:', $this->url) ?? $this->url;
        $cache = new Cache();
        $responseCode = $cache->remember('https_response_code_' . sha1($httpsUrl), function () use ($httpsUrl): int|false {
            try {
                return $this->client->get($httpsUrl)->getStatusCode();
            } catch (HttpException) {
                return false;
            }
        }, $ttl);
        return is_int($responseCode) ? $responseCode : false;
    }

    /**
     * Parses page's html content setting up related factors.
     */
    public function parse(): void
    {
        if ($this->content === null) {
            $this->getContent();
        }
        $content = $this->content ?? '';
        if ($content !== '') {
            // DOMDocument rejects an empty source; an empty document has no
            // factors to extract anyway.
            $this->parser->setContent($content);
        }
        $this->setFactors([
            Factor::META_META => $this->parser->getMeta(),
            Factor::HEADERS => $this->parser->getHeaders(),
            Factor::META_TITLE => $this->parser->getTitle(),
            Factor::TEXT => $this->parser->getText(),
            Factor::ALTS => $this->parser->getAlts()
        ]);
        $this->parsed = true;
    }

    /**
     * Returns page metrics.
     *
     * @return array<string, \SeoAnalyzer\Metric\AbstractMetric>
     */
    public function getMetrics(): array
    {
        $this->initializeFactors();
        $factors = $this->config['factors'] ?? [];
        return $this->setUpMetrics(is_array($factors) ? $factors : []);
    }

    /**
     * Sets up and returns page metrics based on configuration specified.
     *
     * @param array<int|string, mixed> $config
     * @return array<string, \SeoAnalyzer\Metric\AbstractMetric>
     */
    public function setMetrics(array $config): array
    {
        $this->initializeFactors();
        return $this->setUpMetrics($config);
    }

    private function initializeFactors(): void
    {
        if (!$this->parsed) {
            $this->parse();
        }
        $this->setUpContentFactors();
        if ($this->keyword !== null && $this->keyword !== '') {
            $this->setUpContentKeywordFactors($this->keyword);
        }
    }

    /**
     * Sets up page content related factors for page metrics.
     */
    public function setUpContentFactors(): void
    {
        $content = $this->content ?? '';
        $textFactor = $this->getFactor(Factor::TEXT);
        $text = is_string($textFactor) ? $textFactor : '';
        $this->setFactors([
            Factor::CONTENT_HTML => $content,
            Factor::CONTENT_SIZE => mb_strlen($content),
            Factor::CONTENT_RATIO => [
                'content_size' => mb_strlen(preg_replace('!\s+!', ' ', $text) ?? ''),
                'code_size' => mb_strlen($content)
            ],
            Factor::DENSITY_PAGE => [
                self::TEXT => $text,
                self::LOCALE => $this->locale,
                self::STOP_WORDS => $this->stopWords
            ],
            Factor::DENSITY_HEADERS => [
                self::HEADERS => $this->getFactor(Factor::HEADERS),
                self::LOCALE => $this->locale,
                self::STOP_WORDS => $this->stopWords
            ]
        ]);
    }

    /**
     * Sets up page content factors keyword related.
     *
     * @param string $keyword
     */
    public function setUpContentKeywordFactors(string $keyword): void
    {
        $this->setFactors([
            Factor::KEYWORD_URL => [
                self::TEXT => $this->getFactor(Factor::URL_PARSED_HOST),
                self::KEYWORD => $keyword,
                self::IMPACT => 5,
                'type' => 'URL'
            ],
            Factor::KEYWORD_PATH => [
                self::TEXT => $this->getFactor(Factor::URL_PARSED_PATH),
                self::KEYWORD => $keyword,
                self::IMPACT => 3,
                'type' => 'UrlPath'
            ],
            Factor::KEYWORD_TITLE => [
                self::TEXT => $this->getFactor(Factor::META_TITLE),
                self::KEYWORD => $keyword,
                self::IMPACT => 5,
                'type' => 'Title'
            ],
            Factor::KEYWORD_DESCRIPTION => [
                self::TEXT => $this->getFactor(Factor::META_DESCRIPTION),
                self::KEYWORD => $keyword,
                self::IMPACT => 3,
                'type' => 'Description'
            ],
            Factor::KEYWORD_HEADERS => [
                self::HEADERS => $this->getFactor(Factor::HEADERS),
                self::KEYWORD => $keyword
            ],
            Factor::KEYWORD_DENSITY => [
                self::TEXT => $this->getFactor(Factor::TEXT),
                self::LOCALE => $this->locale,
                self::STOP_WORDS => $this->stopWords,
                self::KEYWORD => $keyword
            ]
        ]);
    }

    /**
     * Sets up page metrics.
     *
     * @param array<int|string, mixed> $config Metrics config
     * @return array<string, \SeoAnalyzer\Metric\AbstractMetric>
     */
    public function setUpMetrics(array $config = []): array
    {
        $metrics = [];
        foreach ($config as $factorConfig) {
            $factor = $factorConfig;
            $metric = $factorConfig;
            if (is_array($factorConfig)) {
                $factor = key($factorConfig);
                $metric = current($factorConfig);
            }
            if (!is_string($factor) || !is_string($metric)) {
                continue;
            }
            $value = $this->getFactor($factor);
            if ($this->url === null && in_array($factor, self::TRANSPORT_FACTORS, true)) {
                $value = AbstractMetric::NOT_APPLICABLE;
            }
            $metricObject = $this->ruleRegistry->create('page.' . $metric, $value);
            if (!$metricObject instanceof KeywordBasedMetricInterface || ($this->keyword !== null && $this->keyword !== '')) {
                $key = 'page_' . str_replace('.', '_', $metric);
                if (isset($metrics[$key])) {
                    $key .= '_' . str_replace('.', '_', $factor);
                }
                $metrics[$key] = $metricObject;
            }
        }
        return $metrics;
    }

    /**
     * Sets page factor value.
     *
     * @param string $name
     * @param mixed $value
     * @return array<string, mixed> Current factors
     */
    public function setFactor(string $name, mixed $value): array
    {
        if (str_contains($name, '.')) {
            $this->setArrayByDot($this->factors, $name, $value);
            return $this->factors;
        }
        $this->factors[$name] = $value;
        return $this->factors;
    }

    /**
     * Sets array values using string with dot notation.
     *
     * @param array<string, mixed> $array Array to be updated
     * @param string $path Dot notated string
     * @param mixed $val Value to be set in array
     */
    protected function setArrayByDot(array &$array, string $path, mixed $val): void
    {
        $array = $this->setNestedValue($array, explode('.', $path), $val);
    }

    /**
     * Recursively sets a nested array value.
     *
     * @param array<string, mixed> $array
     * @param list<string> $keys
     * @param mixed $value
     * @return array<string, mixed>
     */
    private function setNestedValue(array $array, array $keys, mixed $value): array
    {
        $key = array_shift($keys);
        if ($key === null) {
            return $array;
        }
        if ($keys === []) {
            $array[$key] = $value;
            return $array;
        }
        $nested = $array[$key] ?? null;
        $nested = is_array($nested) ? $this->stringKeyed($nested) : [];
        $array[$key] = $this->setNestedValue($nested, $keys, $value);
        return $array;
    }

    /**
     * Keeps only string keyed entries of an array.
     *
     * @param array<mixed> $array
     * @return array<string, mixed>
     */
    private function stringKeyed(array $array): array
    {
        $result = [];
        foreach ($array as $key => $value) {
            if (is_string($key)) {
                $result[$key] = $value;
            }
        }
        return $result;
    }

    /**
     * Sets multiple page factors values at once.
     *
     * @param array<string, mixed> $factors
     */
    public function setFactors(array $factors): void
    {
        foreach ($factors as $factorName => $factorValue) {
            $this->setFactor($factorName, $factorValue);
        }
    }

    /**
     * Returns factor data collected by its key name.
     *
     * @param string $name
     * @return mixed
     */
    public function getFactor(string $name): mixed
    {
        if (str_contains($name, '.')) {
            return $this->getNestedFactor($name);
        }
        return $this->factors[$name] ?? false;
    }

    /**
     * Returns nested factor data by its dot notated key name.
     *
     * @param string $name
     * @return mixed
     */
    protected function getNestedFactor(string $name): mixed
    {
        $value = $this->factors;
        foreach (explode('.', $name) as $innerKey) {
            if (!is_array($value) || !array_key_exists($innerKey, $value)) {
                return false;
            }
            $value = $value[$innerKey];
        }
        return $value;
    }
}
