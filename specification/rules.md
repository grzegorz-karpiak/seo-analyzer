# Rule catalog v1

Human-readable companion to the machine-readable `rules.json`. Every built-in
rule has one stable ID, one metric key and one or more legacy names.

## Rule ID convention

- lowercase ASCII, dot-separated, area first: `meta.tags`, `keyword.density.focus`
- the ID is stable for the life of specification 1.x; a rename needs a
  specification major
- the legacy name is the class-derived metric name used before 2.0.0
  (`PageMeta`, `KeywordTitle`) and is kept only for migration

## Rules

| Rule ID | Metric key | Legacy ID | Category | Severities | Statuses |
|---|---|---|---|---|---|
| `http.ssl` | `page.ssl` | `PageSSL` | transport | warning | passed, failed, not_applicable |
| `http.redirect` | `page.redirect` | `PageRedirect` | transport | warning | passed, failed, not_applicable |
| `url.length` | `page.url.length` | `PageUrlLength` | url | warning | passed, failed, not_applicable |
| `page.load_time` | `page.loadtime` | `PageLoadTime` | performance | warning, error | passed, failed, not_applicable |
| `meta.tags` | `page.meta` | `PageMeta` | metadata | warning, error | passed, failed |
| `meta.canonical` | `page.canonical` | `PageCanonical` | metadata | warning | passed, failed, not_applicable |
| `meta.canonical.cross_origin` | `page.canonicalorigin` | `PageCanonicalOrigin` | metadata | warning | passed, failed, not_applicable |
| `meta.robots` | `page.robots` | `PageRobots` | metadata | warning, error | passed, failed, not_applicable |
| `structure.headings` | `page.headers` | `PageHeaders` | structure | warning, error | passed, failed |
| `structure.language` | `page.language` | `PageLanguage` | structure | warning | passed, failed, not_applicable |
| `content.size` | `page.content.size` | `PageContentSize` | content | warning, error | passed, failed |
| `content.ratio` | `page.content.ratio` | `PageContentRatio` | content | warning, error | passed, failed |
| `links.internal` | `page.links.internal` | `PageLinksInternal` | links | warning | passed, failed, not_applicable |
| `links.text` | `page.links.text` | `PageLinksText` | links | warning | passed, failed, not_applicable |
| `images.alt` | `page.alts` | `PageAlts` | images | warning | passed, failed |
| `keyword.density` | `page.keyworddensity` | `PageKeywordDensity` | keyword | warning | passed, failed |
| `keyword.density.focus` | `page.keyworddensity` | `KeywordDensityKeyword` | keyword | warning | passed, failed |
| `keyword.headings.density` | `page.headerskeyworddensity` | `PageHeadersKeywordDensity` | keyword | warning | passed, failed |
| `keyword.url` | `page.keyword` | `KeywordURL` | keyword | warning | passed, failed |
| `keyword.url_path` | `page.keyword` | `KeywordUrlPath` | keyword | warning | passed, failed |
| `keyword.title` | `page.keyword` | `KeywordTitle` | keyword | warning | passed, failed |
| `keyword.description` | `page.keyword` | `KeywordDescription` | keyword | warning | passed, failed |
| `keyword.headings` | `page.keyword.headers` | `PageKeywordHeaders` | keyword | warning, error | passed, failed |
| `resources.robots` | `file.robots` | `FileRobots` | resources | warning | passed, failed |
| `resources.sitemap` | `file.sitemap` | `FileSitemap` | resources | warning | passed, failed |
| `http.x_robots_tag` | `page.x_robots_tag` | `PageXRobotsTag` | transport | warning, error | passed, failed, not_applicable |

## Notes

- `severities` lists the severities a failure can produce: `error` when the
  metric impact is greater than 5, `warning` otherwise.
- `statuses` lists what the current implementation can emit; `skipped` and
  `error` are part of the report contract but are not produced by these rules
  yet.
- Per-rule limitations live in `rules.json`; they are part of the contract and
  must be repeated in user-facing documentation when a rule's result is shown.
- Keyword rules (`keyword.*`) only run when a focus keyword is supplied.
- Resource rules (`resources.*`) only run when resource fetching is enabled.
