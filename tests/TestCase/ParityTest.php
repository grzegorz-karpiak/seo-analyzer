<?php

declare(strict_types=1);

namespace Tests\TestCase;

use JsonSchema\Validator;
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
    /**
     * @var array<mixed>
     */
    private array $reportSchema;

    /**
     * @var array<mixed>
     */
    private array $findingSchema;

    protected function setUp(): void
    {
        parent::setUp();

        $this->reportSchema = $this->loadSchema('report.schema.json');
        $this->findingSchema = $this->loadSchema('finding.schema.json');
    }

    /**
     * Loads a schema file from specification/.
     *
     * @return array<mixed>
     */
    private function loadSchema(string $filename): array
    {
        $contents = file_get_contents(__DIR__ . '/../../specification/' . $filename);
        if ($contents === false) {
            self::fail('Cannot read schema ' . $filename);
        }

        $schema = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($schema)) {
            self::fail('Schema ' . $filename . ' is not a JSON object');
        }

        return $schema;
    }

    /**
     * Returns the $defs section of the finding schema.
     *
     * @return array<mixed>
     */
    private function getFindingDefinitions(): array
    {
        $defs = $this->findingSchema['$defs'] ?? null;
        if (!is_array($defs)) {
            self::fail('finding.schema.json has no $defs section');
        }

        return $defs;
    }

    /**
     * Returns one named definition of the finding schema.
     *
     * @return array<mixed>
     */
    private function getFindingDefinition(string $name): array
    {
        $defs = $this->getFindingDefinitions();
        $definition = $defs[$name] ?? null;
        if (!is_array($definition)) {
            self::fail('finding.schema.json has no definition ' . $name);
        }

        return $definition;
    }

    /**
     * Builds a self-contained report schema by inlining the finding schema
     * definitions referenced from report.schema.json.
     *
     * @return array<mixed>
     */
    private function getResolvedReportSchema(): array
    {
        $defs = $this->getFindingDefinitions();

        $replace = function (mixed $node) use (&$replace, $defs): mixed {
            if (!is_array($node)) {
                return $node;
            }
            $ref = $node['$ref'] ?? null;
            if (
                is_string($ref)
                && preg_match('/^finding\.schema\.json#\/\$defs\/(\w+)$/', $ref, $matches) === 1
            ) {
                $definition = $defs[$matches[1]] ?? null;
                if (!is_array($definition)) {
                    self::fail('Unresolved $ref ' . $ref);
                }

                return $definition;
            }
            foreach ($node as $key => $value) {
                $node[$key] = $replace($value);
            }

            return $node;
        };

        $resolved = $replace($this->reportSchema);
        if (!is_array($resolved)) {
            self::fail('Resolved report schema is not an array');
        }

        return $resolved;
    }

    /**
     * Renders a value from a validator error for a failure message.
     */
    private function stringify(mixed $value): string
    {
        if (is_scalar($value)) {
            return (string) $value;
        }

        return (string) json_encode($value);
    }

    /**
     * Validates data against a schema and reports every violation.
     *
     * The data is round-tripped through JSON first so associative arrays
     * become objects, exactly as a consumer receives them on the wire.
     *
     * @param array<mixed> $data
     * @param array<mixed> $schema
     */
    private function assertValidAgainstSchema(array $data, array $schema, string $label): void
    {
        $decoded = json_decode(
            json_encode($data, JSON_THROW_ON_ERROR),
            false,
            512,
            JSON_THROW_ON_ERROR
        );

        $validator = new Validator();
        $validator->validate($decoded, $schema);
        if ($validator->isValid() === true) {
            self::addToAssertionCount(1);

            return;
        }

        $errors = $validator->getErrors();
        if (!is_array($errors)) {
            self::fail($label . ' schema validation failed without error details');
        }

        $messages = [];
        foreach ($errors as $error) {
            if (!is_array($error)) {
                continue;
            }
            $messages[] = sprintf(
                '[%s] %s',
                $this->stringify($error['property'] ?? null),
                $this->stringify($error['message'] ?? null)
            );
        }
        self::fail($label . ' schema violations: ' . implode('; ', $messages));
    }

    public function testReportHtmlModeValidatesAgainstSchema(): void
    {
        $report = (new Analyzer())->analyzeHtml((string) file_get_contents(__DIR__ . '/../data/test.html'));

        $this->assertValidAgainstSchema($report->toArray(), $this->getResolvedReportSchema(), 'HTML report');
    }

    public function testReportUrlModeValidatesAgainstSchema(): void
    {
        $report = (new Analyzer($this->getClientMock()))->analyzeUrl('http://www.example.org');

        $this->assertValidAgainstSchema($report->toArray(), $this->getResolvedReportSchema(), 'URL report');
    }

    public function testFindingsValidateAgainstSchema(): void
    {
        $report = (new Analyzer($this->getClientMock()))->analyzeUrl('http://www.example.org');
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
        $report = (new Analyzer($this->getClientMock()))->analyzeUrl('http://www.example.org');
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

        $urlReport = (new Analyzer($this->getClientMock()))->analyzeUrl('http://www.example.org');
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

        $urlReport = (new Analyzer($this->getClientMock()))->analyzeUrl('http://www.example.org');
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
        $report = (new Analyzer($this->getClientMock()))->analyzeUrl('http://www.example.org');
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
