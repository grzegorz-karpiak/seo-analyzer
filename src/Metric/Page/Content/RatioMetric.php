<?php

declare(strict_types=1);

namespace SeoAnalyzer\Metric\Page\Content;

use SeoAnalyzer\Metric\AbstractMetric;

class RatioMetric extends AbstractMetric
{
    public string $description = 'The ratio of page content to page code [%]';

    public function __construct(mixed $inputData)
    {
        $ratio = 0;
        if (is_array($inputData)) {
            $contentSize = $inputData['content_size'] ?? 0;
            $codeSize = $inputData['code_size'] ?? 0;
            if (is_numeric($contentSize) && is_numeric($codeSize) && (float) $codeSize !== 0.0) {
                $ratio = round((float) $contentSize / (float) $codeSize * 100);
            }
        }
        parent::__construct($ratio);
    }

    /**
     * @inheritdoc
     */
    public function analyze(): string
    {
        $ratio = is_numeric($this->value) ? (float) $this->value : 0.0;
        if ($ratio < 10) {
            $this->impact = 8;
            return 'Content to code ratio is too low. Consider adding more text to your page or remove some unnecessary html code';
        }
        if ($ratio < 20) {
            $this->impact = 5;
            return 'Consider adding more text to your page or remove unnecessary html code. Good content have crucial impact on SEO';
        }
        return 'Page has good content to code ratio';
    }
}
