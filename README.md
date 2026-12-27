# SEO Analyzer

[![CI](https://github.com/grzegorz-karpiak/seo-analyzer/actions/workflows/ci.yml/badge.svg)](https://github.com/grzegorz-karpiak/seo-analyzer/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/grgk/seo-analyzer.svg)](https://packagist.org/packages/grgk/seo-analyzer)
[![PHP](https://img.shields.io/packagist/php-v/grgk/seo-analyzer.svg)](https://packagist.org/packages/grgk/seo-analyzer)
[![License](https://img.shields.io/packagist/l/grgk/seo-analyzer.svg)](https://opensource.org/licenses/MIT)

PHP library that checks several SEO metrics of a website and suggests improvements:
HTTPS, redirects, page size and load time, URL length, meta tags, header structure,
keyword density, image alt attributes, `robots.txt` and `sitemap.xml`.

Works as a library and as a CLI tool.

## Requirements

- PHP 8.4.1 or higher
- `ext-dom`, `ext-libxml`, `ext-mbstring`
- For analyzing URLs: a cURL-based HTTP handler (the default when `ext-curl`
  is installed). A handler that cannot pin the validated destination address
  fails closed with `http.destination_denied`.

## Installation

```bash
composer require grgk/seo-analyzer
```

## Quick start

```php
<?php

use SeoAnalyzer\Analyzer;

$report = (new Analyzer())->analyzeUrl('https://example.com');

foreach ($report->findings as $finding) {
    printf("[%s] %s: %s\n", $finding->severity->value, $finding->ruleId, $finding->message);
}
```

The analysis returns a `SeoAnalyzer\Report` value object:

| Property | Type | Description |
|----------|------|-------------|
| `specificationVersion` | `string` | Version of the contract in `specification/` |
| `target` | `array` | Requested/final URL and input source (`url`/`html`) |
| `response` | `array|null` | HTTP status, headers and redirect chain (URL mode only) |
| `summary` | `array` | Counts per rule status |
| `rules` | `RuleResult[]` | One result per executed rule (`ruleId`, `status`) |
| `findings` | `Finding[]` | Issues from failed rules (`ruleId`, `code`, `severity`, `message`, `recommendation`, `evidence`) |
| `durationMs` | `int` | Analysis duration |

`$report->toArray()` and `$report->toJson()` return the machine-readable form,
which validates against `specification/report.schema.json`.

You can also analyze HTML directly - from a string or a file:

```php
$analyzer = new Analyzer();
$report = $analyzer->analyzeHtml('<html><head><title>My page</title></head></html>');
$report = $analyzer->analyzeFile(__DIR__ . '/page.html');
```

For a keyword analysis, pass the phrase as the second argument:

```php
$report = (new Analyzer())->analyzeUrl('https://example.com', 'example keyword');
```

## CLI

Analyze a page from the terminal:

```bash
# Human readable table
vendor/bin/seo-analyzer analyze https://example.com

# Machine readable JSON, with a Polish locale and a keyword phrase
vendor/bin/seo-analyzer analyze https://example.com --keyword="php seo" --locale=pl_PL --format=json

# Fail with a non-zero exit code when any finding has at least this severity (useful in CI)
vendor/bin/seo-analyzer analyze https://example.com --fail-on-impact=warning

# Analyze a local HTML file
vendor/bin/seo-analyzer analyze-file examples/data/example.html
```

Available options: `--locale/-l`, `--format/-f` (`table` or `json`),
`--fail-on-impact` (`info`, `warning` or `error`), `--resources` (analyze only,
robots.txt/sitemap.xml) and `--keyword/-k` for the `analyze` command.

## Rules

Every rule has a stable dot-separated ID. The full catalog with categories,
possible severities and limitations lives in [`specification/rules.json`](specification/rules.json)
(human-readable: [`specification/rules.md`](specification/rules.md)). With the
default configuration:

| Rule ID | Legacy metric | Checks |
|---------|---------------|--------|
| `http.ssl` | `PageSSL` | SSL encryption |
| `http.redirect` | `PageRedirect` | URL redirects |
| `url.length` | `PageUrlLength` | URL length |
| `page.load_time` | `PageLoadTime` | Page load time |
| `meta.tags` | `PageMeta` | Title and description meta tags |
| `meta.canonical` | `PageCanonical` | Canonical link presence, validity and self-reference |
| `meta.canonical.cross_origin` | `PageCanonicalOrigin` | Canonical link on another origin |
| `meta.robots` | `PageRobots` | Meta robots directives |
| `structure.headings` | `PageHeaders` | HTML heading structure |
| `structure.language` | `PageLanguage` | Document language declaration |
| `content.size` | `PageContentSize` | Page size |
| `content.ratio` | `PageContentRatio` | Text-to-code ratio |
| `links.internal` | `PageLinksInternal` | Presence of internal links |
| `links.text` | `PageLinksText` | Anchor text quality and placeholder hrefs |
| `images.alt` | `PageAlts` | Image alt attributes |
| `keyword.density` | `PageKeywordDensity` | Keyword density in content (without a focus keyword) |
| `keyword.density.focus` | `KeywordDensityKeyword` | Focus keyword density (with a focus keyword) |
| `keyword.headings.density` | `PageHeadersKeywordDensity` | Keyword density in headings (with a focus keyword) |
| `keyword.url` | `KeywordURL` | Focus keyword in the host |
| `keyword.url_path` | `KeywordUrlPath` | Focus keyword in the path |
| `keyword.title` | `KeywordTitle` | Focus keyword in the title |
| `keyword.description` | `KeywordDescription` | Focus keyword in the description |
| `keyword.headings` | `PageKeywordHeaders` | Focus keyword in H1/H2 |
| `resources.robots` | `FileRobots` | `robots.txt` (only with `--resources`) |
| `resources.sitemap` | `FileSitemap` | `sitemap.xml` (only with `--resources`) |
| `http.x_robots_tag` | `PageXRobotsTag` | X-Robots-Tag HTTP header |

Keyword rules only run when a focus keyword is supplied; resource rules only
when resource fetching is enabled.

Register custom or replacement rules through the registry:

```php
use SeoAnalyzer\Analyzer;
use SeoAnalyzer\Metric\RuleRegistry;

$registry = (new RuleRegistry())->register('page.meta', MyMetaMetric::class);
$analyzer = new Analyzer(null, $registry);
```

## Configuration

- **Custom stop words** for keyword density: `$page->stopWords = ['word1', 'word2'];`
- **Custom parser**: extend `SeoAnalyzer\Parser\Parser` or implement
  `SeoAnalyzer\Parser\ParserInterface`, then assign it to `Page::$parser` or pass it
  to the `Page` constructor (see `examples/CustomParser.php`).
- **Custom transport**: implement `SeoAnalyzer\HttpClient\FetcherInterface` and pass it
  to `Analyzer` or `Page` (see `examples/custom_fetcher.php`). The built-in
  `SeoAnalyzer\HttpClient\Client` is the default.
- **Cache directory**: set the `SEO_ANALYZER_CACHE_DIR` environment variable
  (defaults to the `seo-analyzer` subdirectory of the system temp directory).
  The cache is PSR-16 based.

## URL fetching and security

When analyzing a URL, the HTTP client is hardened by default (see
[SECURITY.md](SECURITY.md) for the security model and reporting process):

| Limit | Default |
|-------|---------|
| Schemes | `http`, `https` only; no credentials in the URL |
| Destination | validated at connection time and pinned (no loopback, private, link-local, multicast, reserved, documentation or metadata addresses) |
| Redirects | max 5, every hop re-validated |
| Connect / total timeout | 5 s / 10 s |
| Response body | 2 MiB, enforced while streaming (after decompression) |
| Content types | `text/html`, `application/xhtml+xml` (robots.txt/sitemap.xml: `text/plain`, `application/xml`, `text/xml`) |

The defaults live in `SeoAnalyzer\HttpClient\FetchPolicy`. Pass your own policy
to `Client`, or per request through the `fetch_policy` option of
`FetcherInterface::fetch()`:

```php
use SeoAnalyzer\HttpClient\Client;
use SeoAnalyzer\HttpClient\FetchPolicy;

$client = new Client(fetchPolicy: new FetchPolicy(
    maxRedirects: 3,
    totalTimeout: 5.0,
    maxBodyBytes: 1048576,
));
```

Callers can only tighten the limits, never raise them: the total `timeout`
request option is capped by the policy and the connect timeout always comes
from it. Ambient `http_proxy`/`https_proxy` settings are ignored - the client
sends an empty `proxy` option so libcurl cannot resolve the destination outside
the validated, pinned address; a proxy is not supported. A custom handler must
be able to pin the validated address; otherwise the request fails closed.
`FetchPolicy::$allowedPrivateHosts` is for tests only - never set it in
production.

Non-success responses raise an exception instead of being returned silently.

### Error codes

Failures carry a stable, machine-readable code
(`ErrorCodeAwareInterface::errorCode()`, e.g. `$e->errorCode()->value`).
`Exception::getCode()` stays an integer and is **not** the error code. The codes
are public API: new ones may be added, existing ones are never renamed.

```php
use SeoAnalyzer\Analyzer;
use SeoAnalyzer\HttpClient\ErrorCodeAwareInterface;

try {
    $results = (new Analyzer())->analyzeUrl('https://example.com');
} catch (ErrorCodeAwareInterface $e) {
    $code = $e->errorCode()->value; // e.g. "http.destination_denied"
    // Match on $code, not on the message: messages may change or be localized.
}
```

| Code | Meaning |
|------|---------|
| `input.invalid_url` | URL is missing, relative or malformed |
| `input.scheme_not_allowed` | Scheme other than `http`/`https` |
| `input.credentials_not_allowed` | URL contains user info |
| `http.destination_denied` | Destination address is prohibited or cannot be pinned |
| `http.redirect_policy` | Redirect limit exceeded |
| `http.timeout` | Connect or total timeout |
| `http.network_failure` | DNS, connection or TLS failure |
| `http.response_too_large` | Body exceeds the size limit |
| `http.unsupported_content_type` | Media type not allowed for this request |
| `http.response_status` | Non-success status after redirects |
| `parser.failure` | HTML parsing failed |
| `rule.failure` | A metric failed |
| `rule.invalid_config` | Invalid metric configuration |

Migration notes for 1.x users: [UPGRADE-2.0.md](UPGRADE-2.0.md).

## Translations

Messages are translated by locale. The bundled translations are `en_GB` (default) and `pl_PL`; a message without a translation stays in English:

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
composer smoke       # consumer install smoke test
composer check       # all of the above
```

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Security reports: see [SECURITY.md](SECURITY.md).

## License

MIT - see [LICENSE](LICENSE).
