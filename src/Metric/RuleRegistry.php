<?php

declare(strict_types=1);

namespace SeoAnalyzer\Metric;

use InvalidArgumentException;

/**
 * Mutable map of rule keys to metric classes, so consumers can add or replace
 * rules without touching the static factory map.
 */
final class RuleRegistry
{
    /**
     * @var array<string, class-string<AbstractMetric>>
     */
    private array $metrics;

    /**
     * @param array<string, class-string<AbstractMetric>>|null $metrics Explicit map; defaults to MetricFactory's built-in rules.
     */
    public function __construct(?array $metrics = null)
    {
        $this->metrics = $metrics ?? MetricFactory::defaults();
    }

    /**
     * Registers a metric class under a rule key, replacing any existing entry.
     *
     * @param string $key Rule key, e.g. "page.content.size" (case-insensitive)
     * @param class-string<AbstractMetric> $metric
     * @return self
     */
    public function register(string $key, string $metric): self
    {
        $this->metrics[strtolower($key)] = $metric;
        return $this;
    }

    /**
     * @param string $key Rule key, e.g. "page.content.size"
     * @return bool
     */
    public function has(string $key): bool
    {
        return isset($this->metrics[strtolower($key)]);
    }

    /**
     * @param string $key Rule key, e.g. "page.content.size"
     * @param mixed $inputData Input data to compute metric value
     * @return AbstractMetric
     * @throws InvalidArgumentException When no metric is registered under the key.
     */
    public function create(string $key, mixed $inputData = null): AbstractMetric
    {
        $class = $this->metrics[strtolower($key)] ?? null;
        if ($class === null) {
            throw new InvalidArgumentException(sprintf('Metric "%s" does not exist.', $key));
        }
        return new $class($inputData);
    }
}
