#!/usr/bin/env bash
# PSR-12 checker with the same scope as StyleCI's `preset: psr12`.
# Unlike `composer cs-check`, this runs only @PSR12, without the project's
# extra rules (strict types, ordered imports, single quotes).
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

FIXER="$ROOT/vendor/bin/php-cs-fixer"
if [ ! -x "$FIXER" ]; then
    echo "psr-check: $FIXER not found. Run 'composer install' first." >&2
    exit 1
fi

if [ "$#" -gt 0 ]; then
    exec "$FIXER" check --diff --using-cache=no \
        --config="$ROOT/.php-cs-fixer.psr12.php" "$@"
fi

exec "$FIXER" check --diff --using-cache=no \
    --config="$ROOT/.php-cs-fixer.psr12.php"
