<?php

declare(strict_types=1);

namespace SeoAnalyzer\Metric;

use InvalidArgumentException;
use ReflectionException;
use SeoAnalyzer\Metric\File\RobotsMetric as FileRobotsMetric;
use SeoAnalyzer\Metric\File\SitemapMetric;
use SeoAnalyzer\Metric\Page\AltsMetric;
use SeoAnalyzer\Metric\Page\CanonicalMetric;
use SeoAnalyzer\Metric\Page\CanonicalOriginMetric;
use SeoAnalyzer\Metric\Page\Content\RatioMetric;
use SeoAnalyzer\Metric\Page\Content\SizeMetric;
use SeoAnalyzer\Metric\Page\HeadersKeywordDensityMetric;
use SeoAnalyzer\Metric\Page\HeadersMetric;
use SeoAnalyzer\Metric\Page\Keyword\HeadersMetric as KeywordHeadersMetric;
use SeoAnalyzer\Metric\Page\KeywordDensityMetric;
use SeoAnalyzer\Metric\Page\KeywordMetric;
use SeoAnalyzer\Metric\Page\LanguageMetric;
use SeoAnalyzer\Metric\Page\LinksInternalMetric;
use SeoAnalyzer\Metric\Page\LinksTextMetric;
use SeoAnalyzer\Metric\Page\LoadTimeMetric;
use SeoAnalyzer\Metric\Page\MetaMetric;
use SeoAnalyzer\Metric\Page\RedirectMetric;
use SeoAnalyzer\Metric\Page\RobotsMetric;
use SeoAnalyzer\Metric\Page\SSLMetric;
use SeoAnalyzer\Metric\Page\Url\LengthMetric;
use SeoAnalyzer\Metric\Page\XRobotsTagMetric;

class MetricFactory
{
    /**
     * Explicit metric key to class map. Keys are case-insensitive.
     *
     * @var array<string, class-string<AbstractMetric>>
     */
    private const METRICS = [
        'file.robots' => FileRobotsMetric::class,
        'file.sitemap' => SitemapMetric::class,
        'page.alts' => AltsMetric::class,
        'page.content.ratio' => RatioMetric::class,
        'page.content.size' => SizeMetric::class,
        'page.headers' => HeadersMetric::class,
        'page.headerskeyworddensity' => HeadersKeywordDensityMetric::class,
        'page.keyword' => KeywordMetric::class,
        'page.keyword.headers' => KeywordHeadersMetric::class,
        'page.keyworddensity' => KeywordDensityMetric::class,
        'page.loadtime' => LoadTimeMetric::class,
        'page.meta' => MetaMetric::class,
        'page.redirect' => RedirectMetric::class,
        'page.robots' => RobotsMetric::class,
        'page.ssl' => SSLMetric::class,
        'page.url.length' => LengthMetric::class,
        'page.canonical' => CanonicalMetric::class,
        'page.canonicalorigin' => CanonicalOriginMetric::class,
        'page.language' => LanguageMetric::class,
        'page.links.internal' => LinksInternalMetric::class,
        'page.links.text' => LinksTextMetric::class,
        'page.x_robots_tag' => XRobotsTagMetric::class,
    ];

    /**
     * @return array<string, class-string<AbstractMetric>> The built-in rule map.
     */
    public static function defaults(): array
    {
        return self::METRICS;
    }

    /**
     * @param string $key Metric key, e.g. "page.content.size"
     * @param mixed $inputData
     * @return AbstractMetric
     * @throws ReflectionException When the metric does not exist
     */
    public static function get(string $key, mixed $inputData = null): AbstractMetric
    {
        try {
            return (new RuleRegistry())->create($key, $inputData);
        } catch (InvalidArgumentException $e) {
            // Keep the legacy exception type for the static factory.
            throw new ReflectionException($e->getMessage(), 0, $e);
        }
    }
}
