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
- `ext-dom`, `ext-libxml`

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

Available options: `--keyword/-k`, `--locale/-l`, `--format/-f` (`table` or `json`),
`--fail-on-impact`.

## Available metrics

| Metric key       | Description                                              |
|------------------|----------------------------------------------------------|
| `SSL`            | Checks for SSL encryption                                |
| `redirect`       | Checks URL for redirects                                 |
| `content.size`   | Analyzes page size                                       |
| `loadTime`       | Analyzes page load time                                  |
| `url.length`     | Analyzes URL length                                      |
| `meta`           | Analyzes page meta tags                                  |
| `headers`        | Analyzes page HTML headers                               |
| `keywordDensity` | Analyzes keyword density in page content                 |
| `headersKeywordDensity` | Analyzes keyword density in HTML headers of the page |
| `alts`           | Analyzes image alt attributes                            |
| `keyword`        | Checks the keyword in URL, path, title and description    |
| `keyword.headers`| Checks the keyword in HTML headers                       |
| `file.robots`    | Analyzes the `robots.txt` file                            |
| `file.sitemap`   | Analyzes the `sitemap.xml` file                          |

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
- **Custom parser**: implement `SeoAnalyzer\Parser\ParserInterface` and pass it to `Page`
  (see `examples/CustomParser.php`).
- **Custom HTTP client**: implement `SeoAnalyzer\HttpClient\ClientInterface` and pass it
  to `Analyzer` or `Page`.
- **Cache directory**: set the `SEO_ANALYZER_CACHE_DIR` environment variable
  (defaults to the system temp directory). The cache is PSR-16 based.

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
