<?php

declare(strict_types=1);

namespace SeoAnalyzer\Metric\Page;

use SeoAnalyzer\Metric\AbstractMetric;

class RedirectMetric extends AbstractMetric
{
    public string $description = 'Does the main URL redirect to another one?';

    /**
     * @inheritdoc
     */
    public function analyze(): string
    {
        if ($this->value === self::NOT_APPLICABLE) {
            return $this->notApplicableInHtmlMode();
        }
        if ($this->value !== null && $this->value !== '' && $this->value !== false) {
            $this->impact = 2;
            return 'You should avoid redirects, as this could have impact on SEO';
        }
        return 'no';
    }
}
