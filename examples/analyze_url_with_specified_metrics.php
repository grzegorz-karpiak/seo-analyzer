<?php

/**
 * URL analyze example
 *
 * Executes seo analyze of a web page with only specified metrics.
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use SeoAnalyzer\AnalysisContext;
use SeoAnalyzer\Analyzer;
use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\Page;

try {
    $context = AnalysisContext::fromUrl('https://example.com');
    $analyzer = new Analyzer();
    $report = $analyzer->analyze($context);
    print_r($report->toArray());
} catch (HttpException $e) {
    echo 'Error loading page: ' . $e->getMessage() . PHP_EOL;
}
