<?php

declare(strict_types=1);

namespace SeoAnalyzer\Console;

use InvalidArgumentException;
use SeoAnalyzer\Analyzer;
use SeoAnalyzer\HttpClient\ClientInterface;
use SeoAnalyzer\HttpClient\Exception\HttpException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'analyze-file', description: 'Analyzes a web page from a local HTML file')]
final class AnalyzeFileCommand extends AbstractAnalyzeCommand
{
    public function __construct(private readonly ?ClientInterface $client = null)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('file', InputArgument::REQUIRED, 'Path to the HTML file to analyze');
        $this->addCommonOptions(false);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $file = $input->getArgument('file');
        if (!is_string($file)) {
            throw new InvalidArgumentException('The file argument must be a string.');
        }
        try {
            $results = (new Analyzer(null, $this->client))->analyzeFile(
                $file,
                $this->getStringOption($input, 'locale')
            );
        } catch (HttpException | InvalidArgumentException $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        }
        $this->printResults($input, $output, $results);
        return $this->determineExitCode($input, $results);
    }
}
