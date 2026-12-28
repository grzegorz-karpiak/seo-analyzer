<?php

declare(strict_types=1);

namespace SeoAnalyzer\Metric\Page;

use SeoAnalyzer\Metric\AbstractMetric;

class LinksTextMetric extends AbstractMetric
{
    public string $description = 'Checks anchor link text quality and placeholder hrefs.';

    /**
     * @inheritdoc
     */
    public function analyze(): string
    {
        if ($this->value === self::NOT_APPLICABLE) {
            return $this->notApplicableInHtmlMode();
        }

        $links = is_array($this->value) ? $this->value : [];
        if ($links === []) {
            return 'yes';
        }

        $impact = 0;
        $messages = [];

        foreach ($links as $link) {
            $href = is_array($link) ? ($link['href'] ?? '') : '';
            $text = is_array($link) ? ($link['text'] ?? '') : '';
            $href = is_string($href) ? $href : '';
            $text = is_string($text) ? $text : '';

            if ($text === '') {
                $impact = max($impact, 2);
                $messages[] = 'Link without anchor text';
            }
            if ($href === '' || $href === '#') {
                $impact = max($impact, 1);
                $messages[] = 'Placeholder href';
            }
        }

        $this->impact = $impact;
        return $messages === [] ? 'yes' : implode('; ', $messages);
    }
}
