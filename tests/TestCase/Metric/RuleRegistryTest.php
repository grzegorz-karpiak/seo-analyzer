<?php

declare(strict_types=1);

namespace Tests\TestCase\Metric;

use InvalidArgumentException;
use SeoAnalyzer\Metric\Page\Content\SizeMetric;
use SeoAnalyzer\Metric\Page\MetaMetric;
use SeoAnalyzer\Metric\RuleRegistry;
use Tests\TestCase;

final class RuleRegistryTest extends TestCase
{
    public function testCreatesADefaultMetric(): void
    {
        $metric = (new RuleRegistry())->create('page.meta', ['title' => 'Example']);

        self::assertInstanceOf(MetaMetric::class, $metric);
    }

    public function testRegisterAddsACustomMetric(): void
    {
        $registry = (new RuleRegistry())->register('test.custom', SizeMetric::class);

        self::assertTrue($registry->has('test.custom'));
        self::assertInstanceOf(SizeMetric::class, $registry->create('test.custom', 10));
    }

    public function testKeysAreCaseInsensitive(): void
    {
        self::assertTrue((new RuleRegistry())->has('PAGE.SSL'));
    }

    public function testRegistriesAreIndependent(): void
    {
        $first = (new RuleRegistry())->register('test.custom', SizeMetric::class);

        self::assertTrue($first->has('test.custom'));
        self::assertFalse((new RuleRegistry())->has('test.custom'));
    }

    public function testCreateFailsOnUnknownKey(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new RuleRegistry())->create('page.not_existing');
    }

    public function testAcceptsAnExplicitMetricMap(): void
    {
        $registry = new RuleRegistry(['test.custom' => SizeMetric::class]);

        self::assertTrue($registry->has('test.custom'));
        self::assertFalse($registry->has('page.meta'));
    }
}
