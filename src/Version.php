<?php

declare(strict_types=1);

namespace SeoAnalyzer;

/**
 * Single source of truth for the package version.
 *
 * Bump it together with the release tag: the CLI application and the HTTP
 * user agent both read it.
 */
final class Version
{
    public const VERSION = '2.0.0';

    private function __construct()
    {
    }
}
