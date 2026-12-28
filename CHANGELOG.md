# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [2.1.0] - 2026-12-28

### Added

- Rule coverage expansion (Stage 5): `meta.canonical`, `meta.canonical.cross_origin`,
  `meta.robots`, `structure.language`, `links.internal`, `links.text` and
  `http.x_robots_tag` rules with `ParserExtensionInterface` implemented by
  `Parser`, extension factors wired through `Page`, and `pl_PL` translations.
- French locale (`fr_FR`): `locale/fr_FR.yml` with translations for all message
  IDs and `locale/fr_FR_stop_words.yml` with French stop words.

### Changed

- `Page` no longer fetches the URL in its constructor: `parse()` (or an
  explicit `getContent()`) loads the document lazily, and `Analyzer` reuses the
  `AnalysisContext` response and supplies load time, redirect and SSL factors
  from it (D-018 option A). The SSL factor now comes from the final URL scheme
  instead of a separate HTTPS probe.

### Removed

- `Page::getSSLResponseCode()`, the protected HTTPS probe used by the old
  constructor fetch.

## [2.0.0] - 2026-12-23

### Added

- Unified analysis contract: `AnalysisContext` (URL, HTML string or file
  input), `Report`, `Finding`, `RuleResult`, `RuleStatus` and `Severity` value
  objects, with the cross-language JSON schemas under `specification/`.
- JSON Schema validation and parity tests for the report contract
  (`tests/TestCase/ParityTest.php`, dev dependency `justinrainbow/json-schema`).
- Fetcher extension point: `FetcherInterface` and the `FetchResponse` value
  object; `Analyzer` accepts any fetcher and the built-in
  `SeoAnalyzer\HttpClient\Client` implements the interface.
- `RuleRegistry` for adding or replacing rules and `AnalysisOptions` for
  per-analysis switches; `Analyzer` and `Page` use the registry.
- Opt-in robots.txt/sitemap.xml analysis through
  `AnalysisOptions(fetchResources: true)` and the CLI `--resources` flag; off by
  default (D-007).
- Recipes in `examples/custom_fetcher.php` and
  `examples/analyze_with_options.php`, adversarial fetcher tests and
  `scripts/check-archive.sh` for package archive inspection.
- Rule catalog v1 in `specification/rules.json` and `rules.md`: every built-in
  rule with its metric key, legacy name, category, possible severities and
  statuses, and limitations.
- Conformance fixtures and tests for the report contract
  (`tests/TestCase/ConformanceTest.php`, `tests/TestCase/RuleCatalogTest.php`).
- `SeoAnalyzer\Version` as the single source of the package version, used by
  the CLI application and the HTTP user agent.

### Changed

- `Analyzer::analyze()` takes an `AnalysisContext` and returns a `Report`;
  `analyzeUrl()`, `analyzeFile()` and `analyzeHtml()` return `Report` instead of
  the legacy results array.
- An empty HTTP header map in a URL report serializes as a JSON object
  (`{}`), not an array.
- Rule IDs in reports use the stable dot convention (`meta.tags`,
  `keyword.density.focus`) instead of class-derived names; the legacy names
  remain only in the migration guide (D-017).
- The specification is versioned `1.0.0` (`specification/VERSION`).

### Fixed

- A missing robots.txt is no longer reported as a passed check: the legacy
  `'no' = pass` heuristic was removed from `Analyzer`.
- A rule that throws no longer aborts the whole analysis: it is reported as an
  error result with its stable `ErrorCode`, and the other rules still run.
- `--locale` now translates finding messages and recommendations; the
  translator was never applied by the 2.x pipeline.
- HTML input with a document URL no longer triggers HTTP requests: the
  document URL is metadata, not a page to fetch.
- The CLI reports the package version instead of the hardcoded `1.1.0`.
- URL analysis reuses the response fetched by `AnalysisContext` instead of
  fetching the same document twice.
- The CLI binary resolves the consuming project's autoloader through Composer's
  bin proxy, so `vendor/bin/seo-analyzer` works in a symlinked path install.

### Removed

- `ClientInterface`, `ClientFetcher`, `FetcherClientAdapter` and
  `RedirectHistoryAwareInterface`: `FetcherInterface` is the only transport
  extension point (D-016). `Analyzer::$client` and `Page::$client` are renamed
  to `$fetcher`.
- `composer psr-check`, `scripts/psr-check.sh`, `.php-cs-fixer.psr12.php` and
  `.styleci.yml`: the StyleCI integration is retired, and `composer cs-check`
  (which includes `@PSR12`) remains the style gate.
- The unused `$parser` argument of `AnalysisContext::fromUrl()`; a custom
  parser is still assigned through `Page`.

## [2.0.0-alpha.1] - 2026-12-22

### Added

- `composer psr-check` runs a PSR-12-only PHP-CS-Fixer check (StyleCI parity)
  through `scripts/psr-check.sh`.
- Stable, machine-readable error codes (`ErrorCode`, `ErrorCodeAwareInterface`)
  carried by `HttpException`, `InputException`, `ParserException` and
  `RuleException`.
- `FetchPolicy` and injectable `HostResolverInterface`/Guzzle `HandlerStack` on
  `Client`, so redirects, timeouts, body size and content types can be tuned
  and tested without network access.
- `ClientInterface::get()` accepts a per-request `fetch_policy` option that
  replaces the client's `FetchPolicy` for that request.
- Deterministic local HTTP server test fixture and adversarial URL-policy
  tests; a clean consumer project installs the package and analyzes a page
  (`composer smoke`, wired into CI).

### Changed

- Requires PHP 8.4.1 or higher (1.x keeps PHP 8.2); Symfony 8, PHPUnit 13 and
  a PHP 8.4/8.5/8.6 CI matrix.
- URL fetching only accepts `http`/`https` and rejects URLs with embedded
  credentials.
- Redirects are followed by `Client` itself, at most 5, with every hop
  re-validated and `Authorization`/`Cookie` headers dropped on cross-origin
  hops.
- Connect (5 s) and total (10 s) timeouts and a 2 MiB streamed body limit are
  enforced; callers can lower the total timeout but never raise it.
- `HttpException` takes an `ErrorCode` and exposes it via `errorCode()`;
  `getCode()` stays an integer for compatibility.
- URL fetching enforces the content-type allowlist and raises
  `http.unsupported_content_type` for other (or missing) media types.
- Non-success responses raise `http.response_status` instead of being returned
  silently; terminal redirects (following disabled, or no `Location`) are still
  returned to the caller.
- robots.txt and sitemap.xml are fetched with a relaxed plain-text/XML
  content-type profile.
- Proxy environment settings (`http_proxy`, `https_proxy`) are ignored: the
  client sends an empty `proxy` option so libcurl cannot resolve the
  destination outside the validated address.

### Security

- Destination addresses are resolved and validated at connection time and the
  validated address is pinned: loopback, private, link-local, multicast,
  reserved, documentation and metadata addresses are denied for IPv4 and IPv6
  (SSRF, DNS rebinding).

### Fixed

- Empty HTML input (string or file) is analyzed as an empty page instead of
  throwing `InvalidArgumentException`; an empty HTTP body no longer triggers a
  second fetch.
- Metrics are rebuilt for every analysis, so reusing one `Analyzer` for another
  page no longer returns the previous page's results (including keyword
  metrics).
- Transport-dependent metrics (SSL, redirect, URL length, load time) report a
  neutral "not applicable in HTML mode" result with zero impact instead of
  guessing a pass or failure from missing HTTP metadata.
- Real HTTP requests no longer fail on the proxy override: `Client` passes an
  empty Guzzle `proxy` request option instead of `CURLOPT_PROXY`, which
  Guzzle 8 rejects.

### Removed

- Implicit-nullable parameters (PHP 8.4 deprecations).

## [1.1.0] - 2026-12-19

Requires PHP 8.2 or higher.

### Added

- CLI tool `bin/seo-analyzer` with `analyze` and `analyze-file` commands,
  `table`/`json` output formats and a `--fail-on-impact` option for CI pipelines.
- GitHub Actions CI (PHP 8.2, 8.3, 8.4) with PHPUnit, PHPStan (max level)
  and PHP-CS-Fixer.
- PSR-16 based cache with a configurable directory
  (`SEO_ANALYZER_CACHE_DIR`) and namespace.
- `RedirectHistoryAwareInterface` (optional HTTP client interface) so redirect
  detection no longer leaks the HTTP client implementation into `Page`.
  Existing `ClientInterface` implementations stay compatible.
- PHPStan and PHP-CS-Fixer configuration.
- CLI command tests.

### Changed

- Dependencies updated: Guzzle 8, Symfony 7.4, PSR simple-cache 3,
  PHPUnit 11, PHPStan 2.
- All source files use `declare(strict_types=1)` and typed properties.
- `MetricFactory` uses an explicit metric class map instead of building class
  names with reflection (it still throws `ReflectionException` for unknown
  metrics, as before).
- HTTPS response code is checked against the page host instead of naively
  replacing `http://` in the URL.
- robots.txt and sitemap.xml metrics are skipped when there is no page host
  (e.g. when analyzing a local file).

### Fixed

- Page configuration overrides were ignored (`Page::setConfig()` assigned the
  default value instead of the user value).
- Locale passed to `Page` was ignored for keyword density stop words.
- Cache keys could contain characters reserved by PSR-16 (`/` from base64),
  which silently disabled caching; keys are now hashed.
- TLS certificate verification was disabled in the HTTP client; it is now
  enabled by default.
- Keyword density analysis dropped non-ASCII words (e.g. Polish diacritics);
  text is now tokenized as UTF-8.
- Multi-byte strings (page size, H1 and title length, URL length) were measured
  in bytes instead of characters.
- `array_merge(...)` fatal error when no keywords were found.
- `Page` accessed an undefined `$this->dom` property.
- `Cache::remember()` treated falsy cached values as cache misses.
- Keyword metrics (URL, path, title, description) overwrote each other in the
  metrics list, so only one of them was analyzed.
- Invalid HTML is parsed without external network access (`LIBXML_NONET`).

### Removed

- Travis CI, SonarCloud and Code Climate configuration.
- Old Dockerfile (PHP 7.2).
- `ExampleCustomParser` moved from `src/` to `examples/CustomParser.php`.

## [1.0.5] and earlier

See the git history.