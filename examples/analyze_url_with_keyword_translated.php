<?php

/**
 * Web page analyze example
 *
 * Executes web page full seo analyze with a keyword and Polish translations.
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use SeoAnalyzer\Analyzer;
use SeoAnalyzer\HttpClient\Exception\HttpException;

try {
    $results = (new Analyzer())->analyzeUrl('https://example.com', 'example', 'pl_PL');
} catch (HttpException $e) {
    echo 'Error loading page: ' . $e->getMessage() . PHP_EOL;
}

print_r($results ?? []);
