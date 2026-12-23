<?php

declare(strict_types=1);

namespace Tests\TestCase\Metric;

use PHPUnit\Framework\Attributes\DataProvider;
use SeoAnalyzer\Analyzer;
use SeoAnalyzer\Metric\MetricFactory;
use SeoAnalyzer\RuleStatus;
use Symfony\Component\Translation\Translator;
use Tests\TestCase;

final class MetricsTest extends TestCase
{
    private Translator $translator;

    protected function setUp(): void
    {
        parent::setUp();
        $analyzer = new Analyzer();
        // Use default locale
        $this->translator = $analyzer->createTranslator('pl_PL');
        self::assertInstanceOf(Translator::class, $this->translator);
    }

    /**
     * @param mixed $input
     * @param array<mixed> $expected
     */
    #[DataProvider('metricsDataProvider')]
    public function testAnalyzePass(string $metricKey, mixed $input, array $expected): void
    {
        $metric = MetricFactory::get($metricKey, $input);

        $expectedClass = $expected['class'] ?? null;
        self::assertIsString($expectedClass);
        self::assertTrue(class_exists($expectedClass));
        self::assertInstanceOf($expectedClass, $metric);

        $analysis = $metric->analyze();
        if (array_key_exists('value', $expected)) {
            self::assertSame($expected['value'], $metric->value);
        }
        $expectedImpact = $expected['impact'] ?? null;
        self::assertIsInt($expectedImpact);
        self::assertSame($expectedImpact, $metric->impact);
        $expectedAnalysis = $expected['analysis'] ?? null;
        self::assertIsString($expectedAnalysis);
        self::assertStringContainsString($expectedAnalysis, $analysis);

        // Verify translation works
        self::assertNotSame($metric->description, $this->translator->trans($metric->description));
        self::assertNotSame($analysis, $this->translator->trans($analysis));
    }

    public function testTransportMetricsAreNotApplicableInHtmlMode(): void
    {
        $analyzer = new Analyzer();
        $report = $analyzer->analyzeHtml('<html lang="en"><body><p>Some content</p></body></html>');

        foreach (['http.ssl', 'http.redirect', 'url.length', 'page.load_time'] as $metricName) {
            $rule = null;
            foreach ($report->rules as $r) {
                if ($r->ruleId === $metricName) {
                    $rule = $r;
                    break;
                }
            }
            self::assertNotNull($rule, "Rule $metricName not found");
            self::assertSame(RuleStatus::NOT_APPLICABLE, $rule->status);
        }
    }

    /**
     * @return array<int, array{string, mixed, array<mixed>}>
     */
    public static function metricsDataProvider(): array
    {
        $data = [];
        foreach (['file', 'keywords', 'page', 'pageHeaders', 'pageMeta'] as $file) {
            $fileData = require __DIR__ . '/metricsTestData/' . $file . '.php';
            if (!is_array($fileData)) {
                continue;
            }
            foreach ($fileData as $row) {
                if (is_array($row) && isset($row[0], $row[2]) && is_string($row[0]) && is_array($row[2])) {
                    $data[] = [$row[0], $row[1] ?? null, $row[2]];
                }
            }
        }
        return $data;
    }
}
