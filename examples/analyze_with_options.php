<?php

/**
 * Analysis options example
 *
 * Enables the opt-in robots.txt/sitemap.xml analysis (off by default, D-007)
 * and replaces a built-in rule through RuleRegistry.
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use SeoAnalyzer\AnalysisOptions;
use SeoAnalyzer\Analyzer;
use SeoAnalyzer\Factor;
use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\Metric\AbstractMetric;
use SeoAnalyzer\Metric\RuleRegistry;

/**
 * Title-only replacement for the built-in meta metric.
 */
final class TitleOnlyMetric extends AbstractMetric
{
    public string $name = 'page.meta';

    public string $description = 'Checks the page title only, for sites without meta descriptions.';

    public function analyze(): string
    {
        $value = is_array($this->value) ? $this->value : [];
        $title = $value[Factor::TITLE] ?? null;
        $title = is_string($title) ? $title : '';
        if ($title === '') {
            $this->impact = 8;
            return 'Missing page title. Add a title between 10 and 60 characters.';
        }
        if (mb_strlen($title) < 10 || mb_strlen($title) > 60) {
            $this->impact = 5;
            return 'The page title length should be between 10 and 60 characters.';
        }
        return 'The page title looks good.';
    }
}

try {
    $registry = (new RuleRegistry())->register('page.meta', TitleOnlyMetric::class);
    $analyzer = new Analyzer(ruleRegistry: $registry);
    $report = $analyzer->analyzeUrl(
        'https://example.com',
        options: new AnalysisOptions(fetchResources: true),
    );
    print_r($report->toArray());
} catch (HttpException $e) {
    echo 'Error loading page: ' . $e->getMessage() . PHP_EOL;
}
