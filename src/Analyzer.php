<?php

declare(strict_types=1);

namespace SeoAnalyzer;

use SeoAnalyzer\HttpClient\Client;
use SeoAnalyzer\HttpClient\ClientFetcher;
use SeoAnalyzer\HttpClient\ClientInterface;
use SeoAnalyzer\HttpClient\FetcherClientAdapter;
use SeoAnalyzer\HttpClient\FetcherInterface;
use SeoAnalyzer\Metric\AbstractMetric;
use SeoAnalyzer\Metric\File\RobotsMetric;
use SeoAnalyzer\Metric\File\SitemapMetric;
use SeoAnalyzer\Metric\RuleRegistry;
use SeoAnalyzer\Resource\ResourceFetcher;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\Translator;

class Analyzer
{
    public string $locale = 'en_GB';
    public ClientInterface $client;
    public RuleRegistry $ruleRegistry;
    public ?Translator $translator = null;

    public function __construct(ClientInterface|FetcherInterface|null $client = null, ?RuleRegistry $ruleRegistry = null)
    {
        $this->client = match (true) {
            $client instanceof ClientInterface => $client,
            $client instanceof FetcherInterface => new FetcherClientAdapter($client),
            default => new Client(),
        };
        $this->ruleRegistry = $ruleRegistry ?? new RuleRegistry();
    }

    public function analyzeUrl(
        string $url,
        ?string $keyword = null,
        ?string $locale = null,
        ?AnalysisOptions $options = null
    ): Report {
        $context = AnalysisContext::fromUrl($url, $locale ?? $this->locale, $this->client);
        return $this->analyze($context, $keyword, $options);
    }

    public function analyzeFile(string $filename, ?string $locale = null): Report
    {
        $context = AnalysisContext::fromFile($filename, $locale ?? $this->locale);
        return $this->analyze($context);
    }

    public function analyzeHtml(string $htmlString, ?string $locale = null): Report
    {
        $context = AnalysisContext::fromHtml($htmlString, $locale ?? $this->locale);
        return $this->analyze($context);
    }

    public function analyze(AnalysisContext $context, ?string $keyword = null, ?AnalysisOptions $options = null): Report
    {
        $startTime = microtime(true);
        $page = new Page($context->requestedUrl, ['locale' => $context->locale], $this->client, null, $this->ruleRegistry);
        $page->content = $context->content;
        $page->keyword = $keyword;
        $page->parse();

        $metrics = $page->getMetrics();
        if ($options?->fetchResources === true && $context->source === 'url') {
            $documentUrl = $context->finalUrl ?? $context->requestedUrl;
            if ($documentUrl !== null) {
                $resources = (new ResourceFetcher(new ClientFetcher($this->client)))->fetchFor($documentUrl);
                $metrics['file_robots'] = new RobotsMetric($resources->robots);
                $metrics['file_sitemap'] = new SitemapMetric($resources->sitemap);
            }
        }
        $ruleResults = [];
        $findings = [];

        foreach ($metrics as $metricKey => $metric) {
            $analysis = $metric->analyze();
            $ruleId = $metric->name;

            // Check if metric is not applicable (e.g. transport metrics in HTML mode)
            if ($metric->value === AbstractMetric::NOT_APPLICABLE || $analysis === AbstractMetric::NOT_APPLICABLE) {
                $ruleResults[] = RuleResult::notApplicable($ruleId);
                continue;
            }

            // Determine if passed or failed based on legacy convention or result
            // In legacy metrics, passing cases return positive/ok messages or specific strings,
            // while failures return warning/error descriptions.
            // Let's identify known passing message patterns or negative impact.
            $isPassing = $metric->impact === 0 || in_array($analysis, [
                'The size of your page is ok',
                'There is nothing to do here as there is no images on the site.',
                'The url length is ok',
                'The load time of your page is ok',
                'SSL is enabled'
            ], true);

            if ($isPassing) {
                $ruleResults[] = RuleResult::passed($ruleId);
            } else {
                $ruleResults[] = RuleResult::failed($ruleId);
                $findings[] = new Finding(
                    ruleId: $ruleId,
                    code: strtoupper(preg_replace('/(?<!^)[A-Z]/', '_', $ruleId) ?? $ruleId),
                    severity: $metric->impact > 5 ? Severity::ERROR : Severity::WARNING,
                    message: $analysis,
                    recommendation: $metric->description,
                    evidence: ['value' => $metric->value, 'impact' => $metric->impact]
                );
            }
        }

        $durationMs = (int) ((microtime(true) - $startTime) * 1000);
        return Report::fromContext($context, $ruleResults, $findings, $durationMs);
    }

    /**
     * Creates a translator for the given locale.
     *
     * @param string $locale
     * @return Translator
     */
    public function createTranslator(string $locale): Translator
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
}
