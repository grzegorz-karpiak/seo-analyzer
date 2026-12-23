<?php

declare(strict_types=1);

namespace Tests\TestCase;

use SeoAnalyzer\Analyzer;
use Tests\TestCase;

/**
 * Report conformance against the shared HTML fixtures.
 */
final class ConformanceTest extends TestCase
{
    use SchemaValidationTrait;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpSchemas();
    }

    /**
     * @return array<string, array{html: string, report: string}>
     */
    private function fixtures(): array
    {
        $fixtures = [];
        foreach (['meta', 'structure', 'images'] as $family) {
            $fixtures[$family] = [
                'html' => __DIR__ . '/../data/conformance-' . $family . '.html',
                'report' => __DIR__ . '/../data/conformance-' . $family . '.expected.json',
            ];
        }

        return $fixtures;
    }

    /**
     * @param array<mixed> $report
     * @return array<mixed>
     */
    private function normalize(array $report): array
    {
        $report['specificationVersion'] = '0.0.0';
        unset($report['durationMs']);

        return $report;
    }

    /**
     * @return array<mixed>
     */
    private function expectedReport(string $path): array
    {
        $contents = file_get_contents($path);
        if ($contents === false) {
            self::fail('Cannot read ' . $path);
        }
        $report = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($report)) {
            self::fail($path . ' is not a JSON object');
        }

        return $report;
    }

    public function testFixturesMatchTheExpectedReports(): void
    {
        foreach ($this->fixtures() as $family => $paths) {
            $html = file_get_contents($paths['html']);
            if ($html === false) {
                self::fail('Cannot read ' . $paths['html']);
            }
            $actual = $this->normalize((new Analyzer())->analyzeHtml($html)->toArray());
            self::assertSame(
                $this->normalize($this->expectedReport($paths['report'])),
                $actual,
                $family . ' fixture drifted'
            );
        }
    }

    public function testFixtureReportsValidateAgainstTheReportSchema(): void
    {
        $schema = $this->getResolvedReportSchema();
        foreach ($this->fixtures() as $family => $paths) {
            $this->assertValidAgainstSchema(
                $this->expectedReport($paths['report']),
                $schema,
                $family . ' fixture'
            );
        }
    }
}
