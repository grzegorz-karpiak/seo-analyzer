<?php

declare(strict_types=1);

namespace Tests\TestCase;

use SeoAnalyzer\Metric\Page\Content\SizeMetric;
use SeoAnalyzer\Metric\RuleRegistry;
use SeoAnalyzer\Page;
use Tests\TestCase;

final class PageTest extends TestCase
{
    public function testConstructor(): void
    {
        $url = 'https://www.example.org';
        $html = '<html lang="en"><body><p>testing</p></body></html>';
        $clientMock = $this->getFetcherMock($html);
        $page = new Page($url, 'en_GB', $clientMock);

        self::assertSame($html, $page->content);
        self::assertSame($url, $page->url);
        self::assertSame('en_GB', $page->locale);
    }

    public function testConstructorSetsLocaleFromConfig(): void
    {
        $page = new Page(null, 'pl_PL');

        self::assertSame('pl_PL', $page->locale);
    }

    public function testGetMetricsPassWithUrl(): void
    {
        $html = '<html lang="en"><body><p>testing</p></body></html>';
        $clientMock = $this->getFetcherMock($html);
        $page = new Page(null, null, $clientMock);
        $page->url = 'http://www.example.org';

        self::assertNotEmpty($page->getMetrics());
    }

    public function testSetMetricsUsesTheInjectedRuleRegistry(): void
    {
        $registry = new RuleRegistry(['page.meta' => SizeMetric::class]);
        $html = '<html lang="en"><head><title>Example</title></head></html>';
        $page = new Page('https://www.example.org', [], $this->getFetcherMock($html), null, $registry);

        $metrics = $page->setMetrics(['meta']);

        self::assertInstanceOf(SizeMetric::class, $metrics['page_meta']);
    }
}
