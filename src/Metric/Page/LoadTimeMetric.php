<?php

declare(strict_types=1);

namespace SeoAnalyzer\Metric\Page;

use SeoAnalyzer\Metric\AbstractMetric;

class LoadTimeMetric extends AbstractMetric
{
    public string $description = 'Time used to load the page [sec.]';

    /**
     * @inheritdoc
     */
    public function analyze(): string
    {
        if ($this->value === self::NOT_APPLICABLE) {
            return $this->notApplicableInHtmlMode();
        }
        if (!is_numeric($this->value)) {
            return 'The page load time could not be measured';
        }
        $loadTime = round((float) $this->value, 2);
        $this->value = $loadTime;
        if ($loadTime > 3) {
            $this->impact = 8;
            return 'The site takes very long to load. You should definitely consider rebuilding the page and/or change the hosting provider';
        }
        if ($loadTime > 1) {
            $this->impact = 2;
            return 'You should optimise your site for faster loading, as this could have strong impact on SEO';
        }
        return 'The site loads very fast';
    }
}
