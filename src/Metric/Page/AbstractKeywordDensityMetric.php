<?php

declare(strict_types=1);

namespace SeoAnalyzer\Metric\Page;

use SeoAnalyzer\Metric\AbstractMetric;
use SeoAnalyzer\Metric\KeywordBasedMetricInterface;

abstract class AbstractKeywordDensityMetric extends AbstractMetric implements KeywordBasedMetricInterface
{
    public string $description = 'Keyword density';

    public ?string $keyword = null;

    public function __construct(mixed $inputData)
    {
        $data = is_array($inputData) ? $inputData : [];
        $stopWords = $data['stop_words'] ?? null;
        $locale = $data['locale'] ?? null;
        if (($stopWords === null || $stopWords === []) && is_string($locale)) {
            $stopWordsFilename = dirname(__DIR__, 3) . '/locale/' . $locale . '_stop_words.yml';
            if (is_file($stopWordsFilename)) {
                $fileStopWords = file($stopWordsFilename, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                $stopWords = $fileStopWords !== false ? $fileStopWords : [];
            }
        }
        $data['stop_words'] = $this->normalizeStopWords($stopWords);
        $keyword = $data['keyword'] ?? null;
        if (is_string($keyword) && $keyword !== '') {
            $this->keyword = $keyword;
        }
        parent::__construct($data);
    }

    /**
     * Cleans the text input and returns array of words.
     *
     * @param string $text
     * @param list<string> $stopWords
     * @return list<string>
     */
    protected function getWords(string $text, array $stopWords = []): array
    {
        $text = mb_strtolower(html_entity_decode($text), 'UTF-8');
        $text = preg_replace('/[^\p{L}\p{N}\s]+/u', '', $text) ?? '';
        $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY);
        if ($words === false) {
            return [];
        }
        $words = array_diff($words, $stopWords);
        return array_values(array_filter($words, static fn (string $word): bool => mb_strlen($word) > 2));
    }

    /**
     * Returns most popular keywords used in text with its use percentage.
     *
     * @param string $text
     * @param list<string> $stopWords
     * @param int $maxPhraseWords
     * @param int $minCount Minimum keyword count
     * @return array<int, array<string, float>>
     */
    protected function analyseKeywords(string $text, array $stopWords, int $maxPhraseWords = 4, int $minCount = 0): array
    {
        $words = $this->getWords($text, $stopWords);
        $keywords = $this->getKeywords($words, $maxPhraseWords);
        $keywordsPercentages = [];
        for ($phraseWordCount = 1; $phraseWordCount <= $maxPhraseWords; $phraseWordCount++) {
            if (isset($keywords[$phraseWordCount])) {
                $keywordsPercentages[$phraseWordCount] = $this->calculateKeywordsPercentage(
                    $keywords[$phraseWordCount],
                    $minCount,
                    10
                );
            }
        }
        return $keywordsPercentages;
    }

    /**
     * Calculates the percentage of keywords frequency.
     *
     * @param list<string> $keywords
     * @param int $minCount
     * @param int $limit
     * @return array<string, float>
     */
    protected function calculateKeywordsPercentage(array $keywords, int $minCount = 0, int $limit = 10): array
    {
        $keywords = array_count_values($keywords);
        arsort($keywords);
        $keywords = array_filter($keywords, static fn (int $count): bool => $count >= $minCount);
        $keywordsCount = array_sum($keywords);
        if ($keywordsCount === 0) {
            return [];
        }
        $percentages = [];
        foreach ($keywords as $keyword => $count) {
            $percentages[$keyword] = round($count / $keywordsCount * 100);
        }
        return array_slice($percentages, 0, $limit);
    }

    /**
     * Prepares keyword phrases from text's words.
     *
     * @param list<string> $words
     * @param int $maxPhraseWords
     * @return array<int, list<string>>
     */
    protected function getKeywords(array $words, int $maxPhraseWords): array
    {
        $count = count($words);
        $keywords = [];
        for ($i = 0; $i < $count; $i++) {
            for ($x = 1; $x <= $maxPhraseWords; $x++) {
                if ($i + $x <= $count) {
                    $phrase = [];
                    for ($y = 0; $y < $x; $y++) {
                        $phrase[] = $words[$i + $y];
                    }
                    $keywords[$x][] = implode(' ', $phrase);
                }
            }
        }
        return $keywords;
    }

    /**
     * Returns overused keywords based on max count specified.
     *
     * @param array<int, array<string, float>> $keywords
     * @param int $maxPercentage
     * @param int $maxPhraseWords
     * @return list<string>
     */
    protected function getOverusedKeywords(array $keywords, int $maxPercentage = 10, int $maxPhraseWords = 4): array
    {
        $overusedWords = [];
        for ($i = 1; $i <= $maxPhraseWords; $i++) {
            if (!isset($keywords[$i])) {
                continue;
            }
            foreach ($keywords[$i] as $keyword => $percentage) {
                $actualMaxPercentage = min($maxPercentage * $i, 100);
                if ($percentage > $actualMaxPercentage) {
                    $overusedWords[] = $keyword;
                }
            }
        }
        return $overusedWords;
    }

    /**
     * Normalizes arbitrary stop words input to a list of trimmed strings.
     *
     * @param mixed $stopWords
     * @return list<string>
     */
    protected function normalizeStopWords(mixed $stopWords): array
    {
        if (!is_array($stopWords)) {
            return [];
        }
        return array_values(array_map(
            static fn (mixed $word): string => is_scalar($word) ? trim((string) $word) : '',
            $stopWords
        ));
    }
}
