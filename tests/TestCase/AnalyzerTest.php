<?php

declare(strict_types=1);

namespace Tests\TestCase;

use InvalidArgumentException;
use SeoAnalyzer\AnalysisContext;
use SeoAnalyzer\Analyzer;
use SeoAnalyzer\HttpClient\Exception\ErrorCode;
use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\HttpClient\FetcherInterface;
use SeoAnalyzer\HttpClient\FetchResponse;
use SeoAnalyzer\Metric\RuleRegistry;
use SeoAnalyzer\Report;
use SeoAnalyzer\RuleResult;
use SeoAnalyzer\RuleStatus;
use Tests\TestCase;
use Tests\TestCase\Metric\Mock\ThrowingTestMetric;

final class AnalyzerTest extends TestCase
{
    public function testAnalyzeUrlPass(): void
    {
        $clientMock = $this->getFetcherMock();
        $analyzer = new Analyzer($clientMock);
        $report = $analyzer->analyzeUrl('http://www.example.org');

        self::assertInstanceOf(Report::class, $report);
        self::assertSame('url', $report->target['source']);
        self::assertSame('http://www.example.org', $report->target['requestedUrl']);

        $redirectRule = null;
        foreach ($report->rules as $rule) {
            if ($rule->ruleId === 'http.redirect') {
                $redirectRule = $rule;
                break;
            }
        }
        self::assertNotNull($redirectRule);

        $redirectFinding = null;
        foreach ($report->findings as $finding) {
            if ($finding->ruleId === 'http.redirect') {
                $redirectFinding = $finding;
                break;
            }
        }
        self::assertNotNull($redirectFinding);
        self::assertStringContainsString('You should avoid redirects', $redirectFinding->message);
    }

    public function testAnalyzeUrlAcceptsAFetcher(): void
    {
        $fetcher = self::createStub(FetcherInterface::class);
        $fetcher->method('fetch')->willReturn(new FetchResponse(
            finalUrl: 'http://www.example.org',
            statusCode: 200,
            headers: ['Content-Type' => ['text/html']],
            body: '<html lang="en"><head><title>Example</title></head><body><h1>Hi</h1></body></html>',
            redirectChain: [],
            loadTime: 0.01,
        ));

        $report = (new Analyzer($fetcher))->analyzeUrl('http://www.example.org');

        self::assertInstanceOf(Report::class, $report);
        self::assertSame('url', $report->target['source']);
        self::assertNotEmpty($report->rules);
    }

    public function testAnalyzeUrlPassWithKeywordTranslated(): void
    {
        $clientMock = $this->getFetcherMock();
        $analyzer = new Analyzer($clientMock);
        $report = $analyzer->analyzeUrl('http://www.example.org', 'keyword', 'pl_PL');

        self::assertInstanceOf(Report::class, $report);

        $redirectFinding = null;
        foreach ($report->findings as $finding) {
            if ($finding->ruleId === 'http.redirect') {
                $redirectFinding = $finding;
                break;
            }
        }
        self::assertNotNull($redirectFinding);
    }

    public function testAnalyzeUrlWithKeywordPass(): void
    {
        $clientMock = $this->getFetcherMock();
        $analyzer = new Analyzer($clientMock);
        $report = $analyzer->analyzeUrl('http://www.example.org', 'keyword');

        self::assertInstanceOf(Report::class, $report);

        $ruleIds = array_map(fn ($r) => $r->ruleId, $report->rules);
        self::assertContains('keyword.url', $ruleIds);
        self::assertContains('keyword.url_path', $ruleIds);
        self::assertContains('keyword.title', $ruleIds);
        self::assertContains('keyword.description', $ruleIds);
    }

    public function testAnalyzeUrlFailOnUnreachableUrl(): void
    {
        $fetcherMock = self::createStub(FetcherInterface::class);
        $fetcherMock->method('fetch')->willThrowException(
            new HttpException('Connection failed', ErrorCode::HTTP_NETWORK_FAILURE)
        );

        $this->expectException(HttpException::class);
        (new Analyzer($fetcherMock))->analyzeUrl('http://invalid-url');
    }

    public function testAnalyzeFilePass(): void
    {
        $analyzer = new Analyzer();
        $report = $analyzer->analyzeFile(__DIR__ . '/../data/test.html');

        self::assertInstanceOf(Report::class, $report);
        self::assertSame('html', $report->target['source']);
    }

    public function testAnalyzeFileFailOnMissingFile(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new Analyzer())->analyzeFile(__DIR__ . '/../data/not-existing.html');
    }

    public function testAnalyzeHtmlPass(): void
    {
        $analyzer = new Analyzer();
        $htmlString = (string) file_get_contents(__DIR__ . '/../data/test.html');
        $report = $analyzer->analyzeHtml($htmlString);

        self::assertInstanceOf(Report::class, $report);
    }

    public function testAnalyzePass(): void
    {
        $htmlString = (string) file_get_contents(__DIR__ . '/../data/test.html');
        $context = AnalysisContext::fromHtml($htmlString);
        $analyzer = new Analyzer();
        $report = $analyzer->analyze($context);

        self::assertInstanceOf(Report::class, $report);
    }

    public function testAnalyzePassInEnglishAsDefault(): void
    {
        $context = AnalysisContext::fromHtml('<html lang="en"></html>');
        $report = (new Analyzer())->analyze($context);

        $sizeRule = null;
        foreach ($report->rules as $rule) {
            if ($rule->ruleId === 'content.size') {
                $sizeRule = $rule;
                break;
            }
        }
        self::assertNotNull($sizeRule);
        self::assertSame(RuleStatus::PASSED, $sizeRule->status);
    }

    public function testAnalyzePassInPolish(): void
    {
        $context = AnalysisContext::fromHtml('<html lang="en"></html>', 'pl_PL');
        $report = (new Analyzer())->analyze($context);

        $sizeRule = null;
        foreach ($report->rules as $rule) {
            if ($rule->ruleId === 'content.size') {
                $sizeRule = $rule;
                break;
            }
        }
        self::assertNotNull($sizeRule);
        self::assertSame(RuleStatus::PASSED, $sizeRule->status);
    }

    public function testAnalyzePassOnEmptyPageContent(): void
    {
        $context = AnalysisContext::fromHtml('<html lang="en"></html>');
        $report = (new Analyzer())->analyze($context);

        self::assertInstanceOf(Report::class, $report);
    }

    public function testAnalyzePassOnInvalidHtml(): void
    {
        $context = AnalysisContext::fromHtml("<html lang='en'><body><dif>hrad>><r\"o<!dif? \'dfgdf'''';< html>");
        $report = (new Analyzer())->analyze($context);

        self::assertInstanceOf(Report::class, $report);
    }

    public function testAnalyzeHtmlPassOnEmptyHtml(): void
    {
        $analyzer = new Analyzer();
        $report = $analyzer->analyzeHtml('');

        self::assertInstanceOf(Report::class, $report);

        $sizeRule = null;
        foreach ($report->rules as $rule) {
            if ($rule->ruleId === 'content.size') {
                $sizeRule = $rule;
                break;
            }
        }
        self::assertNotNull($sizeRule);
        self::assertSame(RuleStatus::FAILED, $sizeRule->status);
    }

    public function testAnalyzeFilePassOnEmptyFile(): void
    {
        $filename = tempnam(sys_get_temp_dir(), 'seo-analyzer-empty-');
        if ($filename === false) {
            self::fail('Could not create a temporary file.');
        }
        try {
            $analyzer = new Analyzer();
            $report = $analyzer->analyzeFile($filename);

            self::assertInstanceOf(Report::class, $report);

            $sizeRule = null;
            foreach ($report->rules as $rule) {
                if ($rule->ruleId === 'content.size') {
                    $sizeRule = $rule;
                    break;
                }
            }
            self::assertNotNull($sizeRule);
            self::assertSame(RuleStatus::FAILED, $sizeRule->status);
        } finally {
            if (is_file($filename)) {
                unlink($filename);
            }
        }
    }

    public function testAnalyzeRebuildsMetricsForEveryAnalysis(): void
    {
        $analyzer = new Analyzer();
        $bigHtml = '<html lang="en"><body>' . str_repeat('<p>Some text</p>', 3000) . '</body></html>';

        $report1 = $analyzer->analyzeHtml($bigHtml);
        $sizeRule1 = null;
        foreach ($report1->rules as $rule) {
            if ($rule->ruleId === 'content.size') {
                $sizeRule1 = $rule;
                break;
            }
        }
        self::assertNotNull($sizeRule1);
        self::assertSame(RuleStatus::FAILED, $sizeRule1->status);

        $report2 = $analyzer->analyzeHtml('<html lang="en"><body><p>Small page</p></body></html>');
        $sizeRule2 = null;
        foreach ($report2->rules as $rule) {
            if ($rule->ruleId === 'content.size') {
                $sizeRule2 = $rule;
                break;
            }
        }
        self::assertNotNull($sizeRule2);
        self::assertSame(RuleStatus::PASSED, $sizeRule2->status);
    }

    public function testAnalyzeUrlDropsKeywordMetricsWhenKeywordIsRemoved(): void
    {
        $clientMock = $this->getFetcherMock();
        $analyzer = new Analyzer($clientMock);

        $report1 = $analyzer->analyzeUrl('http://www.example.org', 'keyword');
        $ruleIds1 = array_map(fn ($r) => $r->ruleId, $report1->rules);
        self::assertContains('keyword.title', $ruleIds1);

        $report2 = $analyzer->analyzeUrl('http://www.example.org');
        $ruleIds2 = array_map(fn ($r) => $r->ruleId, $report2->rules);
        self::assertNotContains('keyword.title', $ruleIds2);
    }

    public function testAnalyzeTranslatesMessagesForTheContextLocale(): void
    {
        $html = '<html lang="en"><head></head><body></body></html>';

        $english = $this->findingMessages((new Analyzer())->analyzeHtml($html));
        $polish = $this->findingMessages((new Analyzer())->analyzeHtml($html, 'pl_PL'));

        self::assertArrayHasKey('meta.tags', $english);
        self::assertArrayHasKey('meta.tags', $polish);
        self::assertNotSame($english['meta.tags'] ?? null, $polish['meta.tags'] ?? null);
    }

    public function testARuleFailureIsIsolatedInTheReport(): void
    {
        $registry = (new RuleRegistry())->register('page.meta', ThrowingTestMetric::class);

        $report = (new Analyzer(null, $registry))->analyzeHtml(
            '<html lang="en"><head><title>Example page title</title></head><body><h1>Hi</h1></body></html>'
        );

        $errorRule = null;
        foreach ($report->rules as $rule) {
            if ($rule->ruleId === 'meta.tags') {
                $errorRule = $rule;
                break;
            }
        }
        if ($errorRule === null) {
            throw new \RuntimeException('The meta.tags rule result is missing');
        }
        self::assertSame(RuleStatus::ERROR, $errorRule->status);
        self::assertSame(ErrorCode::RULE_FAILURE->value, $errorRule->errorCode);
        self::assertGreaterThan(1, $report->summary['rulesTotal']);
    }

    public function testHtmlWithDocumentUrlDoesNotFetch(): void
    {
        $fetcher = $this->createMock(FetcherInterface::class);
        $fetcher->expects(self::never())->method('fetch');

        $context = AnalysisContext::fromHtml(
            '<html lang="en"><head><title>Example page title</title></head><body><h1>Hi</h1></body></html>',
            'en_GB',
            'http://example.com/page'
        );
        $report = (new Analyzer($fetcher))->analyze($context);

        self::assertSame('html', $report->target['source']);
        self::assertSame('http://example.com/page', $report->target['requestedUrl']);
    }

    public function testAnalyzeUrlFetchesTheDocumentOnce(): void
    {
        $fetcher = $this->createMock(FetcherInterface::class);
        $fetcher->expects(self::once())->method('fetch')->willReturn(new FetchResponse(
            finalUrl: 'https://www.example.org',
            statusCode: 200,
            headers: ['Content-Type' => ['text/html']],
            body: '<html lang="en"><head><title>Example page title</title></head><body><h1>Hi</h1></body></html>',
            redirectChain: [],
            loadTime: 0.01,
        ));

        $report = (new Analyzer($fetcher))->analyzeUrl('https://www.example.org');

        self::assertSame('url', $report->target['source']);
    }

    public function testAnalyzeUrlTakesSslFromTheFinalUrlScheme(): void
    {
        $insecure = $this->analyzerForFinalUrl('http://www.example.org');
        $sslRule = $this->rule($insecure->analyzeUrl('http://www.example.org'), 'http.ssl');
        self::assertSame(RuleStatus::FAILED, $sslRule->status);

        $secure = $this->analyzerForFinalUrl('https://www.example.org');
        $sslRule = $this->rule($secure->analyzeUrl('http://www.example.org'), 'http.ssl');
        self::assertSame(RuleStatus::PASSED, $sslRule->status);
    }

    private function analyzerForFinalUrl(string $finalUrl): Analyzer
    {
        $fetcher = self::createStub(FetcherInterface::class);
        $fetcher->method('fetch')->willReturn(new FetchResponse(
            finalUrl: $finalUrl,
            statusCode: 200,
            headers: ['Content-Type' => ['text/html']],
            body: '<html lang="en"><head><title>Example page title</title></head><body><h1>Hi</h1></body></html>',
            redirectChain: [],
            loadTime: 0.01,
        ));

        return new Analyzer($fetcher);
    }

    private function rule(Report $report, string $ruleId): RuleResult
    {
        foreach ($report->rules as $rule) {
            if ($rule->ruleId === $ruleId) {
                return $rule;
            }
        }
        self::fail(sprintf('Rule "%s" not found.', $ruleId));
    }

    /**
     * @return array<string, string> Rule ID => finding message
     */
    private function findingMessages(Report $report): array
    {
        $messages = [];
        foreach ($report->findings as $finding) {
            $messages[$finding->ruleId] = $finding->message;
        }
        return $messages;
    }
}
