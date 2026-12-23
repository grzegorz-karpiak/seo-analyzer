<?php

/**
 * URL analyze example
 *
 * Executes seo analyze of a web page with custom stop words.
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use SeoAnalyzer\AnalysisContext;
use SeoAnalyzer\Analyzer;
use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\Page;

try {
    $context = AnalysisContext::fromUrl('https://example.com', 'pl_PL');
    $analyzer = new Analyzer();
    $report = $analyzer->analyze($context);
    print_r($report->toArray());
} catch (HttpException $e) {
    echo 'Error loading page: ' . $e->getMessage() . PHP_EOL;
}
