<?php

/**
 * URL analyze example
 *
 * Executes seo analyze of a web page with custom stop words.
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use SeoAnalyzer\Analyzer;
use SeoAnalyzer\Factor;
use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\Page;

try {
    $page = new Page('https://example.com', 'pl_PL');
    $page->stopWords = ['nie', 'jak', 'tak', 'jest', 'kiedy', 'tym'];
    $analyzer = new Analyzer($page);
    $analyzer->metrics = $page->setMetrics([[Factor::DENSITY_PAGE => 'keywordDensity']]);
    $results = $analyzer->analyze();
} catch (HttpException $e) {
    echo 'Error loading page: ' . $e->getMessage() . PHP_EOL;
}

print_r($results ?? []);
