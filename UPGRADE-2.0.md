# Upgrading from 1.x to 2.x

2.x is the PHP 8.4 line of `grgk/seo-analyzer`. 1.x remains available for older
runtimes and keeps receiving security fixes for its latest release.

This guide covers the changes a consumer can notice; the complete list is in
[CHANGELOG.md](CHANGELOG.md).

## Requirements

- PHP 8.4.1 or higher (1.x supports PHP 8.2).
- Symfony 8 components, Guzzle 8, PSR simple-cache 3.
- The same extensions as before: `ext-dom`, `ext-libxml`, `ext-mbstring`.
- For URL analysis, a cURL-based HTTP handler (the default when `ext-curl` is
  installed): the validated destination address is pinned with
  `CURLOPT_RESOLVE`, and any other handler fails closed with
  `http.destination_denied`.

## URL fetching

Remote fetching in `SeoAnalyzer\HttpClient\Client` is hardened by default. The
limits are documented in [README.md](README.md#url-fetching-and-security) and
live in `SeoAnalyzer\HttpClient\FetchPolicy`.

### Schemes and credentials

- Only `http` and `https` URLs are fetched. Anything else raises
  `input.scheme_not_allowed`.
- URLs with user info (`https://user:pass@host/`) raise
  `input.credentials_not_allowed`.
- Missing, relative or malformed URLs raise `input.invalid_url`.

### Destination validation

- The host is resolved and validated when the connection is made.
- Loopback, private, link-local, multicast, reserved, unspecified,
  documentation addresses (IPv4 and IPv6, including IPv4-mapped IPv6) and cloud
  metadata endpoints are rejected with `http.destination_denied`.
- A host is rejected when *any* resolved address is prohibited.
- The validated address is pinned for the connection, so a second DNS answer
  cannot redirect it (DNS rebinding). A handler that cannot pin fails closed.
- `FetchPolicy::$allowedPrivateHosts` exempts hosts only for tests; never set it
  in production.

### Redirects

- `Client` follows redirects itself, one validated hop at a time, with a cap of
  5 (`FetchPolicy::$maxRedirects`); exceeding it raises `http.redirect_policy`.
- Every target passes the same scheme, credential and destination checks as the
  original URL.
- `Authorization` and `Cookie` headers are dropped on cross-origin hops.
- The redirect and status history stay available on the final response.
- `allow_redirects: false` disables following; the redirect response is then
  returned. Only the literal `false` is supported - Guzzle's array form is
  ignored.

### Timeouts, body size and content types

- 5 s connect and 10 s total timeout by default. The `timeout` request option
  can lower the total timeout but never raise it; the connect timeout always
  comes from the policy.
- At most 2 MiB per response, enforced while streaming and counted after
  decompression; larger bodies raise `http.response_too_large`.
- Page fetches accept `text/html` and `application/xhtml+xml` only; other or
  missing media types raise `http.unsupported_content_type`. `robots.txt` and
  `sitemap.xml` are fetched with a relaxed `text/plain`, `application/xml`,
  `text/xml` profile.
- `Client::get()` accepts a `fetch_policy` option that replaces the
  client's policy for that request; `FetcherInterface::fetch()` forwards it.

### Proxies

Ambient `http_proxy`/`https_proxy`/`no_proxy` environment settings are no longer
used: the client sends an empty `proxy` option so libcurl cannot resolve the
destination outside the validated, pinned address. A proxy is not supported by
the default client.

### Non-success responses

After redirects, non-2xx responses raise `http.response_status` instead of
being returned - the `http_errors` request option is ignored. Redirect
responses that are terminal (following disabled or no `Location` header) are
still returned to the caller.

### Client construction

`Client` accepts three optional constructor arguments:

    new Client(?HandlerStack $handlerStack, ?HostResolverInterface $hostResolver, ?FetchPolicy $fetchPolicy)

`Client::get()` accepts a `fetch_policy` option that replaces the client policy
for that request. Custom transports implement `FetcherInterface` (see below).

## Report instead of an array

`Analyzer::analyze()`, `analyzeUrl()`, `analyzeHtml()` and `analyzeFile()` return
a `SeoAnalyzer\Report` object, not the legacy results array (D-011). There is no
legacy adapter in 2.x.

| Legacy array key | New place |
|---|---|
| `name` | `RuleResult::$ruleId` (see the rule ID map below) |
| `analysis` | `Finding::$message` |
| `description` | `Finding::$recommendation` |
| `value` | `Finding::$evidence['value']` |
| `negative_impact` | `Finding::$evidence['impact']` and `Finding::$severity` |

Use `$report->toArray()` or `$report->toJson()` for the machine-readable form.
`Report::$summary` counts rules per status, `Report::$rules` holds one
`RuleResult` per executed rule and `Report::$findings` the issues from failed
rules.

## Rule IDs

Rule IDs changed from the class-derived metric names to stable dot-separated
IDs (D-017). The catalog is `specification/rules.json`.

| Legacy metric | Rule ID |
|---|---|
| `PageSSL` | `http.ssl` |
| `PageRedirect` | `http.redirect` |
| `PageUrlLength` | `url.length` |
| `PageLoadTime` | `page.load_time` |
| `PageMeta` | `meta.tags` |
| `PageCanonical` | `meta.canonical` |
| `PageCanonicalOrigin` | `meta.canonical.cross_origin` |
| `PageRobots` | `meta.robots` |
| `PageHeaders` | `structure.headings` |
| `PageLanguage` | `structure.language` |
| `PageContentSize` | `content.size` |
| `PageContentRatio` | `content.ratio` |
| `PageLinksInternal` | `links.internal` |
| `PageLinksText` | `links.text` |
| `PageAlts` | `images.alt` |
| `PageKeywordDensity` | `keyword.density` |
| `KeywordDensityKeyword` | `keyword.density.focus` |
| `PageHeadersKeywordDensity` | `keyword.headings.density` |
| `KeywordURL` | `keyword.url` |
| `KeywordUrlPath` | `keyword.url_path` |
| `KeywordTitle` | `keyword.title` |
| `KeywordDescription` | `keyword.description` |
| `PageKeywordHeaders` | `keyword.headings` |
| `PageXRobotsTag` | `http.x_robots_tag` |
| `FileRobots` | `resources.robots` |
| `FileSitemap` | `resources.sitemap` |

`Finding::$code` stays an uppercase issue code within the rule
(`META_TAGS`, `HTTP_REDIRECT`).

## Fetcher instead of client

`ClientInterface`, `ClientFetcher`, `FetcherClientAdapter` and
`RedirectHistoryAwareInterface` are removed (D-016). `FetcherInterface` with its
`FetchResponse` value object is the only transport extension point:

- `Analyzer`, `AnalysisContext::fromUrl()` and the CLI commands accept a
  `FetcherInterface`.
- `SeoAnalyzer\HttpClient\Client` implements `FetcherInterface` and remains the
  default; the low-level `get()` still returns a PSR-7 response.
- `Analyzer::$client` and `Page::$client` are renamed to `$fetcher`, and the
  `analyze`/`analyze-file` command constructor parameter `$client` becomes
  `$fetcher`.
- A consumer with a custom transport implements
  `fetch(string $url, array $options = []): FetchResponse` - see
  `examples/custom_fetcher.php`.

## Page fetching

`Page` no longer performs network I/O when it is constructed: `new Page($url)`
only normalizes and validates the URL and sets the URL-only factors.
`Page::parse()` (or an explicit `Page::getContent()`) fetches the document
lazily and keeps the cache-backed path for direct `Page` usage.

`Analyzer::analyze()` reuses the response already fetched by
`AnalysisContext`, so `analyzeUrl()` still performs exactly one HTTP request.
The `ssl` factor now comes from the final URL scheme instead of a separate
HTTPS probe, and the protected `Page::getSSLResponseCode()` method is removed;
subclasses that relied on it must inspect the URL scheme themselves.

## Error codes

Failures implement `SeoAnalyzer\HttpClient\ErrorCodeAwareInterface`:

    $code = $e->errorCode();        // SeoAnalyzer\HttpClient\Exception\ErrorCode enum
    $wire = $e->errorCode()->value; // e.g. "http.destination_denied"

| Exception | Extends | Codes |
|-----------|---------|-------|
| `HttpException` | `Exception` | `http.*` |
| `InputException` | `InvalidArgumentException` | `input.*` |
| `ParserException` | `RuntimeException` | `parser.*` |
| `RuleException` | `RuntimeException` | `rule.*` |

`Exception::getCode()` remains an integer and is not the error code. The codes
are public API: match on `errorCode()->value`, not on messages, which may change
or be localized. The full list is in [README.md](README.md#error-codes).

## Exception changes

- `HttpException::__construct()` now requires an `ErrorCode`:
  `(string $message, ErrorCode $errorCode, ?Throwable $previous = null)`.
  Code that created an `HttpException` must pass one; code that caught it can
  read `errorCode()`.
- `InputException`, `ParserException` and `RuleException` are new.

## Behaviour changes

- In HTML mode (analyzing a string or a file), the transport-dependent metrics
  `PageSSL`, `PageRedirect`, `PageUrlLength`, `PageLoadTime` and `PageXRobotsTag`
  report a neutral "not applicable in HTML mode" result with zero impact instead
  of guessing from missing HTTP metadata.
- Metrics are rebuilt for every analysis: reusing one `Analyzer` for another
  page no longer returns the previous page's results.
- Empty HTML input is analyzed as an empty page instead of throwing.
- An empty HTTP response body no longer triggers a second fetch.

## What did not change

- The Composer package name stays `grgk/seo-analyzer`.
- The CLI commands and options.
- The `Analyzer::analyzeUrl()`, `analyzeHtml()` and `analyzeFile()` method names
  and arguments (their return type is now `Report`).
