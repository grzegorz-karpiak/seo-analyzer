<?php

declare(strict_types=1);

namespace Tests\TestCase;

use ReflectionClass;
use SeoAnalyzer\AnalysisOptions;
use Tests\TestCase;

final class AnalysisOptionsTest extends TestCase
{
    public function testFetchResourcesIsDisabledByDefault(): void
    {
        self::assertFalse((new AnalysisOptions())->fetchResources);
    }

    public function testFetchResourcesCanBeEnabled(): void
    {
        self::assertTrue((new AnalysisOptions(fetchResources: true))->fetchResources);
    }

    public function testPropertiesAreReadonly(): void
    {
        foreach ((new ReflectionClass(AnalysisOptions::class))->getProperties() as $property) {
            self::assertTrue($property->isReadOnly(), $property->getName() . ' must be readonly.');
        }
    }
}
