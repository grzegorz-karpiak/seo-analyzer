<?php

/**
 * HTML string analyze example
 *
 * Executes seo analyze on an HTML string.
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use SeoAnalyzer\Analyzer;

$htmlString = file_get_contents(__DIR__ . '/data/example.html');
$results = (new Analyzer())->analyzeHtml((string) $htmlString);

print_r($results);
