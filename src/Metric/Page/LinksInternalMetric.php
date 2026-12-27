<?php

declare(strict_types=1);

namespace SeoAnalyzer\Metric\Page;

use SeoAnalyzer\Metric\AbstractMetric;

class LinksInternalMetric extends AbstractMetric
{
    public string $description = 'Checks for the presence of internal links on the page.';

    /**
     * @inheritdoc
     */
    public function analyze(): string
    {
        if ($this->value === self::NOT_APPLICABLE) {
            return $this->notApplicableInHtmlMode();
        }

        $data = is_array($this->value) ? $this->value : [];
        $links = $data['links'] ?? [];
        $documentUrl = $data['documentUrl'] ?? null;
        $links = is_array($links) ? $links : [];
        $documentUrl = is_string($documentUrl) ? $documentUrl : '';

        if ($documentUrl === '') {
            return $this->notApplicableInHtmlMode();
        }

        if ($links === []) {
            $this->impact = 3;
            return 'No internal links';
        }

        $documentHost = parse_url($documentUrl, PHP_URL_HOST);
        if (!is_string($documentHost)) {
            $documentHost = '';
        }
        $hasInternal = false;
        foreach ($links as $link) {
            if (!is_string($link) || $link === '' || $link === '#') {
                continue;
            }
            // Relative links are internal
            if (preg_match('/^https?:\/\//i', $link) !== 1) {
                $hasInternal = true;
                break;
            }
            $linkHost = parse_url($link, PHP_URL_HOST);
            if (!is_string($linkHost)) {
                $linkHost = '';
            }
            if (strcasecmp($linkHost, $documentHost) === 0) {
                $hasInternal = true;
                break;
            }
        }

        if (!$hasInternal) {
            $this->impact = 3;
            return 'No internal links';
        }

        return 'yes';
    }
}
