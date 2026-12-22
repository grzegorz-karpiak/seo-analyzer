#!/usr/bin/env bash
# consumer-smoke.sh - installs the package into a throwaway consumer project and
# analyzes HTML through the public library API and the CLI.
#
# The consumer project uses a path repository pointing at this working tree, so
# the script checks what a downstream Composer project gets: resolved
# dependencies, autoloading, the installed binary and the public API.
# The first run needs Packagist (or a warm Composer cache).
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
CONSUMER="$(mktemp -d "${TMPDIR:-/tmp}/seo-analyzer-consumer.XXXXXX")"
trap 'rm -rf "$CONSUMER"' EXIT

fail() { echo "consumer-smoke: $*" >&2; exit 1; }

command -v php >/dev/null 2>&1 || fail "php not found in PATH"
command -v composer >/dev/null 2>&1 || fail "composer not found in PATH"

PHP_VERSION="$(php -r 'echo PHP_VERSION;')"
php -r 'exit(version_compare(PHP_VERSION, "8.4.1", ">=") ? 0 : 1);' \
    || fail "PHP 8.4.1 or newer is required, found $PHP_VERSION"

cd "$CONSUMER"

ROOT_JSON="$(php -r 'echo json_encode($argv[1], JSON_UNESCAPED_SLASHES);' "$ROOT")"
cat > composer.json <<JSON
{
  "name": "grgk/seo-analyzer-consumer-smoke",
  "description": "Throwaway consumer project for the install smoke test.",
  "type": "project",
  "license": "MIT",
  "repositories": [
    { "type": "path", "url": $ROOT_JSON }
  ],
  "require": {
    "grgk/seo-analyzer": "*@dev"
  },
  "minimum-stability": "dev",
  "prefer-stable": true
}
JSON

if ! composer update --no-interaction --no-progress --no-ansi > composer.log 2>&1; then
    tail -n 25 composer.log >&2
    fail "composer update failed in the consumer project"
fi

[ -d vendor/grgk/seo-analyzer ] || fail "grgk/seo-analyzer was not installed"
[ -x vendor/bin/seo-analyzer ] || fail "the seo-analyzer binary was not installed"

# Deliberately weak page: short title, no meta description, no h1, an image
# without alt text and little content. It must produce findings, not an empty
# report.
cat > page.html <<'HTML'
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Smoke</title>
</head>
<body>
    <h2>Only a subheading</h2>
    <img src="missing-alt.png">
    <p>Short.</p>
</body>
</html>
HTML

cat > consumer.php <<'PHP'
<?php

declare(strict_types=1);

/**
 * Consumer-side assertions for the install smoke test.
 *
 * Usage: php consumer.php <cli-json-file>
 */

use SeoAnalyzer\Analyzer;
use SeoAnalyzer\Report;

require __DIR__ . '/vendor/autoload.php';

const REQUIRED_KEYS = ['ruleId', 'code', 'severity', 'message', 'recommendation', 'evidence'];

function fail(string $message): never
{
    fwrite(STDERR, "consumer-smoke: $message\n");
    exit(1);
}

/**
 * @param array<string, mixed> $report
 */
function assertReport(array $report, string $label): void
{
    if (!isset($report['specificationVersion'])) {
        fail("$label missing specificationVersion");
    }
    if (!isset($report['target']['source'])) {
        fail("$label missing target.source");
    }
    if (!isset($report['summary']['rulesTotal'])) {
        fail("$label missing summary.rulesTotal");
    }
    if ($report['summary']['rulesTotal'] < 5) {
        fail("$label returned only " . $report['summary']['rulesTotal'] . " rules");
    }
    if (!isset($report['findings']) || !is_array($report['findings'])) {
        fail("$label missing findings array");
    }
    foreach ($report['findings'] as $finding) {
        foreach (REQUIRED_KEYS as $required) {
            if (!array_key_exists($required, $finding)) {
                fail("$label finding is missing '$required'");
            }
        }
    }
    // At least some findings must have negative impact (severity error/warning)
    $hasNegative = false;
    foreach ($report['findings'] as $finding) {
        if (in_array($finding['severity'], ['error', 'warning'], true)) {
            $hasNegative = true;
            break;
        }
    }
    if (!$hasNegative) {
        fail("$label found no negative severity findings on the deliberately weak fixture");
    }
}

$analyzer = new Analyzer();

$reportFile = $analyzer->analyzeFile(__DIR__ . '/page.html');
assertReport($reportFile->toArray(), 'analyzeFile()');

$reportHtml = $analyzer->analyzeHtml((string) file_get_contents(__DIR__ . '/page.html'));
assertReport($reportHtml->toArray(), 'analyzeHtml()');

if (count($reportFile->rules) !== count($reportHtml->rules)) {
    fail('analyzeFile() and analyzeHtml() returned different rule counts');
}

$cliJson = $argv[1] ?? '';
if ($cliJson === '' || !is_file($cliJson)) {
    fail('missing CLI JSON output file argument');
}
$cliReport = json_decode((string) file_get_contents($cliJson), true, 512, JSON_THROW_ON_ERROR);
if (!is_array($cliReport)) {
    fail('the CLI output is not a JSON object');
}
assertReport($cliReport, 'CLI analyze-file');

printf(
    "consumer-smoke: API %d rules, CLI %d rules, findings: API %d, CLI %d\n",
    count($reportFile->rules),
    count($cliReport['rules']),
    count($reportFile->findings),
    count($cliReport['findings'])
);
PHP

vendor/bin/seo-analyzer analyze-file page.html --format=json > cli.json
php consumer.php cli.json

echo "consumer-smoke: OK"