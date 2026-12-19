<?php

declare(strict_types=1);

namespace SeoAnalyzer\Metric\Page;

use SeoAnalyzer\Metric\AbstractMetric;
use SeoAnalyzer\Metric\KeywordBasedMetricInterface;

class KeywordMetric extends AbstractMetric implements KeywordBasedMetricInterface
{
    public string $description = 'Does it contain a key phrase?';

    /**
     * @inheritdoc
     */
    public function analyze(): string
    {
        $data = is_array($this->value) ? $this->value : [];
        $type = $data['type'] ?? '';
        $this->name = 'Keyword' . (is_string($type) ? $type : '');
        $keyword = $data['keyword'] ?? null;
        $text = $data['text'] ?? null;
        $text = is_scalar($text) ? (string) $text : '';
        if (!is_string($keyword) || $keyword === '' || stripos($text, $keyword) === false) {
            $impact = $data['impact'] ?? 0;
            $this->impact = is_int($impact) ? $impact : 0;
            return 'Can not find the keyword phrase. Adding it could improve SEO';
        }
        return 'Good! Found the keyword phrase';
    }
}
