<?php

/**
 * URL analyze example
 *
 * Executes full seo analyze of web page on specified URL.
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use SeoAnalyzer\Analyzer;
use SeoAnalyzer\HttpClient\Exception\HttpException;

try {
    $results = (new Analyzer())->analyzeUrl('https://example.com');
} catch (HttpException $e) {
    echo 'Error loading page: ' . $e->getMessage() . PHP_EOL;
}

print_r($results ?? []);
