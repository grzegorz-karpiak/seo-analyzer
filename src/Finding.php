<?php

declare(strict_types=1);

namespace SeoAnalyzer;

/**
 * Value object representing a finding produced by a rule.
 */
final class Finding
{
    /**
     * @param string $ruleId Stable, language-neutral rule identifier (e.g., meta.title.missing)
     * @param string $code Stable issue code within the rule
     * @param Severity $severity Finding severity
     * @param string $message Human-readable description of the issue (localizable)
     * @param string $recommendation Human-readable recommendation (localizable)
     * @param array<string, mixed> $evidence Structured evidence - concise and safe
     */
    public function __construct(
        public readonly string $ruleId,
        public readonly string $code,
        public readonly Severity $severity,
        public readonly string $message,
        public readonly string $recommendation,
        public readonly array $evidence = [],
    ) {
    }

    /**
     * Converts to array for JSON serialization.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'ruleId' => $this->ruleId,
            'code' => $this->code,
            'severity' => $this->severity->value,
            'message' => $this->message,
            'recommendation' => $this->recommendation,
            'evidence' => $this->evidence,
        ];
    }
}
