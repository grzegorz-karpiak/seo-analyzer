<?php

declare(strict_types=1);

namespace SeoAnalyzer\Metric\Page;

use SeoAnalyzer\Metric\AbstractMetric;

class CanonicalOriginMetric extends AbstractMetric
{
    public string $description = 'Checks whether the canonical link points to another origin.';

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

        if ($canonical === '' || $documentUrl === '') {
            return 'yes';
        }

        $canonicalHost = parse_url($canonical, PHP_URL_HOST);
        $documentHost = parse_url($documentUrl, PHP_URL_HOST);
        if (!is_string($canonicalHost) || !is_string($documentHost) || strcasecmp($canonicalHost, $documentHost) !== 0) {
            $this->impact = 5;
            return 'Canonical points to another origin';
        }

        return 'yes';
    }
}
