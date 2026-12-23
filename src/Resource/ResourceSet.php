<?php

declare(strict_types=1);

namespace SeoAnalyzer\Resource;

/**
 * Optional site resources fetched next to the analyzed document.
 *
 * A null entry means the resource was not fetched or could not be retrieved.
 */
final readonly class ResourceSet
{
    public function __construct(
        public ?string $robots = null,
        public ?string $sitemap = null,
    ) {
    }

    public function isEmpty(): bool
    {
        return $this->robots === null && $this->sitemap === null;
    }
}
