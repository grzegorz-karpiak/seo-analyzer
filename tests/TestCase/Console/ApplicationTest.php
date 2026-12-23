<?php

declare(strict_types=1);

namespace Tests\TestCase\Console;

use SeoAnalyzer\Console\Application;
use SeoAnalyzer\Version;
use Tests\TestCase;

final class ApplicationTest extends TestCase
{
    public function testVersionIsSemver(): void
    {
        self::assertMatchesRegularExpression('/^\d+\.\d+\.\d+$/', Version::VERSION);
    }

    public function testApplicationReportsThePackageVersion(): void
    {
        self::assertSame(Version::VERSION, (new Application())->getVersion());
    }
}
