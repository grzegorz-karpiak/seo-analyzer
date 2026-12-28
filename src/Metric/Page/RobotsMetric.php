<?php

declare(strict_types=1);

namespace SeoAnalyzer\Metric\Page;

use SeoAnalyzer\Metric\AbstractMetric;

class RobotsMetric extends AbstractMetric
{
    public string $description = 'Checks meta robots directives for indexing and linking restrictions.';

    /**
     * @inheritdoc
     */
    public function analyze(): string
    {
        if ($this->value === self::NOT_APPLICABLE) {
            return $this->notApplicableInHtmlMode();
        }

        $directives = is_array($this->value) ? $this->value : [];
        if ($directives === []) {
            return 'yes';
        }

        $impact = 0;
        $messages = [];
        $critical = ['noindex', 'none'];
        $high = ['nofollow'];
        $medium = ['noarchive', 'nosnippet'];

        foreach ($directives as $directive) {
            if (!is_string($directive)) {
                continue;
            }
            $directive = strtolower(trim($directive));
            if (in_array($directive, $critical, true)) {
                $impact = 8;
                $messages[] = 'Page is blocked from indexing (' . $directive . ')';
            } elseif (in_array($directive, $high, true)) {
                $impact = max($impact, 5);
                $messages[] = 'Links are not followed (' . $directive . ')';
            } elseif (in_array($directive, $medium, true)) {
                $impact = max($impact, 2);
                $messages[] = 'Directive ' . $directive . ' may affect indexing';
            } else {
                $impact = max($impact, 1);
                $messages[] = 'Unknown robots directive: ' . $directive;
            }
        }

        $this->impact = $impact;
        return implode('; ', $messages);
    }
}
