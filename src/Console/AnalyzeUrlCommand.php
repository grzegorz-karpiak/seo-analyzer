<?php

declare(strict_types=1);

namespace SeoAnalyzer\Console;

use InvalidArgumentException;
use SeoAnalyzer\AnalysisOptions;
use SeoAnalyzer\Analyzer;
use SeoAnalyzer\HttpClient\Exception\HttpException;
use SeoAnalyzer\HttpClient\FetcherInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'analyze', description: 'Analyzes a web page under the given URL')]
final class AnalyzeUrlCommand extends AbstractAnalyzeCommand
{
    public function __construct(private readonly ?FetcherInterface $fetcher = null)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('url', InputArgument::REQUIRED, 'URL of the page to analyze');
        $this->addCommonOptions();
        $this->addOption(
            'resources',
            null,
            InputOption::VALUE_NONE,
            'Also analyze robots.txt and sitemap.xml of the URL origin'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $url = $input->getArgument('url');
        if (!is_string($url)) {
            throw new InvalidArgumentException('The url argument must be a string.');
        }
        try {
            $report = (new Analyzer($this->fetcher))->analyzeUrl(
                $url,
                $this->getStringOption($input, 'keyword'),
                $this->getStringOption($input, 'locale'),
                new AnalysisOptions(fetchResources: (bool) $input->getOption('resources'))
            );
        } catch (HttpException | InvalidArgumentException $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        }
        $this->printResults($input, $output, $report);
        return $this->determineExitCode($input, $report);
    }
}
