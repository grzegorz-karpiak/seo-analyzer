<?php

declare(strict_types=1);

namespace SeoAnalyzer\Metric\Page;

use SeoAnalyzer\Factor;
use SeoAnalyzer\Metric\KeywordBasedMetricInterface;

class KeywordDensityMetric extends AbstractKeywordDensityMetric implements KeywordBasedMetricInterface
{
    public string $description = 'Keyword density in page content';

    /**
     * @inheritdoc
     */
    public function analyze(): string
    {
        $data = is_array($this->value) ? $this->value : [];
        $text = is_string($data['text'] ?? null) ? $data['text'] : '';
        $stopWords = $this->normalizeStopWords($data['stop_words'] ?? []);
        $keywords = $this->analyseKeywords($text, $stopWords);
        $overusedWords = $this->getOverusedKeywords($keywords);
        if ($this->keyword !== null && $this->keyword !== '') {
            return $this->analyzeWithKeyword($keywords, $overusedWords);
        }
        if ($overusedWords !== []) {
            $this->value = [Factor::KEYWORDS => $keywords, 'overused' => $overusedWords];
            $this->impact = 3;
            return 'There are some overused keywords on site. You should consider limiting the use of overused phrases';
        }
        $this->value = [Factor::KEYWORDS => $keywords];
        return 'The keywords density on the site looks good';
    }

    /**
     * @param array<int, array<string, float>> $keywords
     * @param list<string> $overusedWords
     * @return string
     */
    private function analyzeWithKeyword(array $keywords, array $overusedWords): string
    {
        $keyword = $this->keyword ?? '';
        $this->name = 'KeywordDensityKeyword';
        $this->value = [Factor::KEYWORDS => $keywords, Factor::KEYWORD => $keyword];
        $isPresent = false;
        foreach ($this->getPhrases($keywords) as $phrase) {
            if (stripos($phrase, $keyword) !== false) {
                if (in_array($keyword, $overusedWords, true)) {
                    $this->impact = 4;
                    return 'The key phrase is overused on the site. Try to reduce its occurrence';
                }
                $isPresent = true;
            }
        }
        if (!$isPresent) {
            $this->impact = 4;
            return 'You should consider adding your keyword to the site content';
        }
        return 'Good! The key phrase is present in most popular keywords on the site';
    }

    /**
     * @param array<int, array<string, float>> $keywords
     * @return list<string>
     */
    private function getPhrases(array $keywords): array
    {
        $phrases = [];
        foreach ($keywords as $phrasesGroup) {
            foreach (array_keys($phrasesGroup) as $phrase) {
                $phrases[] = (string) $phrase;
            }
        }
        return $phrases;
    }
}
