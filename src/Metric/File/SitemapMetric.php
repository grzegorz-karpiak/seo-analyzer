<?php

declare(strict_types=1);

namespace SeoAnalyzer\Metric\File;

use SeoAnalyzer\Metric\AbstractMetric;

class SitemapMetric extends AbstractMetric
{
    public string $description = 'Does the site use a site map file "sitemap.xml"?';

    /**
     * @inheritdoc
     */
    public function analyze(): string
    {
        $content = is_scalar($this->value) ? (string) $this->value : '';
        if ($content === '') {
            $this->impact = 1;
            return 'You should consider adding a sitemap.xml file, as this could help with indexing';
        }
        return 'yes';
    }
}
