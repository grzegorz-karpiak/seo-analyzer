<?php

declare(strict_types=1);

namespace SeoAnalyzer\Metric;

/**
 * Stable rule IDs exposed in reports, mapped from the legacy metric names.
 *
 * The catalog contract lives in specification/rules.json; RuleCatalogTest
 * keeps both representations in sync.
 */
final class RuleCatalog
{
    /**
     * Legacy metric name => stable rule ID (D-017).
     *
     * @var array<string, string>
     */
    private const LEGACY_TO_ID = [
        'FileRobots' => 'resources.robots',
        'FileSitemap' => 'resources.sitemap',
        'KeywordDensityKeyword' => 'keyword.density.focus',
        'KeywordDescription' => 'keyword.description',
        'KeywordTitle' => 'keyword.title',
        'KeywordURL' => 'keyword.url',
        'KeywordUrlPath' => 'keyword.url_path',
        'PageAlts' => 'images.alt',
        'PageCanonical' => 'meta.canonical',
        'PageCanonicalOrigin' => 'meta.canonical.cross_origin',
        'PageContentRatio' => 'content.ratio',
        'PageContentSize' => 'content.size',
        'PageHeaders' => 'structure.headings',
        'PageHeadersKeywordDensity' => 'keyword.headings.density',
        'PageKeywordDensity' => 'keyword.density',
        'PageKeywordHeaders' => 'keyword.headings',
        'PageLanguage' => 'structure.language',
        'PageLinksInternal' => 'links.internal',
        'PageLinksText' => 'links.text',
        'PageLoadTime' => 'page.load_time',
        'PageMeta' => 'meta.tags',
        'PageRedirect' => 'http.redirect',
        'PageRobots' => 'meta.robots',
        'PageSSL' => 'http.ssl',
        'PageUrlLength' => 'url.length',
        'PageXRobotsTag' => 'http.x_robots_tag',
    ];

    /**
     * Returns the stable rule ID for a legacy metric name.
     *
     * Unknown names (for example a consumer-registered rule) are returned
     * unchanged so custom rules keep their own identity.
     */
    public static function idFor(string $legacyName): string
    {
        return self::LEGACY_TO_ID[$legacyName] ?? $legacyName;
    }

    /**
     * @return array<string, string> Legacy metric name => stable rule ID.
     */
    public static function legacyToId(): array
    {
        return self::LEGACY_TO_ID;
    }
}
