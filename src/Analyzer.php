<?php

declare(strict_types=1);

namespace SeoAnalyzer;

use InvalidArgumentException;
use SeoAnalyzer\HttpClient\Client;
use SeoAnalyzer\HttpClient\ClientInterface;
use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\HttpClient\FetchPolicy;
use SeoAnalyzer\Metric\AbstractMetric;
use SeoAnalyzer\Metric\MetricFactory;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\Translator;

class Analyzer
{
    /**
     * @var Page|null Web page to analyze
     */
    public ?Page $page = null;

    /**
     * @var string Default locale to use for translations
     */
    public string $locale = 'en_GB';

    /**
     * @var array<string, AbstractMetric> Metrics array
     */
    public array $metrics = [];

    public ClientInterface $client;

    public ?Translator $translator = null;

    public function __construct(?Page $page = null, ?ClientInterface $client = null)
    {
        $this->client = $client ?? new Client();
        if ($page !== null) {
            $this->page = $page;
            $this->locale = $page->locale;
        }
    }

    /**
     * Analyzes page at specified url.
     *
     * @param string $url Url to analyze
     * @param string|null $keyword
     * @param string|null $locale
     * @return array<string, array{analysis: string, name: string, description: string, value: mixed, negative_impact: int}>
     * @throws HttpException
     */
    public function analyzeUrl(string $url, ?string $keyword = null, ?string $locale = null): array
    {
        $locale ??= $this->locale;
        $this->locale = $locale;
        $this->page = new Page($url, $locale, $this->client);
        if ($keyword !== null && $keyword !== '') {
            $this->page->keyword = $keyword;
        }
        return $this->analyze();
    }

    /**
     * Analyzes html document from file.
     *
     * @param string $filename
     * @param string|null $locale
     * @return array<string, array{analysis: string, name: string, description: string, value: mixed, negative_impact: int}>
     */
    public function analyzeFile(string $filename, ?string $locale = null): array
    {
        if (!is_readable($filename)) {
            throw new InvalidArgumentException(sprintf('Can not read file "%s".', $filename));
        }
        $content = file_get_contents($filename);
        if ($content === false) {
            throw new InvalidArgumentException(sprintf('Can not read file "%s".', $filename));
        }
        if ($locale !== null && $locale !== '') {
            $this->locale = $locale;
        }
        $this->page = new Page(null, $this->locale, $this->client);
        $this->page->content = $content;
        return $this->analyze();
    }

    /**
     * Analyzes html document from string.
     *
     * @param string $htmlString
     * @param string|null $locale
     * @return array<string, array{analysis: string, name: string, description: string, value: mixed, negative_impact: int}>
     */
    public function analyzeHtml(string $htmlString, ?string $locale = null): array
    {
        if ($locale !== null && $locale !== '') {
            $this->locale = $locale;
        }
        $this->page = new Page(null, $this->locale, $this->client);
        $this->page->content = $htmlString;
        return $this->analyze();
    }

    /**
     * Starts analysis of a Page.
     *
     * @return array<string, array{analysis: string, name: string, description: string, value: mixed, negative_impact: int}>
     */
    public function analyze(): array
    {
        if ($this->page === null) {
            throw new InvalidArgumentException('No Page to analyze');
        }
        // Metrics capture factor values at construction time, so reusing them
        // would report the previous page's data on a second analysis.
        $this->metrics = $this->getMetrics();
        $results = [];
        foreach ($this->metrics as $metric) {
            $analysis = $metric->analyze();
            if ($analysis !== '') {
                $results[$metric->name] = $this->formatResults($metric, $analysis);
            }
        }
        return $results;
    }

    /**
     * Returns available metrics list for a Page.
     *
     * @return array<string, AbstractMetric>
     */
    public function getMetrics(): array
    {
        if ($this->page === null) {
            throw new InvalidArgumentException('No Page to analyze');
        }
        return array_merge($this->page->getMetrics(), $this->getFilesMetrics());
    }

    /**
     * Returns file related metrics.
     *
     * @return array<string, AbstractMetric>
     */
    public function getFilesMetrics(): array
    {
        if ($this->page === null) {
            return [];
        }
        $host = $this->page->getFactor(Factor::URL_PARSED_HOST);
        if (!is_string($host) || $host === '') {
            return [];
        }
        $scheme = $this->page->getFactor(Factor::URL_PARSED_SCHEME);
        $baseUrl = (is_string($scheme) && $scheme !== '' ? $scheme : 'http') . '://' . $host;
        return [
            'robots' => MetricFactory::get('file.robots', $this->getFileContent($baseUrl, 'robots.txt')),
            'sitemap' => MetricFactory::get('file.sitemap', $this->getFileContent($baseUrl, 'sitemap.xml'))
        ];
    }

    /**
     * Downloads file from Page's host.
     *
     * @param string $url
     * @param string $filename
     * @return string|false
     */
    protected function getFileContent(string $url, string $filename): string|false
    {
        $cache = new Cache();
        $fileUrl = $url . '/' . $filename;
        $content = $cache->remember('file_content_' . sha1($fileUrl), function () use ($fileUrl): string|false {
            try {
                // robots.txt and sitemap.xml are plain text or XML, not HTML.
                $fetchPolicy = new FetchPolicy(allowedContentTypes: ['text/plain', 'application/xml', 'text/xml']);
                return $this->client->get($fileUrl, ['fetch_policy' => $fetchPolicy])->getBody()->getContents();
            } catch (HttpException) {
                return false;
            }
        }, 300);
        return is_string($content) ? $content : false;
    }

    /**
     * Sets up the translator for current locale.
     *
     * @param string $locale
     */
    public function setUpTranslator(string $locale): void
    {
        $this->translator = $this->createTranslator($locale);
    }

    /**
     * Creates a translator for the given locale.
     *
     * @param string $locale
     * @return Translator
     */
    private function createTranslator(string $locale): Translator
    {
        $translator = new Translator($locale);
        $translator->setFallbackLocales(['en_GB']);
        $translator->addLoader('yaml', new YamlFileLoader());
        $localeFilename = dirname(__DIR__) . '/locale/' . $locale . '.yml';
        if (is_file($localeFilename)) {
            $translator->addResource('yaml', $localeFilename, $locale);
        }
        return $translator;
    }

    /**
     * Formats metric analysis results.
     *
     * @param AbstractMetric $metric
     * @param string $results
     * @return array{analysis: string, name: string, description: string, value: mixed, negative_impact: int}
     */
    protected function formatResults(AbstractMetric $metric, string $results): array
    {
        $translator = $this->translator ?? $this->createTranslator($this->locale);
        return [
            'analysis' => $translator->trans($results),
            'name' => $metric->name,
            'description' => $translator->trans($metric->description),
            'value' => $metric->value,
            'negative_impact' => $metric->impact,
        ];
    }
}
