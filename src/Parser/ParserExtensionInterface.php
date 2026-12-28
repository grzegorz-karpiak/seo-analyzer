<?php

declare(strict_types=1);

namespace SeoAnalyzer\Parser;

/**
 * Optional parser extensions beyond the core ParserInterface.
 *
 * Consumer parsers that cannot provide extension data should not implement
 * this interface; Page then reports the extension factors as not_applicable
 * instead of throwing.
 */
interface ParserExtensionInterface
{
    /**
     * Returns the canonical link URL, if any.
     *
     * @return string|null Canonical URL, or null when no canonical link exists.
     */
    public function getCanonical(): ?string;

    /**
     * Returns X-Robots-Tag style directives found in meta robots tags.
     *
     * @return list<string> Canonical directive tokens such as "noindex", "nofollow".
     */
    public function getRobotsDirectives(): array;

    /**
     * Returns the document language declared in the html lang attribute.
     *
     * @return string|null Language tag such as "en" or "pl-PL", or null.
     */
    public function getLanguage(): ?string;

    /**
     * Returns anchor href values found in the document.
     *
     * @return list<array{href: string, text: string}> Links with href and anchor text.
     */
    public function getLinks(): array;
}
