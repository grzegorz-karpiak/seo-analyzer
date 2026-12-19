<?php

declare(strict_types=1);

namespace Tests\TestCase;

use SeoAnalyzer\Page;
use Tests\TestCase;

final class PageTest extends TestCase
{
    public function testConstructor(): void
    {
        $url = 'https://www.example.org';
        $html = '<html lang="en"><body><p>testing</p></body></html>';
        $clientMock = $this->getClientMock($html);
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
        $clientMock = $this->getClientMock($html);
        $page = new Page(null, null, $clientMock);
        $page->url = 'http://www.example.org';

        self::assertNotEmpty($page->getMetrics());
    }
}
