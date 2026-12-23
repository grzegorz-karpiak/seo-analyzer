<?php

declare(strict_types=1);

namespace SeoAnalyzer\Metric\Page;

use SeoAnalyzer\Metric\AbstractMetric;

class SSLMetric extends AbstractMetric
{
    public string $description = 'Does the site use an encrypted connection?';

    /**
     * @inheritdoc
     */
    public function analyze(): string
    {
        if ($this->value === self::NOT_APPLICABLE) {
            return $this->notApplicableInHtmlMode();
        }
        if ($this->value !== true) {
            $this->impact = 3;
            return 'You should use encrypted connection, as this could have strong impact on SEO';
        }
        return 'yes';
    }
}
