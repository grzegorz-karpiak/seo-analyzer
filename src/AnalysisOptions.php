<?php

declare(strict_types=1);

namespace SeoAnalyzer;

/**
 * Optional analysis switches. The defaults keep the current behaviour.
 */
final readonly class AnalysisOptions
{
    public function __construct(
        public bool $fetchResources = false,
    ) {
    }
}
