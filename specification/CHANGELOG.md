# Specification changelog

Versioned independently from the Composer package (`grgk/seo-analyzer`). The
current version is in `VERSION`.

## 1.0.0 - 2026-12-23

- First frozen contract of the 2.0 report.
- Added the rule catalog: `rules.json` (machine-readable) and `rules.md`
  (human-readable) with 19 stable rule IDs, metric keys, legacy names,
  categories, possible severities and statuses, and per-rule limitations.
- Rule IDs now use the lowercase dot convention (`meta.tags`,
  `keyword.density.focus`); the legacy class-derived names (`PageMeta`,
  `KeywordTitle`) are kept for migration only.
- `Finding.code` is documented as the uppercase issue code within a rule.
- `RuleResult.errorCode` carries a stable `ErrorCode` value (`rule.failure`),
  not an uppercase issue code.
- `Report.specificationVersion` reports `1.0.0`.

## 0.1.0 - 2026-12-22

- Initial scaffold: `VERSION`, `architecture.md`, `report.schema.json`,
  `finding.schema.json` and `errors.schema.json`.
