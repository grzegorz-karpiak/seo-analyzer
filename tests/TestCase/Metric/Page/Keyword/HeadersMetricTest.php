<?php

declare(strict_types=1);

namespace Tests\TestCase\Metric\Page\Keyword;

use PHPUnit\Framework\Attributes\DataProvider;
use SeoAnalyzer\Metric\Page\Keyword\HeadersMetric;
use Tests\TestCase;

final class HeadersMetricTest extends TestCase
{
    /**
     * @param array{message: string, impact: int} $expected
     */
    #[DataProvider('metricsDataProvider')]
    public function testAnalyzePass(mixed $value, array $expected): void
    {
        $metric = new HeadersMetric($value);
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
            [[], ['message' => 'The main H1 header does not contain the keyword phrase.', 'impact' => 7]],
            [
                ['h1' => ['Lorem simsup dolor sit'], 'keyword' => 'ipsum'],
                ['message' => 'The main H1 header does not contain the keyword phrase.', 'impact' => 7]
            ],
            [
                ['headers' => ['h1' => ['Lorem ipsum dolor sit']], 'keyword' => 'ipsum'],
                ['message' => 'The site H2 headers does not contain the keyword phrase. Adding it', 'impact' => 3]
            ],
            [
                [
                    'headers' => [
                        'h1' => ['Lorem ipsum dolor sit'],
                        'h2' => ['some lorem', 'dolor sit']
                    ],
                    'keyword' => 'ipsum'
                ],
                ['message' => 'The site H2 headers does not contain the keyword phrase. Adding it', 'impact' => 3]
            ],
            [
                [
                    'headers' => [
                        'h1' => ['Lorem ipsum dolor sit'],
                        'h2' => ['First header', 'Some other lorem ipsum dolor sit']
                    ],
                    'keyword' => 'ipsum'
                ],
                ['message' => 'Good! The site headers contain the keyword phrase', 'impact' => 0]
            ]
        ];
    }
}
