<?php

declare(strict_types=1);

namespace Tests\TestCase\Metric\Mock;

use SeoAnalyzer\HttpClient\Exception\ErrorCode;
use SeoAnalyzer\HttpClient\Exception\RuleException;
use SeoAnalyzer\Metric\AbstractMetric;

final class ThrowingTestMetric extends AbstractMetric
{
    public string $name = 'PageMeta';

    public function analyze(): string
    {
        throw new RuleException('The rule failed during the test.', ErrorCode::RULE_FAILURE);
    }
}
