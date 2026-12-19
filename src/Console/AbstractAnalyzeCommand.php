<?php

declare(strict_types=1);

namespace SeoAnalyzer\Console;

use InvalidArgumentException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

abstract class AbstractAnalyzeCommand extends Command
{
    protected const FORMAT_TABLE = 'table';
    protected const FORMAT_JSON = 'json';

    protected function addCommonOptions(bool $withKeyword = true): void
    {
        if ($withKeyword) {
            $this->addOption('keyword', 'k', InputOption::VALUE_REQUIRED, 'Keyword phrase to analyze');
        }
        $this
            ->addOption('locale', 'l', InputOption::VALUE_REQUIRED, 'Messages locale, e.g. en_GB or pl_PL')
            ->addOption('format', 'f', InputOption::VALUE_REQUIRED, 'Output format: table or json', self::FORMAT_TABLE)
            ->addOption(
                'fail-on-impact',
                null,
                InputOption::VALUE_REQUIRED,
                'Return a non-zero exit code when any metric impact is at least this value (0-10)'
            );
    }

    /**
     * Prints analysis results in the requested format.
     *
     * @param InputInterface $input
     * @param OutputInterface $output
     * @param array<string, array{analysis: string, name: string, description: string, value: mixed, negative_impact: int}> $results
     */
    protected function printResults(InputInterface $input, OutputInterface $output, array $results): void
    {
        if ($this->getStringOption($input, 'format') === self::FORMAT_JSON) {
            $json = json_encode(
                $results,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
            );
            $output->writeln($json !== false ? $json : '{}');
            return;
        }
        $table = new Table($output);
        $table->setHeaders(['Metric', 'Impact', 'Analysis']);
        foreach ($results as $result) {
            $table->addRow([$result['name'], $result['negative_impact'], $result['analysis']]);
        }
        $table->render();
    }

    /**
     * Returns the exit code based on the --fail-on-impact option.
     *
     * @param InputInterface $input
     * @param array<string, array{analysis: string, name: string, description: string, value: mixed, negative_impact: int}> $results
     * @return int
     */
    protected function determineExitCode(InputInterface $input, array $results): int
    {
        $threshold = $this->getStringOption($input, 'fail-on-impact');
        if ($threshold === null) {
            return Command::SUCCESS;
        }
        if (!is_numeric($threshold) || (int) $threshold < 0 || (int) $threshold > 10) {
            throw new InvalidArgumentException('The --fail-on-impact option must be a number between 0 and 10.');
        }
        foreach ($results as $result) {
            if ($result['negative_impact'] >= (int) $threshold) {
                return Command::FAILURE;
            }
        }
        return Command::SUCCESS;
    }

    /**
     * Returns a string option value or null when it was not provided.
     *
     * @param InputInterface $input
     * @param string $name
     * @return string|null
     */
    protected function getStringOption(InputInterface $input, string $name): ?string
    {
        $value = $input->getOption($name);
        return is_string($value) && $value !== '' ? $value : null;
    }
}
