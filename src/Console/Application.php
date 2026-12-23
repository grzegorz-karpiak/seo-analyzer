<?php

declare(strict_types=1);

namespace SeoAnalyzer\Console;

use SeoAnalyzer\Version;
use Symfony\Component\Console\Application as BaseApplication;

final class Application extends BaseApplication
{
    public function __construct()
    {
        parent::__construct('SEO Analyzer', Version::VERSION);
        $this->addCommands([
            new AnalyzeUrlCommand(),
            new AnalyzeFileCommand(),
        ]);
    }
}
