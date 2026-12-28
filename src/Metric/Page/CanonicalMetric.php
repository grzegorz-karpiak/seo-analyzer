<?php

declare(strict_types=1);

namespace SeoAnalyzer\Metric\Page;

use SeoAnalyzer\Metric\AbstractMetric;

class CanonicalMetric extends AbstractMetric
{
    public string $description = 'Checks the canonical link for presence, validity and self-reference.';

    /**
     * @inheritdoc
     */
    public function analyze(): string
    {
        if ($this->value === self::NOT_APPLICABLE) {
            return $this->notApplicableInHtmlMode();
        }

        $data = is_array($this->value) ? $this->value : [];
        $canonical = $data['canonical'] ?? null;
        $documentUrl = $data['documentUrl'] ?? null;
        $canonical = is_string($canonical) ? $canonical : '';
        $documentUrl = is_string($documentUrl) ? $documentUrl : '';

        if ($canonical === '') {
            $this->impact = 2;
            return 'Missing canonical link';
        }

        $isValidUrl = filter_var($canonical, FILTER_VALIDATE_URL) !== false && preg_match('/^https?:\/\//i', $canonical) === 1;
        if (!$isValidUrl) {
            $this->impact = 2;
            return 'Invalid canonical URL';
        }

        if ($documentUrl !== '' && strcasecmp($canonical, $documentUrl) !== 0) {
            $this->impact = 1;
            return 'Canonical URL does not match the document URL';
        }

        return 'yes';
    }
}
