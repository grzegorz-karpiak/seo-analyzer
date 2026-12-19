<?php

declare(strict_types=1);

namespace SeoAnalyzer\Metric\Page;

class HeadersKeywordDensityMetric extends AbstractKeywordDensityMetric
{
    public string $description = 'Keyword density in page headers';

    /**
     * @inheritdoc
     */
    public function analyze(): string
    {
        $overusedWords = $this->getHeadersOverusedWords();
        if ($overusedWords !== []) {
            $this->impact = 4;
            $keywords = is_array($this->value) ? $this->value : [];
            $keywords['overused'] = $overusedWords;
            $this->value = $keywords;
            return 'There are some overused keywords in headers. You should consider limiting the use of those phrases';
        }
        return 'The keywords density in headers looks good';
    }

    /**
     * Get overused words from headers.
     *
     * @return list<string>
     */
    protected function getHeadersOverusedWords(): array
    {
        $headersKeywords = $this->getHeadersKeywords();
        $this->value = $headersKeywords;
        $overusedWords = [];
        foreach ($headersKeywords as $keywords) {
            $overusedWords = array_merge($overusedWords, $this->getOverusedKeywords($keywords, 35, 3));
        }
        return $overusedWords;
    }

    /**
     * Returns headers keywords.
     *
     * @param int $maxPhraseWords
     * @return array<string, array<int, array<string, float>>>
     */
    protected function getHeadersKeywords(int $maxPhraseWords = 3): array
    {
        $data = is_array($this->value) ? $this->value : [];
        $headers = is_array($data['headers'] ?? null) ? $data['headers'] : [];
        $stopWords = $this->normalizeStopWords($data['stop_words'] ?? []);
        $keywords = [];
        foreach ($headers as $header => $headersContent) {
            $headerText = is_array($headersContent)
                ? implode(' ', array_map(
                    static fn (mixed $header): string => is_scalar($header) ? (string) $header : '',
                    $headersContent
                ))
                : '';
            $keywords[(string) $header] = $this->analyseKeywords($headerText, $stopWords, $maxPhraseWords);
        }
        return $keywords;
    }
}
