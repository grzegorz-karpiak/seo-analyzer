<?php

declare(strict_types=1);
/**
 * File analyze example
 *
 * Executes file seo analyze on local html file using a custom parser.
 */

require_once(__DIR__ . '/../vendor/autoload.php');

use SeoAnalyzer\AnalysisContext;
use SeoAnalyzer\Analyzer;
use SeoAnalyzer\Examples\CustomParser;
use SeoAnalyzer\Page;

$page = new Page();
$page->content = (string) file_get_contents(__DIR__ . '/data/example.html');
$page->parser = new CustomParser();

$context = AnalysisContext::fromFile(__DIR__ . '/data/example.html');
$analyzer = new Analyzer();
$report = $analyzer->analyze($context);

print_r($report->toArray());
