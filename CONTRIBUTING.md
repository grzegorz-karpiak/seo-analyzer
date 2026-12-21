# Contributing

Thanks for considering a contribution to SEO Analyzer!

## Setup

```bash
git clone https://github.com/grzegorz-karpiak/seo-analyzer.git
cd seo-analyzer
composer install
```

## Quality gates

All checks must pass before a pull request is merged:

```bash
composer check       # tests + static analysis + code style
composer test        # PHPUnit
composer stan        # PHPStan (max level)
composer psr-check   # PSR-12 only (StyleCI parity)
composer cs-check    # PHP-CS-Fixer dry run (project rules)
composer cs-fix      # automatically fix code style
```

The CI runs the test suite on PHP 8.2, 8.3 and 8.4.

## Guidelines

- Follow [PSR-12](https://www.php-fig.org/psr/psr-12/) and keep `declare(strict_types=1)` in every file.
- Add tests for every bug fix or new feature.
- Use [Conventional Commits](https://www.conventionalcommits.org/) for commit messages, e.g.
  `fix(cache): hash cache keys`.
- Keep pull requests focused - one change per PR.
- Update `CHANGELOG.md` under the `Unreleased` section.

## Reporting bugs

Open an issue using the bug report template. Include the PHP version, the steps to
reproduce and what you expected to happen.

## Security issues

Do not report security issues publicly - see [SECURITY.md](SECURITY.md).
