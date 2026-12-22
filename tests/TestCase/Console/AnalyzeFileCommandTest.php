<?php

declare(strict_types=1);

namespace Tests\TestCase\Console;

use SeoAnalyzer\Console\AnalyzeFileCommand;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\TestCase;

final class AnalyzeFileCommandTest extends TestCase
{
    public function testJsonOutput(): void
    {
        $command = new AnalyzeFileCommand($this->getFetcherMock());
        $tester = new CommandTester($command);
        $tester->execute([
            'file' => __DIR__ . '/../../data/test.html',
            '--format' => 'json',
        ]);

        $tester->assertCommandIsSuccessful();
        $decoded = json_decode($tester->getDisplay(), true);
        self::assertIsArray($decoded);
        self::assertArrayHasKey('specificationVersion', $decoded);
        self::assertArrayHasKey('target', $decoded);
        self::assertArrayHasKey('summary', $decoded);
        self::assertArrayHasKey('rules', $decoded);
        self::assertArrayHasKey('findings', $decoded);
        $target = $decoded['target'] ?? null;
        self::assertIsArray($target);
        self::assertSame('html', $target['source'] ?? null);
    }

    public function testFailOnMissingFile(): void
    {
        $command = new AnalyzeFileCommand($this->getFetcherMock());
        $tester = new CommandTester($command);
        $tester->execute(['file' => __DIR__ . '/../../data/not-existing.html']);

        self::assertSame(1, $tester->getStatusCode());
        self::assertStringContainsString('Cannot read file', $tester->getDisplay());
    }
}
