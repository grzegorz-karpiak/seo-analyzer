<?php

declare(strict_types=1);

namespace SeoAnalyzer\Parser;

interface ParserInterface
{
    /**
     * Sets html doc content to be parsed.
     *
     * @param string $html
     */
    public function setContent(string $html): void;

    /**
     * Returns document meta headers content.
     *
     * @return array<string, string>
     */
    public function getMeta(): array;

    /**
     * Returns document headers content.
     *
     * @return array<string, list<string>>
     */
    public function getHeaders(): array;

    /**
     * Returns page title content.
     *
     * @return string
     */
    public function getTitle(): string;

    /**
     * Returns alt attributes of img tags.
     *
     * Implementations may return extended data, e.g. a list of arrays
     * with the alt text and the image source.
     *
     * @return array<mixed>
     */
    public function getAlts(): array;

    /**
     * Returns plain text content without html tags.
     *
     * @return string
     */
    public function getText(): string;
}
