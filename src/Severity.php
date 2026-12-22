<?php

declare(strict_types=1);

namespace SeoAnalyzer;

/**
 * Finding severity levels as defined in CROSS-LANGUAGE-CONTRACTS.md §6.
 */
enum Severity: string
{
    /**
     * High-impact issue under the documented rule criteria.
     */
    case ERROR = 'error';

    /**
     * Likely issue or material recommendation.
     */
    case WARNING = 'warning';

    /**
     * Observation or low-risk improvement.
     */
    case INFO = 'info';
}
