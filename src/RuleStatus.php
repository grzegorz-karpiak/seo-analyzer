<?php

declare(strict_types=1);

namespace SeoAnalyzer;

/**
 * Stable rule execution statuses as defined in CROSS-LANGUAGE-CONTRACTS.md §5.
 */
enum RuleStatus: string
{
    /**
     * The rule executed and found no issue under its documented criteria.
     */
    case PASSED = 'passed';

    /**
     * The rule executed and produced one or more findings.
     */
    case FAILED = 'failed';

    /**
     * The rule was intentionally not executed (e.g. disabled by configuration).
     */
    case SKIPPED = 'skipped';

    /**
     * The required input/context does not exist for this analysis mode.
     */
    case NOT_APPLICABLE = 'not_applicable';

    /**
     * The rule could not complete because of an execution failure.
     */
    case ERROR = 'error';
}
