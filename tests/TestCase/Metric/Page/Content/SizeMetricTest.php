<?php

declare(strict_types=1);

namespace Tests\TestCase\Metric\Page\Content;

use PHPUnit\Framework\Attributes\DataProvider;
use SeoAnalyzer\Metric\Page\Content\SizeMetric;
use Tests\TestCase;

final class SizeMetricTest extends TestCase
{
    /**
     * @param array{message: string, impact: int} $expected
     */
    #[DataProvider('metricsDataProvider')]
    public function testAnalyzePass(mixed $value, array $expected): void
    {
        $metric = new SizeMetric($value);
        $message = $metric->analyze();

        self::assertStringContainsString($expected['message'], $message);
        self::assertSame($expected['impact'], $metric->impact);
    }

    /**
     * @return array<int, array{0: mixed, 1: array{message: string, impact: int}}>
     */
    public static function metricsDataProvider(): array
    {
        return [
            [false, ['message' => 'Can not read your page content', 'impact' => 10]],
            [0, ['message' => 'Looks that your site content is empty', 'impact' => 10]],
            [1000, ['message' => 'The size of your page is ok', 'impact' => 0]],
            [30000, ['message' => 'The size of your page is ok', 'impact' => 0]],
            [30001, ['message' => 'You should consider some optimisation of the page to decrease it', 'impact' => 1]],
            [80000, ['message' => 'You should consider some optimisation of the page to decrease it', 'impact' => 1]],
            [80001, ['message' => 'The site is very big. You should consider rebuilding the page to', 'impact' => 3]],
        ];
    }
}
