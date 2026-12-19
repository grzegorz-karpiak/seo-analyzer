<?php

declare(strict_types=1);

namespace SeoAnalyzer\Examples;

use SeoAnalyzer\Parser\Parser;

/**
 * Example parser returning extended data for image alt attributes.
 */
final class CustomParser extends Parser
{
    /**
     * @inheritDoc
     * @return list<string>
     */
    public function getAlts(): array
    {
        return array_map(
            static fn (array $alt): string => $alt['alt'],
            $this->getAltsWithSources()
        );
    }

    /**
     * Returns alt texts together with image sources.
     *
     * @return list<array{alt: string, src: string}>
     */
    public function getAltsWithSources(): array
    {
        $alts = [];
        foreach ($this->getDomElements('img') as $img) {
            $alts[] = [
                'alt' => trim($img->getAttribute('alt')),
                'src' => trim($img->getAttribute('src')),
            ];
        }
        return $alts;
    }
}
