<?php

declare(strict_types=1);

namespace SeoAnalyzer\Metric;

use ReflectionClass;

abstract class AbstractMetric implements MetricInterface
{
    public const HEADERS = 'headers';
    public const DESCRIPTION = 'description';
    public const IMPACT = 'impact';
    public const MESSAGE = 'message';

    /**
     * Marker value for a metric that cannot be computed from the available input.
     */
    public const NOT_APPLICABLE = 'not_applicable';

    /**
     * @var array<string, array{condition?: mixed, impact?: int, message?: string}> Possible results configuration.
     */
    protected array $results = [];

    /**
     * @var string Metric name
     */
    public string $name = '';

    /**
     * @var string Metric description
     */
    public string $description = '';

    /**
     * @var mixed Metric value
     */
    public mixed $value = null;

    /**
     * @var int Negative impact on SEO. Higher value then bigger negative impact.
     */
    public int $impact = 0;

    /**
     * @param mixed $inputData Input data to compute metric value
     */
    public function __construct(mixed $inputData)
    {
        if ($this->name === '') {
            $this->name = str_replace(['SeoAnalyzer\\', 'Metric', '\\'], '', (new ReflectionClass($this))->getName());
        }
        $this->value = $inputData;
    }

    /**
     * Sets up the conditions for results configured.
     *
     * @param array<string, mixed> $conditions
     * @return bool
     */
    protected function setUpResultsConditions(array $conditions): bool
    {
        foreach ($conditions as $key => $condition) {
            if (is_string($key)) {
                $this->results[$key]['condition'] = $condition;
            }
        }
        return true;
    }

    /**
     * Returns the neutral result for a metric that HTML input cannot provide data for.
     */
    protected function notApplicableInHtmlMode(): string
    {
        $this->impact = 0;
        return 'Not applicable in HTML mode';
    }

    /**
     * Checks if any of the possible defined results occurred.
     *
     * @param string $defaultMessage Default message to return
     * @return string Result message
     */
    protected function checkTheResults(string $defaultMessage): string
    {
        foreach ($this->results as $result) {
            if ($this->isResultExpected($result['condition'] ?? false)) {
                $this->impact = $result['impact'] ?? 0;
                return $result['message'] ?? $defaultMessage;
            }
        }
        return $defaultMessage;
    }

    private function isResultExpected(mixed $condition): bool
    {
        if (is_callable($condition)) {
            return (bool) $condition($this->value);
        }
        return (bool) $condition;
    }
}
