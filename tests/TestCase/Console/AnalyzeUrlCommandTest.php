<?php

declare(strict_types=1);

namespace Tests\TestCase\Console;

use SeoAnalyzer\Console\AnalyzeUrlCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Tests\TestCase;

final class AnalyzeUrlCommandTest extends TestCase
{
    public function testJsonOutput(): void
    {
        $command = new AnalyzeUrlCommand($this->getClientMock());
        $tester = new CommandTester($command);
        $tester->execute(['url' => 'http://www.example.org', '--format' => 'json']);

        $tester->assertCommandIsSuccessful();
        $decoded = json_decode($tester->getDisplay(), true);
        self::assertIsArray($decoded);
        self::assertArrayHasKey('PageRedirect', $decoded);
        $redirect = $decoded['PageRedirect'];
        self::assertIsArray($redirect);
        self::assertArrayHasKey('analysis', $redirect);
        self::assertArrayHasKey('negative_impact', $redirect);
    }

    public function testTableOutput(): void
    {
        $command = new AnalyzeUrlCommand($this->getClientMock());
        $tester = new CommandTester($command);
        $tester->execute(['url' => 'http://www.example.org']);

        $tester->assertCommandIsSuccessful();
        self::assertStringContainsString('Metric', $tester->getDisplay());
        self::assertStringContainsString('PageRedirect', $tester->getDisplay());
    }

    public function testFailOnImpactOption(): void
    {
        $command = new AnalyzeUrlCommand($this->getClientMock());
        $tester = new CommandTester($command);
        $tester->execute(['url' => 'http://www.example.org', '--fail-on-impact' => '2']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
    }

    public function testInvalidFailOnImpactOption(): void
    {
        $command = new AnalyzeUrlCommand($this->getClientMock());
        $tester = new CommandTester($command);

        $this->expectException(\InvalidArgumentException::class);
        $tester->execute(['url' => 'http://www.example.org', '--fail-on-impact' => 'invalid']);
    }
}
