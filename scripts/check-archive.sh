#!/usr/bin/env bash
# check-archive.sh - inspects the package archive a consumer downloads.
#
# GitHub/Packagist dist archives are git archives, so without an argument the
# script archives HEAD and checks the result. Pass an existing tar archive to
# inspect another artifact, for example the output of `composer archive`.
#
# Required entries: src/, bin/seo-analyzer, composer.json, README, LICENSE.
# Forbidden entries: docs/, vendor/, .git/, .env*.
# tests/ is only required to be absent when .gitattributes marks it
# export-ignore; without that file it is allowed to ship.
#
# Usage: scripts/check-archive.sh [archive.tar]
# Exit codes: 0 = archive is shippable, 1 = violations.
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
TMP="$(mktemp -d "${TMPDIR:-/tmp}/seo-analyzer-archive.XXXXXX")"
trap 'rm -rf "$TMP"' EXIT

archive="${1:-}"
if [ -z "$archive" ]; then
  if ! git -C "$ROOT" rev-parse --verify HEAD >/dev/null 2>&1; then
    echo "check-archive: HEAD is not a commit, nothing to archive" >&2
    exit 1
  fi
  archive="$TMP/package.tar"
  git -C "$ROOT" archive --format=tar --output="$archive" HEAD
elif [ ! -f "$archive" ]; then
  echo "check-archive: archive not found: $archive" >&2
  exit 1
fi

if ! entries="$(tar -tf "$archive" 2>/dev/null)"; then
  echo "check-archive: not a readable tar archive: $archive" >&2
  exit 1
fi

errors=0
fail() { echo "check-archive: $*" >&2; errors=$((errors + 1)); }

require() {
  local label="$1" pattern="$2"
  grep -Eq "$pattern" <<<"$entries" || fail "missing required entry: $label"
}

forbid() {
  local label="$1" pattern="$2" first
  if grep -Eq "$pattern" <<<"$entries"; then
    first="$(grep -m 1 -E "$pattern" <<<"$entries")"
    fail "forbidden entry in the archive: $label (e.g. $first)"
  fi
}

require "src/" '(^|/)src/'
require "bin/seo-analyzer" '(^|/)bin/seo-analyzer$'
require "composer.json" '(^|/)composer\.json$'
require "README" '(^|/)README(\.[A-Za-z]+)?$'
require "LICENSE" '(^|/)LICENSE$'

forbid "docs/" '(^|/)docs/'
forbid "vendor/" '(^|/)vendor/'
forbid ".git/" '(^|/)\.git/'
forbid ".env*" '(^|/)\.env'

# tests/ ships unless .gitattributes explicitly export-ignores it; only then
# must the archive be free of it.
if [ -f "$ROOT/.gitattributes" ] && grep -Eq '^/?tests/?[[:space:]]+export-ignore' "$ROOT/.gitattributes"; then
  forbid "tests/ (export-ignore in .gitattributes)" '(^|/)tests/'
fi

if [ "$errors" -eq 0 ]; then
  echo "check-archive: OK ($archive)"
  exit 0
fi
echo "check-archive: $errors problem(s) in $archive" >&2
exit 1
