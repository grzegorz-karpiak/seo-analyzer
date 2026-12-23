<?php

declare(strict_types=1);

namespace SeoAnalyzer\Metric\Page\Url;

use SeoAnalyzer\Metric\AbstractMetric;

class LengthMetric extends AbstractMetric
{
    public string $description = 'The size of the page URL';

    /**
     * @inheritdoc
     */
    public function analyze(): string
    {
        if ($this->value === self::NOT_APPLICABLE) {
            return $this->notApplicableInHtmlMode();
        }
        $length = is_numeric($this->value) ? (int) $this->value : 0;
        if ($length > 40) {
            $this->impact = 4;
            return 'The site URL is very long. You should consider using some shorter URL';
        }
        if ($length > 20) {
            $this->impact = 1;
            return 'You should consider using some shorter URL';
        }
        return 'The size of URL is ok';
    }
}
