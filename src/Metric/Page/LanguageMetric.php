<?php

declare(strict_types=1);

namespace SeoAnalyzer\Metric\Page;

use SeoAnalyzer\Metric\AbstractMetric;

class LanguageMetric extends AbstractMetric
{
    public string $description = 'Checks the document language declaration (html lang attribute).';

    /**
     * @inheritdoc
     */
    public function analyze(): string
    {
        if ($this->value === self::NOT_APPLICABLE) {
            return $this->notApplicableInHtmlMode();
        }

        $language = is_string($this->value) ? $this->value : '';

        if ($language === '') {
            $this->impact = 3;
            return 'Missing html lang attribute';
        }

        if (preg_match('/^[a-z]{2,3}(-[a-zA-Z]{2,3})?$/', $language) !== 1) {
            $this->impact = 2;
            return 'Malformed html lang attribute';
        }

        return 'yes';
    }
}
