<?php

declare(strict_types=1);

namespace Tests\TestCase\Metric;

use PHPUnit\Framework\Attributes\DataProvider;
use SeoAnalyzer\Analyzer;
use SeoAnalyzer\Metric\MetricFactory;
use Symfony\Component\Translation\Translator;
use Tests\TestCase;

final class MetricsTest extends TestCase
{
    private Translator $translator;

    protected function setUp(): void
    {
        parent::setUp();
        $analyzer = new Analyzer();
        $analyzer->setUpTranslator('pl_PL');
        $translator = $analyzer->translator;
        self::assertInstanceOf(Translator::class, $translator);
        $this->translator = $translator;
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

        self::assertNotSame($metric->description, $this->translator->trans($metric->description));
        self::assertNotSame($analysis, $this->translator->trans($analysis));
    }

    public function testTransportMetricsAreNotApplicableInHtmlMode(): void
    {
        $analyzer = new Analyzer(null, $this->getClientMock());
        $analyzer->setUpTranslator('pl_PL');
        $results = $analyzer->analyzeHtml('<html lang="en"><body><p>Some content</p></body></html>');

        foreach (['PageSSL', 'PageRedirect', 'PageUrlLength', 'PageLoadTime'] as $metricName) {
            self::assertArrayHasKey($metricName, $results);
            self::assertSame(0, $results[$metricName]['negative_impact']);
            self::assertSame('Nie dotyczy trybu HTML', $results[$metricName]['analysis']);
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
