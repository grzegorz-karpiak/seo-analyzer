<?php

declare(strict_types=1);

namespace Tests\TestCase\Metric;

use Tests\TestCase;
use Tests\TestCase\Metric\Mock\ConditionsCallableTestMetric;

final class ConditionsCallableMetricTest extends TestCase
{
    public function testAnalyzePassWithMetricsCallableConditions(): void
    {
        $metric = new ConditionsCallableTestMetric('not empty value');

        self::assertSame('Success test metric output message', $metric->analyze());
        self::assertSame(0, $metric->impact);
    }

    public function testAnalyzeFailWithMetricsCallableConditions(): void
    {
        $metric = new ConditionsCallableTestMetric(null);

        self::assertSame('Fail test metric output message', $metric->analyze());
        self::assertSame(4, $metric->impact);
    }
}
