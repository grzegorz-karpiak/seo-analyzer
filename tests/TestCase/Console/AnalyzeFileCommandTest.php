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
        $command = new AnalyzeFileCommand($this->getClientMock());
        $tester = new CommandTester($command);
        $tester->execute([
            'file' => __DIR__ . '/../../data/test.html',
            '--format' => 'json',
        ]);

        $tester->assertCommandIsSuccessful();
        $decoded = json_decode($tester->getDisplay(), true);
        self::assertIsArray($decoded);
        self::assertArrayHasKey('PageContentSize', $decoded);
    }

    public function testFailOnMissingFile(): void
    {
        $command = new AnalyzeFileCommand($this->getClientMock());
        $tester = new CommandTester($command);
        $tester->execute(['file' => __DIR__ . '/../../data/not-existing.html']);

        self::assertSame(1, $tester->getStatusCode());
        self::assertStringContainsString('Can not read file', $tester->getDisplay());
    }
}
