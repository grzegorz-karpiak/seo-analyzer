# Architecture Overview

This document describes the canonical cross-language architecture for SEO Analyzer as defined in the CROSS-LANGUAGE-CONTRACTS.md specification.

## Input Modes

### HTML Input
A supplied HTML string plus optional document URL and optional HTTP response metadata. HTTP metadata absence is explicit. Rules requiring absent data return the agreed `not_applicable` result; they do not guess.

### URL Input
A URL is fetched using an implementation-specific adapter. The report distinguishes requested URL from final URL and records redirect/response metadata when known. Security policies must be equivalent in intent even if implementation mechanisms differ.

Both input modes must enter one document analysis pipeline. Rule meaning must not change based on where the HTML came from; only data availability can change applicability.

## Unified Pipeline

```
┌─────────────┐     ┌──────────────┐     ┌──────────────────┐
│   Input     │────▶│  Analysis    │────▶│     Report       │
│  (URL/HTML) │     │  Context     │     │  (Machine-read.) │
└─────────────┘     └──────────────┘     └──────────────────┘
```

1. **Input** - Either a URL to fetch or HTML string/file
2. **AnalysisContext** - Normalized representation containing:
   - Requested URL (for URL mode)
   - Final URL (after redirects, for URL mode)
   - Source type: "url" or "html"
   - HTTP response metadata (status, headers, redirect chain) - only for URL mode
   - HTML content
3. **Report** - Machine-readable output containing:
   - Specification version
   - Target metadata
   - Response metadata (when available)
   - Summary counts
   - Rule execution results with statuses
   - Findings with severities

## Rule Execution Statuses

Stable values (from CROSS-LANGUAGE-CONTRACTS.md §5):
- `passed` - rule executed, no issue found
- `failed` - rule executed, produced findings
- `skipped` - intentionally not executed (disabled by config)
- `not_applicable` - required input/context does not exist
- `error` - rule could not complete due to execution failure

## Finding Severities

Stable values (from CROSS-LANGUAGE-CONTRACTS.md §6):
- `error` - high-impact issue
- `warning` - likely issue or material recommendation
- `info` - observation or low-risk improvement

## Rule Identity

- `ruleId` is stable and language-neutral (e.g., `PageRedirect`, `meta.title.missing`)
- Rule category and rule purpose are language-neutral
- A rule may produce zero, one, or multiple findings

## Error Semantics

Errors have stable machine-readable codes (from CROSS-LANGUAGE-CONTRACTS.md §9):
- `INPUT_INVALID_URL`
- `INPUT_SCHEME_NOT_ALLOWED`
- `INPUT_CREDENTIALS_NOT_ALLOWED`
- `HTTP_NETWORK_FAILURE`
- `HTTP_TIMEOUT`
- `HTTP_REDIRECT_POLICY_REJECTION`
- `HTTP_DESTINATION_POLICY_REJECTION`
- `HTTP_RESPONSE_SIZE_EXCEEDED`
- `HTTP_UNSUPPORTED_CONTENT_TYPE`
- `PARSER_FAILURE`
- `RULE_EXECUTION_FAILURE`
- `INVALID_RULE_CONFIGURATION`

## Specification Versioning

The behavioral specification has its own version (in VERSION file), independent of package versions:
- Patch: clarification or fixture correction
- Minor: additive optional fields/rules
- Major: incompatible changes to report shape, status meaning, or stable identifiers