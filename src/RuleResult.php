<?php

declare(strict_types=1);

namespace SeoAnalyzer;

/**
 * Value object representing the execution result of a single rule.
 */
final class RuleResult
{
    /**
     * @param string $ruleId Stable, language-neutral rule identifier (e.g., meta.title.missing)
     * @param RuleStatus $status Rule execution status
     * @param string|null $errorCode Error code when status is error
     * @param int|null $durationMs Rule execution duration in milliseconds
     */
    public function __construct(
        public readonly string $ruleId,
        public readonly RuleStatus $status,
        public readonly ?string $errorCode = null,
        public readonly ?int $durationMs = null,
    ) {
        if ($status === RuleStatus::ERROR && $errorCode === null) {
            throw new \InvalidArgumentException('Error code is required when status is error');
        }
    }

    /**
     * Creates a passed rule result.
     */
    public static function passed(string $ruleId, ?int $durationMs = null): self
    {
        return new self($ruleId, RuleStatus::PASSED, null, $durationMs);
    }

    /**
     * Creates a failed rule result.
     */
    public static function failed(string $ruleId, ?int $durationMs = null): self
    {
        return new self($ruleId, RuleStatus::FAILED, null, $durationMs);
    }

    /**
     * Creates a skipped rule result.
     */
    public static function skipped(string $ruleId, ?int $durationMs = null): self
    {
        return new self($ruleId, RuleStatus::SKIPPED, null, $durationMs);
    }

    /**
     * Creates a not_applicable rule result.
     */
    public static function notApplicable(string $ruleId, ?int $durationMs = null): self
    {
        return new self($ruleId, RuleStatus::NOT_APPLICABLE, null, $durationMs);
    }

    /**
     * Creates an error rule result.
     */
    public static function error(string $ruleId, string $errorCode, ?int $durationMs = null): self
    {
        return new self($ruleId, RuleStatus::ERROR, $errorCode, $durationMs);
    }

    /**
     * Returns whether this rule result indicates a failure (produced findings).
     */
    public function isFailed(): bool
    {
        return $this->status === RuleStatus::FAILED;
    }

    /**
     * Returns whether this rule result indicates an error during execution.
     */
    public function isError(): bool
    {
        return $this->status === RuleStatus::ERROR;
    }

    /**
     * Returns whether this rule was skipped or not applicable.
     */
    public function isSkippedOrNotApplicable(): bool
    {
        return $this->status === RuleStatus::SKIPPED || $this->status === RuleStatus::NOT_APPLICABLE;
    }

    /**
     * Converts to array for JSON serialization.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $result = [
            'ruleId' => $this->ruleId,
            'status' => $this->status->value,
        ];
        if ($this->errorCode !== null) {
            $result['errorCode'] = $this->errorCode;
        }
        if ($this->durationMs !== null) {
            $result['durationMs'] = $this->durationMs;
        }
        return $result;
    }
}
