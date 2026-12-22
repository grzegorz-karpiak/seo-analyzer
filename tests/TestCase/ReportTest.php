<?php

declare(strict_types=1);

namespace Tests\TestCase;

use SeoAnalyzer\AnalysisContext;
use SeoAnalyzer\Finding;
use SeoAnalyzer\Report;
use SeoAnalyzer\RuleResult;
use SeoAnalyzer\RuleStatus;
use SeoAnalyzer\Severity;
use Tests\TestCase;

final class ReportTest extends TestCase
{
    public function testRuleResultFactoryMethods(): void
    {
        $passed = RuleResult::passed('meta.title.missing', 10);
        self::assertSame('meta.title.missing', $passed->ruleId);
        self::assertSame(RuleStatus::PASSED, $passed->status);
        self::assertNull($passed->errorCode);
        self::assertSame(10, $passed->durationMs);
        self::assertTrue($passed->isFailed() === false);

        $failed = RuleResult::failed('meta.description.missing', 5);
        self::assertSame(RuleStatus::FAILED, $failed->status);
        self::assertTrue($failed->isFailed());

        $skipped = RuleResult::skipped('robots.txt.exists');
        self::assertSame(RuleStatus::SKIPPED, $skipped->status);
        self::assertTrue($skipped->isSkippedOrNotApplicable());

        $notApplicable = RuleResult::notApplicable('ssl.valid');
        self::assertSame(RuleStatus::NOT_APPLICABLE, $notApplicable->status);
        self::assertTrue($notApplicable->isSkippedOrNotApplicable());

        $error = RuleResult::error('content.parse', 'PARSER_FAILURE', 2);
        self::assertSame(RuleStatus::ERROR, $error->status);
        self::assertSame('PARSER_FAILURE', $error->errorCode);
        self::assertTrue($error->isError());
    }

    public function testRuleResultErrorRequiresErrorCode(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new RuleResult('test.rule', RuleStatus::ERROR, null);
    }

    public function testRuleResultToArray(): void
    {
        $result = RuleResult::failed('meta.title.missing', 15);
        $array = $result->toArray();

        self::assertSame([
            'ruleId' => 'meta.title.missing',
            'status' => 'failed',
            'durationMs' => 15,
        ], $array);

        $errorResult = RuleResult::error('test.rule', 'RULE_FAILURE', 5);
        $errorArray = $errorResult->toArray();
        self::assertSame('RULE_FAILURE', $errorArray['errorCode']);
    }

    public function testFindingCreation(): void
    {
        $finding = new Finding(
            ruleId: 'meta.title.missing',
            code: 'TITLE_MISSING',
            severity: Severity::ERROR,
            message: 'The page has no title tag.',
            recommendation: 'Add a descriptive title tag.',
            evidence: ['expected' => '<title>Page Title</title>']
        );

        self::assertSame('meta.title.missing', $finding->ruleId);
        self::assertSame('TITLE_MISSING', $finding->code);
        self::assertSame(Severity::ERROR, $finding->severity);
        self::assertSame('The page has no title tag.', $finding->message);
        self::assertSame('Add a descriptive title tag.', $finding->recommendation);
        self::assertSame(['expected' => '<title>Page Title</title>'], $finding->evidence);
    }

    public function testFindingToArray(): void
    {
        $finding = new Finding(
            ruleId: 'meta.title.missing',
            code: 'TITLE_MISSING',
            severity: Severity::WARNING,
            message: 'Title is too short.',
            recommendation: 'Make title at least 30 characters.',
            evidence: ['length' => 10]
        );

        $array = $finding->toArray();

        self::assertSame([
            'ruleId' => 'meta.title.missing',
            'code' => 'TITLE_MISSING',
            'severity' => 'warning',
            'message' => 'Title is too short.',
            'recommendation' => 'Make title at least 30 characters.',
            'evidence' => ['length' => 10],
        ], $array);
    }

    public function testReportFromContextUrlMode(): void
    {
        $context = AnalysisContext::fromHtml(
            '<html><title>Test</title></html>',
            'en_GB',
            'http://example.com'
        );
        // Simulate URL mode by manually setting transport metadata
        $context = new AnalysisContext(
            requestedUrl: 'http://example.com',
            finalUrl: 'https://example.com',
            source: 'url',
            response: [
                'statusCode' => 200,
                'headers' => ['Content-Type' => ['text/html']],
                'redirectChain' => ['http://example.com'],
                'loadTime' => 0.5,
            ],
            content: '<html><title>Test</title></html>',
            locale: 'en_GB'
        );

        $ruleResults = [
            RuleResult::passed('meta.title.exists', 5),
            RuleResult::failed('meta.description.missing', 3),
            RuleResult::notApplicable('ssl.valid'),
        ];

        $findings = [
            new Finding(
                ruleId: 'meta.description.missing',
                code: 'DESCRIPTION_MISSING',
                severity: Severity::WARNING,
                message: 'Meta description is missing.',
                recommendation: 'Add a meta description.',
                evidence: []
            ),
        ];

        $report = Report::fromContext($context, $ruleResults, $findings, 100);

        self::assertSame($this->specificationVersion(), $report->specificationVersion);
        self::assertSame('http://example.com', $report->target['requestedUrl']);
        self::assertSame('https://example.com', $report->target['finalUrl']);
        self::assertSame('url', $report->target['source']);
        $response = $report->response;
        self::assertNotNull($response);
        self::assertSame(200, $response['statusCode']);
        $redirectChain = $response['redirectChain'] ?? null;
        self::assertIsArray($redirectChain);
        self::assertCount(1, $redirectChain);
        self::assertSame(3, $report->summary['rulesTotal']);
        self::assertSame(1, $report->summary['passed']);
        self::assertSame(1, $report->summary['failed']);
        self::assertSame(0, $report->summary['skipped']);
        self::assertSame(1, $report->summary['notApplicable']);
        self::assertSame(0, $report->summary['errors']);
        self::assertCount(3, $report->rules);
        self::assertCount(1, $report->findings);
        self::assertSame(100, $report->durationMs);
    }

    public function testReportFromContextHtmlMode(): void
    {
        $context = AnalysisContext::fromHtml(
            '<html><title>Test</title></html>',
            'en_GB'
        );

        $ruleResults = [
            RuleResult::passed('meta.title.exists'),
            RuleResult::skipped('ssl.valid'),
        ];

        $findings = [];

        $report = Report::fromContext($context, $ruleResults, $findings, 50);

        self::assertSame($this->specificationVersion(), $report->specificationVersion);
        self::assertNull($report->target['requestedUrl']);
        self::assertNull($report->target['finalUrl']);
        self::assertSame('html', $report->target['source']);
        self::assertNull($report->response);
        self::assertSame(2, $report->summary['rulesTotal']);
        self::assertSame(1, $report->summary['passed']);
        self::assertSame(0, $report->summary['failed']);
        self::assertSame(1, $report->summary['skipped']);
        self::assertSame(0, $report->summary['notApplicable']);
        self::assertSame(0, $report->summary['errors']);
        self::assertCount(2, $report->rules);
        self::assertCount(0, $report->findings);
        self::assertSame(50, $report->durationMs);
    }

    public function testReportToArray(): void
    {
        $context = AnalysisContext::fromHtml('<html></html>');
        $ruleResults = [RuleResult::passed('test.rule')];
        $findings = [];

        $report = Report::fromContext($context, $ruleResults, $findings);
        $array = $report->toArray();

        self::assertArrayHasKey('specificationVersion', $array);
        self::assertArrayHasKey('target', $array);
        self::assertArrayHasKey('summary', $array);
        self::assertArrayHasKey('rules', $array);
        self::assertArrayHasKey('findings', $array);
        self::assertArrayNotHasKey('durationMs', $array); // null by default

        $reportWithDuration = Report::fromContext($context, $ruleResults, $findings, 200);
        $arrayWithDuration = $reportWithDuration->toArray();
        self::assertSame(200, $arrayWithDuration['durationMs']);
    }

    public function testReportToJson(): void
    {
        $context = AnalysisContext::fromHtml('<html></html>');
        $ruleResults = [RuleResult::passed('test.rule')];
        $findings = [];

        $report = Report::fromContext($context, $ruleResults, $findings);
        $json = $report->toJson();

        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        $target = $decoded['target'] ?? null;
        self::assertIsArray($target);
        self::assertSame($this->specificationVersion(), $decoded['specificationVersion'] ?? null);
        self::assertSame('html', $target['source'] ?? null);
    }

    private function specificationVersion(): string
    {
        return trim((string) file_get_contents(__DIR__ . '/../../specification/VERSION'));
    }

    public function testRuleStatusValues(): void
    {
        self::assertSame('passed', RuleStatus::PASSED->value);
        self::assertSame('failed', RuleStatus::FAILED->value);
        self::assertSame('skipped', RuleStatus::SKIPPED->value);
        self::assertSame('not_applicable', RuleStatus::NOT_APPLICABLE->value);
        self::assertSame('error', RuleStatus::ERROR->value);
    }

    public function testSeverityValues(): void
    {
        self::assertSame('error', Severity::ERROR->value);
        self::assertSame('warning', Severity::WARNING->value);
        self::assertSame('info', Severity::INFO->value);
    }

    public function testReportWithErrorRuleResult(): void
    {
        $context = AnalysisContext::fromHtml('<html></html>');
        $ruleResults = [
            RuleResult::error('content.parse', 'PARSER_FAILURE', 10),
        ];
        $findings = [];

        $report = Report::fromContext($context, $ruleResults, $findings);

        self::assertSame(1, $report->summary['errors']);
        self::assertSame(0, $report->summary['failed']);
        self::assertSame(1, $report->summary['rulesTotal']);

        $ruleArray = $report->rules[0]->toArray();
        self::assertSame('error', $ruleArray['status']);
        self::assertSame('PARSER_FAILURE', $ruleArray['errorCode']);
    }
}
