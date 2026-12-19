<?php

declare(strict_types=1);

namespace Tests\TestCase\Metric\Mock;

use SeoAnalyzer\Metric\AbstractMetric;

final class ConditionsCallableTestMetric extends AbstractMetric
{
    public string $description = 'Test metric';

    public function __construct(mixed $inputData)
    {
        parent::__construct($inputData);
        $this->results = [
            'test_condition' => [
                'condition' => static fn ($value): bool => $value === null || $value === '' || $value === [] || $value === false,
                'impact' => 4,
                'message' => 'Fail test metric output message'
            ]
        ];
    }

    /**
     * @inheritdoc
     */
    public function analyze(): string
    {
        return $this->checkTheResults('Success test metric output message');
    }
}
