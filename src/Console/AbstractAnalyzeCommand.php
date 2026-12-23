<?php

declare(strict_types=1);

namespace SeoAnalyzer\Console;

use InvalidArgumentException;
use SeoAnalyzer\Report;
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
                'Return a non-zero exit code when any finding severity is at least this level (error/warning/info)'
            );
    }

    /**
     * Prints analysis results in the requested format.
     *
     * @param InputInterface $input
     * @param OutputInterface $output
     * @param Report $report
     */
    protected function printResults(InputInterface $input, OutputInterface $output, Report $report): void
    {
        if ($this->getStringOption($input, 'format') === self::FORMAT_JSON) {
            $output->writeln($report->toJson(JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            return;
        }
        $table = new Table($output);
        $table->setHeaders(['Rule', 'Status', 'Severity', 'Message']);
        foreach ($report->findings as $finding) {
            $table->addRow([
                $finding->ruleId,
                'failed',
                $finding->severity->value,
                $finding->message
            ]);
        }
        // Also show passed rules in table for completeness
        foreach ($report->rules as $rule) {
            if ($rule->status->value === 'passed') {
                $table->addRow([$rule->ruleId, 'passed', '', '']);
            }
        }
        $table->render();
    }

    /**
     * Returns the exit code based on the --fail-on-impact option.
     *
     * @param InputInterface $input
     * @param Report $report
     * @return int
     */
    protected function determineExitCode(InputInterface $input, Report $report): int
    {
        $threshold = $this->getStringOption($input, 'fail-on-impact');
        if ($threshold === null) {
            return Command::SUCCESS;
        }

        $severityOrder = ['info' => 1, 'warning' => 2, 'error' => 3];
        $thresholdLevel = $severityOrder[strtolower($threshold)] ?? 0;

        if ($thresholdLevel === 0) {
            throw new InvalidArgumentException('The --fail-on-impact option must be one of: info, warning, error.');
        }

        foreach ($report->findings as $finding) {
            $findingLevel = $severityOrder[$finding->severity->value] ?? 0;
            if ($findingLevel >= $thresholdLevel) {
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
