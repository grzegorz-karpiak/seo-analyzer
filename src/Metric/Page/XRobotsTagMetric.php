<?php

declare(strict_types=1);

namespace SeoAnalyzer\Metric\Page;

use SeoAnalyzer\Metric\AbstractMetric;

class XRobotsTagMetric extends AbstractMetric
{
    public string $description = 'Checks the X-Robots-Tag HTTP header for indexing restrictions.';

    /**
     * @inheritdoc
     */
    public function analyze(): string
    {
        if ($this->value === self::NOT_APPLICABLE) {
            return $this->notApplicableInHtmlMode();
        }

        $headers = is_array($this->value) ? $this->value : [];
        $xRobotsTag = null;
        foreach ($headers as $name => $values) {
            if (strcasecmp($name, 'x-robots-tag') === 0) {
                $xRobotsTag = is_array($values) ? ($values[0] ?? null) : $values;
                break;
            }
        }

        if ($xRobotsTag === null || !is_string($xRobotsTag) || $xRobotsTag === '') {
            return 'yes';
        }

        $directives = [];
        foreach (explode(',', strtolower($xRobotsTag)) as $token) {
            $token = trim($token);
            if ($token !== '' && !in_array($token, $directives, true)) {
                $directives[] = $token;
            }
        }

        if ($directives === []) {
            return 'yes';
        }

        $impact = 0;
        $critical = ['noindex', 'none'];
        $high = ['nofollow'];
        $medium = ['noarchive', 'nosnippet'];

        foreach ($directives as $directive) {
            if (in_array($directive, $critical, true)) {
                $impact = 8;
            } elseif (in_array($directive, $high, true)) {
                $impact = max($impact, 5);
            } elseif (in_array($directive, $medium, true)) {
                $impact = max($impact, 2);
            } else {
                $impact = max($impact, 1);
            }
        }

        $this->impact = $impact;
        return 'X-Robots-Tag directives found: ' . implode(', ', $directives);
    }
}
