<?php

declare(strict_types=1);

namespace SeoAnalyzer;

/**
 * Value object representing the complete analysis report.
 */
final class Report
{
    /**
     * @param string $specificationVersion Version of the cross-language specification
     * @param array<string, mixed> $target Target metadata
     * @param array<string, mixed>|null $response HTTP response metadata (URL mode only)
     * @param array<string, int> $summary Summary counts
     * @param RuleResult[] $rules Rule execution results
     * @param Finding[] $findings All findings produced by failed rules
     * @param int|null $durationMs Total analysis duration in milliseconds
     */
    public function __construct(
        public readonly string $specificationVersion,
        public readonly array $target,
        public readonly ?array $response,
        public readonly array $summary,
        public readonly array $rules,
        public readonly array $findings,
        public readonly ?int $durationMs = null,
    ) {
    }

    /**
     * Creates a Report from an AnalysisContext and rule results.
     *
     * @param AnalysisContext $context
     * @param RuleResult[] $ruleResults
     * @param Finding[] $findings
     * @param int|null $durationMs
     * @return self
     */
    public static function fromContext(
        AnalysisContext $context,
        array $ruleResults,
        array $findings,
        ?int $durationMs = null
    ): self {
        $specificationVersion = file_exists(__DIR__ . '/../specification/VERSION')
            ? trim((string) file_get_contents(__DIR__ . '/../specification/VERSION'))
            : '0.1.0';

        $target = [
            'requestedUrl' => $context->requestedUrl,
            'finalUrl' => $context->finalUrl,
            'source' => $context->source,
        ];

        $headers = $context->getHeaders();
        $response = $context->hasTransportMetadata() ? [
            'statusCode' => $context->getStatusCode(),
            // An empty header map must serialize as a JSON object, not an array.
            'headers' => $headers === [] ? new \stdClass() : $headers,
            'redirectChain' => $context->getRedirectChain(),
        ] : null;

        $summary = [
            'rulesTotal' => count($ruleResults),
            'passed' => 0,
            'failed' => 0,
            'skipped' => 0,
            'notApplicable' => 0,
            'errors' => 0,
        ];

        foreach ($ruleResults as $ruleResult) {
            switch ($ruleResult->status) {
                case RuleStatus::PASSED:
                    $summary['passed']++;
                    break;
                case RuleStatus::FAILED:
                    $summary['failed']++;
                    break;
                case RuleStatus::SKIPPED:
                    $summary['skipped']++;
                    break;
                case RuleStatus::NOT_APPLICABLE:
                    $summary['notApplicable']++;
                    break;
                case RuleStatus::ERROR:
                    $summary['errors']++;
                    break;
            }
        }

        return new self(
            specificationVersion: $specificationVersion,
            target: $target,
            response: $response,
            summary: $summary,
            rules: $ruleResults,
            findings: $findings,
            durationMs: $durationMs,
        );
    }

    /**
     * Converts to array for JSON serialization.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $result = [
            'specificationVersion' => $this->specificationVersion,
            'target' => $this->target,
            'response' => $this->response,
            'summary' => $this->summary,
            'rules' => array_map(fn (RuleResult $r) => $r->toArray(), $this->rules),
            'findings' => array_map(fn (Finding $f) => $f->toArray(), $this->findings),
        ];

        if ($this->durationMs !== null) {
            $result['durationMs'] = $this->durationMs;
        }

        return $result;
    }

    /**
     * Returns the JSON representation.
     */
    public function toJson(int $flags = 0): string
    {
        return json_encode($this->toArray(), $flags | JSON_THROW_ON_ERROR);
    }
}
