<?php

declare(strict_types=1);

namespace SeoAnalyzer\Metric;

use ReflectionException;
use SeoAnalyzer\Metric\File\RobotsMetric;
use SeoAnalyzer\Metric\File\SitemapMetric;
use SeoAnalyzer\Metric\Page\AltsMetric;
use SeoAnalyzer\Metric\Page\Content\RatioMetric;
use SeoAnalyzer\Metric\Page\Content\SizeMetric;
use SeoAnalyzer\Metric\Page\HeadersKeywordDensityMetric;
use SeoAnalyzer\Metric\Page\HeadersMetric;
use SeoAnalyzer\Metric\Page\Keyword\HeadersMetric as KeywordHeadersMetric;
use SeoAnalyzer\Metric\Page\KeywordDensityMetric;
use SeoAnalyzer\Metric\Page\KeywordMetric;
use SeoAnalyzer\Metric\Page\LoadTimeMetric;
use SeoAnalyzer\Metric\Page\MetaMetric;
use SeoAnalyzer\Metric\Page\RedirectMetric;
use SeoAnalyzer\Metric\Page\SSLMetric;
use SeoAnalyzer\Metric\Page\Url\LengthMetric;

class MetricFactory
{
    /**
     * Explicit metric key to class map. Keys are case-insensitive.
     *
     * @var array<string, class-string<AbstractMetric>>
     */
    private const METRICS = [
        'file.robots' => RobotsMetric::class,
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
        'page.ssl' => SSLMetric::class,
        'page.url.length' => LengthMetric::class,
    ];

    /**
     * @param string $key Metric key, e.g. "page.content.size"
     * @param mixed $inputData
     * @return AbstractMetric
     * @throws ReflectionException When the metric does not exist
     */
    public static function get(string $key, mixed $inputData = null): AbstractMetric
    {
        $class = self::METRICS[strtolower($key)] ?? null;
        if ($class === null) {
            throw new ReflectionException(sprintf('Metric "%s" does not exist.', $key));
        }
        return new $class($inputData);
    }
}
