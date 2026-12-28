<?php

declare(strict_types=1);

namespace SeoAnalyzer;

use SeoAnalyzer\HttpClient\Client;
use SeoAnalyzer\HttpClient\ErrorCodeAwareInterface;
use SeoAnalyzer\HttpClient\Exception\ErrorCode;
use SeoAnalyzer\HttpClient\FetcherInterface;
use SeoAnalyzer\Metric\AbstractMetric;
use SeoAnalyzer\Metric\File\RobotsMetric;
use SeoAnalyzer\Metric\File\SitemapMetric;
use SeoAnalyzer\Metric\RuleCatalog;
use SeoAnalyzer\Metric\RuleRegistry;
use SeoAnalyzer\Resource\ResourceFetcher;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\Translator;

class Analyzer
{
    public string $locale = 'en_GB';
    public FetcherInterface $fetcher;
    public RuleRegistry $ruleRegistry;
    public ?Translator $translator = null;

    public function __construct(?FetcherInterface $fetcher = null, ?RuleRegistry $ruleRegistry = null)
    {
        $this->fetcher = $fetcher ?? new Client();
        $this->ruleRegistry = $ruleRegistry ?? new RuleRegistry();
    }

    public function analyzeUrl(
        string $url,
        ?string $keyword = null,
        ?string $locale = null,
        ?AnalysisOptions $options = null
    ): Report {
        $context = AnalysisContext::fromUrl($url, $locale ?? $this->locale, $this->fetcher);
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
        // HTML input carries no page to fetch: its document URL is metadata only.
        $url = $context->source === 'url' ? $context->requestedUrl : null;
        $page = new Page($url, ['locale' => $context->locale], $this->fetcher, null, $this->ruleRegistry);
        if ($context->source === 'url') {
            // Reuse the response AnalysisContext already fetched: Page must not
            // request the document again (D-018 option A).
            $redirectChain = $context->getRedirectChain();
            $page->setFactors([
                Factor::LOAD_TIME => $context->getLoadTime() ?? 0.0,
                Factor::REDIRECT => $redirectChain === [] ? null : (string) end($redirectChain),
                Factor::SSL => $context->isSecure(),
                Factor::DOCUMENT_URL => $context->finalUrl ?? $context->requestedUrl,
                Factor::HTTP_HEADERS => $context->getHeaders(),
            ]);
        } else {
            // HTML/file mode: document URL is metadata only; transport headers
            // are not applicable.
            $page->setFactors([
                Factor::DOCUMENT_URL => $context->finalUrl ?? $context->requestedUrl,
                Factor::HTTP_HEADERS => AbstractMetric::NOT_APPLICABLE,
            ]);
        }
        $page->content = $context->content;
        $page->keyword = $keyword;
        $page->parse();

        $metrics = $page->getMetrics();
        if ($options?->fetchResources === true && $context->source === 'url') {
            $documentUrl = $context->finalUrl ?? $context->requestedUrl;
            if ($documentUrl !== null) {
                $resources = (new ResourceFetcher($this->fetcher))->fetchFor($documentUrl);
                $metrics['file_robots'] = new RobotsMetric($resources->robots);
                $metrics['file_sitemap'] = new SitemapMetric($resources->sitemap);
            }
        }
        $translator = $this->translator ?? $this->createTranslator($context->locale);
        $ruleResults = [];
        $findings = [];

        foreach ($metrics as $metricKey => $metric) {
            $ruleId = RuleCatalog::idFor($metric->name);
            try {
                $analysis = $metric->analyze();
            } catch (\Throwable $e) {
                $errorCode = $e instanceof ErrorCodeAwareInterface
                    ? $e->errorCode()->value
                    : ErrorCode::RULE_FAILURE->value;
                $ruleResults[] = RuleResult::error($ruleId, $errorCode);
                continue;
            }
            $ruleId = RuleCatalog::idFor($metric->name);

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
                    code: strtoupper(str_replace('.', '_', (string) preg_replace('/(?<!^)[A-Z]/', '_', $ruleId))),
                    severity: $metric->impact > 5 ? Severity::ERROR : Severity::WARNING,
                    message: $translator->trans($analysis),
                    recommendation: $translator->trans($metric->description),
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
