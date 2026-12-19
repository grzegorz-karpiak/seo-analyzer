# SEO Analyzer

[![CI](https://github.com/grzegorz-karpiak/seo-analyzer/actions/workflows/ci.yml/badge.svg)](https://github.com/grzegorz-karpiak/seo-analyzer/actions/workflows/ci.yml)
[![StyleCI](https://styleci.io/repos/161350613/shield?branch=master)](https://styleci.io/repos/161350613)
[![Packagist](https://img.shields.io/packagist/v/grgk/seo-analyzer.svg)](https://packagist.org/packages/grgk/seo-analyzer)
[![PHP](https://img.shields.io/packagist/php-v/grgk/seo-analyzer.svg)](https://packagist.org/packages/grgk/seo-analyzer)
[![License](https://img.shields.io/packagist/l/grgk/seo-analyzer.svg)](https://opensource.org/licenses/MIT)

PHP library that checks several SEO metrics of a website and suggests improvements:
HTTPS, redirects, page size and load time, URL length, meta tags, header structure,
keyword density, image alt attributes, `robots.txt` and `sitemap.xml`.

Works as a library and as a CLI tool.

## Requirements

- PHP 8.2 or higher
- `ext-dom`, `ext-libxml`, `ext-mbstring`

## Installation

```bash
composer require grgk/seo-analyzer
```

## Quick start

```php
<?php

use SeoAnalyzer\Analyzer;

$results = (new Analyzer())->analyzeUrl('https://example.com');

foreach ($results as $name => $result) {
    printf("[%d] %s: %s\n", $result['negative_impact'], $name, $result['analysis']);
}
```

Each result is an array with the following keys:

| Key               | Type     | Description                                  |
|-------------------|----------|----------------------------------------------|
| `name`            | `string` | Metric name, e.g. `PageMeta`                  |
| `description`     | `string` | What the metric checks (translated)           |
| `analysis`        | `string` | Result message with a suggestion (translated) |
| `value`           | `mixed`  | Raw value the metric was computed from        |
| `negative_impact` | `int`    | Negative impact on SEO, from 0 (none) to 10   |

You can also analyze HTML directly - from a string or a file:

```php
$analyzer = new Analyzer();
$results = $analyzer->analyzeHtml('<html><head><title>My page</title></head></html>');
$results = $analyzer->analyzeFile(__DIR__ . '/page.html');
```

For a keyword analysis, pass the phrase as the second argument:

```php
$results = (new Analyzer())->analyzeUrl('https://example.com', 'example keyword');
```

## CLI

Analyze a page from the terminal:

```bash
# Human readable table
vendor/bin/seo-analyzer analyze https://example.com

# Machine readable JSON, with a Polish locale and a keyword phrase
vendor/bin/seo-analyzer analyze https://example.com --keyword="php seo" --locale=pl_PL --format=json

# Fail with a non-zero exit code when any metric has impact >= 5 (useful in CI)
vendor/bin/seo-analyzer analyze https://example.com --fail-on-impact=5

# Analyze a local HTML file
vendor/bin/seo-analyzer analyze-file examples/data/example.html
```

Available options: `--locale/-l`, `--format/-f` (`table` or `json`),
`--fail-on-impact`, and `--keyword/-k` for the `analyze` command.

## Available metrics

Results are keyed by metric name. With the default configuration:

| Metric name | Description |
|-------------|-------------|
| `PageSSL` | Checks for SSL encryption |
| `PageRedirect` | Checks URL for redirects |
| `PageContentSize` | Analyzes page size |
| `PageContentRatio` | Analyzes the text-to-code ratio |
| `PageLoadTime` | Analyzes page load time |
| `PageUrlLength` | Analyzes URL length |
| `PageMeta` | Analyzes page meta tags |
| `PageHeaders` | Analyzes page HTML headers |
| `PageKeywordDensity` | Analyzes keyword density in page content (only when a keyword is given) |
| `PageHeadersKeywordDensity` | Analyzes keyword density in HTML headers of the page (only when a keyword is given) |
| `PageAlts` | Analyzes image alt attributes |
| `PageKeywordHeaders` | Checks the keyword in HTML headers (only when a keyword is given) |
| `KeywordURL`, `KeywordUrlPath`, `KeywordTitle`, `KeywordDescription` | Checks the keyword in URL, path, title and description (only when a keyword is given) |
| `FileRobots` | Analyzes the `robots.txt` file |
| `FileSitemap` | Analyzes the `sitemap.xml` file |

When a keyword phrase is passed to `analyzeUrl()`, the content keyword-density metric is reported as `KeywordDensityKeyword`.

You can run only selected metrics:

```php
use SeoAnalyzer\Analyzer;
use SeoAnalyzer\Factor;
use SeoAnalyzer\Page;

$page = new Page('https://example.com');
$analyzer = new Analyzer($page);
$analyzer->metrics = $page->setMetrics([Factor::SSL, [Factor::DENSITY_PAGE => 'keywordDensity']]);
$results = $analyzer->analyze();
```

## Configuration

- **Custom stop words** for keyword density: `$page->stopWords = ['word1', 'word2'];`
- **Custom parser**: extend `SeoAnalyzer\Parser\Parser` or implement
  `SeoAnalyzer\Parser\ParserInterface`, then assign it to `Page::$parser` or pass it
  to the `Page` constructor (see `examples/CustomParser.php`).
- **Custom HTTP client**: implement `SeoAnalyzer\HttpClient\ClientInterface` and pass it
  to `Analyzer` or `Page`.
- **Cache directory**: set the `SEO_ANALYZER_CACHE_DIR` environment variable
  (defaults to the `seo-analyzer` subdirectory of the system temp directory).
  The cache is PSR-16 based.

## Translations

Messages are translated by locale. The bundled translations are `en_GB` (default) and `pl_PL`:

```php
$results = (new Analyzer())->analyzeUrl('https://example.com', null, 'pl_PL');
```

You can add more translations by adding `locale/<locale>.yml` files. Check
`examples/analyze_url_with_keyword_translated.php` for a working example.

## Development

```bash
composer install
composer test        # PHPUnit
composer stan        # PHPStan (max level)
composer cs-check    # PHP-CS-Fixer (dry run)
composer check       # all of the above
```

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Security reports: see [SECURITY.md](SECURITY.md).

## License

MIT - see [LICENSE](LICENSE).
