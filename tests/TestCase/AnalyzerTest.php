<?php

declare(strict_types=1);

namespace Tests\TestCase;

use GuzzleHttp\Psr7\Response;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use SeoAnalyzer\Analyzer;
use SeoAnalyzer\HttpClient\ClientInterface;
use SeoAnalyzer\HttpClient\Exception\ErrorCode;
use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\HttpClient\FetchPolicy;
use SeoAnalyzer\Metric\AbstractMetric;
use SeoAnalyzer\Page;
use Tests\TestCase;

final class AnalyzerTest extends TestCase
{
    public function testAnalyzeUrlPass(): void
    {
        $clientMock = $this->getClientMock();
        $analyzer = new Analyzer(null, $clientMock);
        $results = $analyzer->analyzeUrl('http://www.example.org');

        self::assertCount(count($analyzer->getMetrics()), $results);
        self::assertStringContainsString('You should avoid redirects', $results['PageRedirect']['analysis']);
        $result = current($results);
        self::assertIsArray($result);
        self::assertArrayHasKey('analysis', $result);
        self::assertArrayHasKey('name', $result);
        self::assertArrayHasKey('description', $result);
        self::assertArrayHasKey('value', $result);
        self::assertArrayHasKey('negative_impact', $result);
    }

    public function testAnalyzeUrlPassWithKeywordTranslated(): void
    {
        $clientMock = $this->getClientMock();
        $analyzer = new Analyzer(null, $clientMock);
        $results = $analyzer->analyzeUrl('http://www.example.org', 'keyword', 'pl_PL');

        self::assertCount(count($analyzer->getMetrics()), $results);
        self::assertStringContainsString('Powinienieś unikać przekierowań', $results['PageRedirect']['analysis']);
    }

    public function testAnalyzeUrlWithKeywordPass(): void
    {
        $clientMock = $this->getClientMock();
        $analyzer = new Analyzer(null, $clientMock);
        $results = $analyzer->analyzeUrl('http://www.example.org', 'keyword');

        self::assertCount(count($analyzer->getMetrics()), $results);
        self::assertArrayHasKey('KeywordURL', $results);
        self::assertArrayHasKey('KeywordUrlPath', $results);
        self::assertArrayHasKey('KeywordTitle', $results);
        self::assertArrayHasKey('KeywordDescription', $results);
    }

    public function testAnalyzeUrlFailOnUnreachableUrl(): void
    {
        $clientMock = self::createStub(ClientInterface::class);
        $clientMock->method('get')->willThrowException(
            new HttpException('Connection failed', ErrorCode::HTTP_NETWORK_FAILURE)
        );

        $this->expectException(HttpException::class);
        (new Analyzer(null, $clientMock))->analyzeUrl('http://invalid-url');
    }

    public function testAnalyzeFilePass(): void
    {
        $clientMock = $this->getClientMock();
        $analyzer = new Analyzer(null, $clientMock);
        $results = $analyzer->analyzeFile(__DIR__ . '/../data/test.html');

        self::assertCount(count($analyzer->getMetrics()), $results);
        self::assertIsArray(current($results));
    }

    public function testAnalyzeFileFailOnMissingFile(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new Analyzer())->analyzeFile(__DIR__ . '/../data/not-existing.html');
    }

    public function testAnalyzeHtmlPass(): void
    {
        $clientMock = $this->getClientMock();
        $analyzer = new Analyzer(null, $clientMock);
        $htmlString = (string) file_get_contents(__DIR__ . '/../data/test.html');
        $results = $analyzer->analyzeHtml($htmlString);

        self::assertCount(count($analyzer->getMetrics()), $results);
        self::assertIsArray(current($results));
    }

    public function testAnalyzePass(): void
    {
        $page = new Page();
        $page->content = (string) file_get_contents(__DIR__ . '/../data/test.html');
        $analyzer = new Analyzer($page);
        $results = $analyzer->analyze();

        self::assertCount(count($analyzer->getMetrics()), $results);
        self::assertIsArray(current($results));
    }

    public function testAnalyzeFailOnNoPage(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new Analyzer())->analyze();
    }

    public function testAnalyzePassInEnglishAsDefault(): void
    {
        $page = new Page();
        $page->content = '<html lang="en"></html>';
        $results = (new Analyzer($page))->analyze();

        self::assertSame('The size of your page is ok', $results['PageContentSize']['analysis']);
    }

    public function testAnalyzePassInPolish(): void
    {
        $page = new Page();
        $page->content = '<html lang="en"></html>';
        $analyzer = new Analyzer($page);
        $analyzer->locale = 'pl_PL';
        $results = $analyzer->analyze();

        self::assertSame('Rozmiar strony jest w porządku', $results['PageContentSize']['analysis']);
    }

    public function testAnalyzePassOnEmptyPageContent(): void
    {
        $page = new Page();
        $page->content = '<html lang="en"></html>';
        $results = (new Analyzer($page))->analyze();

        self::assertIsArray(current($results));
    }

    public function testAnalyzePassOnInvalidHtml(): void
    {
        $page = new Page();
        $page->content = "<html lang='en'><body><dif>hrad>><r\"o<!dif? \'dfgdf'''';< html>";
        $results = (new Analyzer($page))->analyze();

        self::assertIsArray(current($results));
    }

    public function testGetMetricsPass(): void
    {
        $clientMock = $this->getClientMock();
        $page = new Page();
        $page->content = '<html lang="en"></html>';
        $analyzer = new Analyzer($page, $clientMock);

        foreach ($analyzer->getMetrics() as $metric) {
            self::assertInstanceOf(AbstractMetric::class, $metric);
        }
    }

    public function testAnalyzeUrlFetchesFilesWithARelaxedContentTypePolicy(): void
    {
        $requests = [];
        $clientMock = self::createStub(ClientInterface::class);
        $clientMock->method('get')->willReturnCallback(
            static function (string $url, array $options = []) use (&$requests): ResponseInterface {
                $requests[$url] = $options;
                return new Response(200, ['Content-Type' => 'text/html'], '<html lang="en"></html>');
            }
        );

        (new Analyzer(null, $clientMock))->analyzeUrl('http://www.example.org');

        $robots = $requests['http://www.example.org/robots.txt'] ?? null;
        self::assertIsArray($robots);
        $policy = $robots['fetch_policy'] ?? null;
        if (!$policy instanceof FetchPolicy) {
            self::fail('Expected the robots fetch to carry a FetchPolicy.');
        }
        self::assertSame(['text/plain', 'application/xml', 'text/xml'], $policy->allowedContentTypes);
        $pageOptions = $requests['http://www.example.org'] ?? [];
        self::assertArrayNotHasKey('fetch_policy', $pageOptions);
    }

    public function testAnalyzeUrlSurvivesRejectedFileFetches(): void
    {
        $clientMock = self::createStub(ClientInterface::class);
        $clientMock->method('get')->willReturnCallback(
            static function (string $url): ResponseInterface {
                if (str_ends_with($url, 'robots.txt') || str_ends_with($url, 'sitemap.xml')) {
                    throw new HttpException('Unsupported content type', ErrorCode::HTTP_UNSUPPORTED_CONTENT_TYPE);
                }
                return new Response(200, ['Content-Type' => 'text/html'], '<html lang="en"></html>');
            }
        );

        $analyzer = new Analyzer(null, $clientMock);
        $results = $analyzer->analyzeUrl('http://www.example.org');

        self::assertCount(count($analyzer->getMetrics()), $results);
    }

    public function testAnalyzeHtmlPassOnEmptyHtml(): void
    {
        $clientMock = self::createMock(ClientInterface::class);
        $clientMock->expects(self::never())->method('get');
        $results = (new Analyzer(null, $clientMock))->analyzeHtml('');

        self::assertArrayHasKey('PageContentSize', $results);
        self::assertSame(10, $results['PageContentSize']['negative_impact']);
    }

    public function testAnalyzeFilePassOnEmptyFile(): void
    {
        $filename = tempnam(sys_get_temp_dir(), 'seo-analyzer-empty-');
        if ($filename === false) {
            self::fail('Could not create a temporary file.');
        }
        try {
            $clientMock = self::createMock(ClientInterface::class);
            $clientMock->expects(self::never())->method('get');
            $results = (new Analyzer(null, $clientMock))->analyzeFile($filename);

            self::assertArrayHasKey('PageContentSize', $results);
            self::assertSame(10, $results['PageContentSize']['negative_impact']);
        } finally {
            if (is_file($filename)) {
                unlink($filename);
            }
        }
    }

    public function testAnalyzeRebuildsMetricsForEveryAnalysis(): void
    {
        $analyzer = new Analyzer(null, $this->getClientMock());
        $bigHtml = '<html lang="en"><body>' . str_repeat('<p>Some text</p>', 3000) . '</body></html>';

        $bigResults = $analyzer->analyzeHtml($bigHtml);
        self::assertSame(1, $bigResults['PageContentSize']['negative_impact']);

        $smallResults = $analyzer->analyzeHtml('<html lang="en"><body><p>Small page</p></body></html>');
        self::assertSame(0, $smallResults['PageContentSize']['negative_impact']);
    }

    public function testAnalyzeUrlDropsKeywordMetricsWhenKeywordIsRemoved(): void
    {
        $analyzer = new Analyzer(null, $this->getClientMock());

        $withKeyword = $analyzer->analyzeUrl('http://www.example.org', 'keyword');
        self::assertArrayHasKey('KeywordTitle', $withKeyword);

        $withoutKeyword = $analyzer->analyzeUrl('http://www.example.org');
        self::assertArrayNotHasKey('KeywordTitle', $withoutKeyword);
    }
}
