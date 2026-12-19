<?php

declare(strict_types=1);
/**
 * File analyze example
 *
 * Executes file seo analyze on local html file using a custom parser.
 */

require_once(__DIR__ . '/../vendor/autoload.php');

use SeoAnalyzer\Analyzer;
use SeoAnalyzer\Examples\CustomParser;
use SeoAnalyzer\Factor;
use SeoAnalyzer\Page;

$page = new Page();
$page->content = (string) file_get_contents(__DIR__ . '/data/example.html');
$page->parser = new CustomParser();

$analyzer = new Analyzer($page);
$analyzer->metrics = $page->setMetrics([Factor::ALTS]);

print_r($analyzer->analyze());
