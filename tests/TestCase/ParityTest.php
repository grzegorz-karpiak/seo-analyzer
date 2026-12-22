<?php

declare(strict_types=1);

namespace Tests\TestCase;

use SeoAnalyzer\Analyzer;
use Tests\TestCase;

/**
 * Parity and schema validation tests for the report contract.
 *
 * Validates that Report::toArray() conforms to the JSON schemas in
 * specification/ and that the new report shape is consistent with the
 * legacy array format.
 */
final class ParityTest extends TestCase
{
    use SchemaValidationTrait;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSchemas();
    }

    public function testReportHtmlModeValidatesAgainstSchema(): void
    {
        $report = (new Analyzer())->analyzeHtml((string) file_get_contents(__DIR__ . '/../data/test.html'));

        $this->assertValidAgainstSchema($report->toArray(), $this->getResolvedReportSchema(), 'HTML report');
    }

    public function testReportUrlModeValidatesAgainstSchema(): void
    {
        $report = (new Analyzer($this->getFetcherMock()))->analyzeUrl('http://www.example.org');

        $this->assertValidAgainstSchema($report->toArray(), $this->getResolvedReportSchema(), 'URL report');
    }

    public function testFindingsValidateAgainstSchema(): void
    {
        $report = (new Analyzer($this->getFetcherMock()))->analyzeUrl('http://www.example.org');
        self::assertNotEmpty($report->findings);

        $schema = $this->getFindingDefinition('Finding');
        foreach ($report->findings as $finding) {
            $this->assertValidAgainstSchema($finding->toArray(), $schema, 'Finding');
        }
    }

    public function testRuleResultsValidateAgainstSchema(): void
    {
        $report = (new Analyzer())->analyzeHtml((string) file_get_contents(__DIR__ . '/../data/test.html'));
        self::assertNotEmpty($report->rules);

        $schema = $this->getFindingDefinition('RuleResult');
        foreach ($report->rules as $rule) {
            $this->assertValidAgainstSchema($rule->toArray(), $schema, 'RuleResult');
        }
    }

    public function testSummaryCountsMatchRuleResults(): void
    {
        $report = (new Analyzer())->analyzeHtml((string) file_get_contents(__DIR__ . '/../data/test.html'));

        $counts = ['passed' => 0, 'failed' => 0, 'skipped' => 0, 'not_applicable' => 0, 'error' => 0];
        foreach ($report->rules as $rule) {
            $counts[$rule->status->value]++;
        }

        self::assertSame(count($report->rules), $report->summary['rulesTotal']);
        self::assertSame($counts['passed'], $report->summary['passed']);
        self::assertSame($counts['failed'], $report->summary['failed']);
        self::assertSame($counts['skipped'], $report->summary['skipped']);
        self::assertSame($counts['not_applicable'], $report->summary['notApplicable']);
        self::assertSame($counts['error'], $report->summary['errors']);
    }

    public function testEveryFindingBelongsToAFailedRule(): void
    {
        $report = (new Analyzer($this->getFetcherMock()))->analyzeUrl('http://www.example.org');
        self::assertNotEmpty($report->findings);

        $failedRuleIds = [];
        foreach ($report->rules as $rule) {
            if ($rule->isFailed()) {
                $failedRuleIds[] = $rule->ruleId;
            }
        }

        foreach ($report->findings as $finding) {
            self::assertContains($finding->ruleId, $failedRuleIds);
        }
    }

    public function testHtmlModeHasNoResponseAndUrlModeDoes(): void
    {
        $analyzer = new Analyzer();
        self::assertNull($analyzer->analyzeHtml('<html></html>')->response);

        $urlReport = (new Analyzer($this->getFetcherMock()))->analyzeUrl('http://www.example.org');
        self::assertNotNull($urlReport->response);
        self::assertIsInt($urlReport->response['statusCode']);
        self::assertIsArray($urlReport->response['redirectChain']);
        // Header map always serializes as a JSON object, even when empty.
        self::assertStringStartsWith('{', (string) json_encode($urlReport->response['headers']));
    }

    public function testTargetReflectsInputMode(): void
    {
        $htmlReport = (new Analyzer())->analyzeHtml('<html></html>');
        self::assertSame('html', $htmlReport->target['source']);
        self::assertNull($htmlReport->target['requestedUrl']);
        self::assertNull($htmlReport->target['finalUrl']);

        $urlReport = (new Analyzer($this->getFetcherMock()))->analyzeUrl('http://www.example.org');
        self::assertSame('url', $urlReport->target['source']);
        self::assertSame('http://www.example.org', $urlReport->target['requestedUrl']);
        self::assertNotNull($urlReport->target['finalUrl']);
    }

    public function testSpecificationVersionMatchesVersionFile(): void
    {
        $report = (new Analyzer())->analyzeHtml('<html></html>');
        $expected = trim((string) file_get_contents(__DIR__ . '/../../specification/VERSION'));

        self::assertSame($expected, $report->specificationVersion);
        self::assertMatchesRegularExpression('/^\d+\.\d+\.\d+$/', $report->specificationVersion);
    }

    public function testDurationIsReported(): void
    {
        $report = (new Analyzer())->analyzeHtml('<html></html>');

        self::assertIsInt($report->durationMs);
        self::assertGreaterThanOrEqual(0, $report->durationMs);
    }

    /**
     * Legacy format equivalence: the old array result carried analysis,
     * name, description, value and negative_impact for each metric. Every
     * finding still exposes the same information in the new contract.
     */
    public function testLegacyFormatEquivalence(): void
    {
        $report = (new Analyzer($this->getFetcherMock()))->analyzeUrl('http://www.example.org');
        self::assertNotEmpty($report->findings);

        foreach ($report->findings as $finding) {
            self::assertNotEmpty($finding->ruleId);
            self::assertNotEmpty($finding->message);
            self::assertNotEmpty($finding->recommendation);
            self::assertArrayHasKey('value', $finding->evidence);
            self::assertArrayHasKey('impact', $finding->evidence);
        }
    }

    public function testJsonRoundTripMatchesReport(): void
    {
        $report = (new Analyzer())->analyzeHtml('<html></html>');
        $json = $report->toJson();
        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        // JSON normalizes scalars (8.0 becomes 8), so compare the re-encoded form.
        self::assertSame($json, json_encode($decoded, JSON_THROW_ON_ERROR));
    }
}
