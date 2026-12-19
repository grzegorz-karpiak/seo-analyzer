<?php

declare(strict_types=1);

namespace Tests\TestCase\Metric;

use ReflectionException;
use SeoAnalyzer\Metric\MetricFactory;
use SeoAnalyzer\Metric\Page\Content\SizeMetric;
use Tests\TestCase;

final class MetricFactoryTest extends TestCase
{
    public function testGetPass(): void
    {
        $metric = MetricFactory::get('page.content.size', 4076);

        self::assertInstanceOf(SizeMetric::class, $metric);
        self::assertSame('The size of the page', $metric->description);
        self::assertSame(4076, $metric->value);
    }

    public function testGetPassWithUppercaseKey(): void
    {
        $metric = MetricFactory::get('page.SSL', true);

        self::assertInstanceOf(\SeoAnalyzer\Metric\Page\SSLMetric::class, $metric);
    }

    public function testGetFailOnNotExistingClass(): void
    {
        $this->expectException(ReflectionException::class);
        MetricFactory::get('page.not_existing', 4076);
    }
}
