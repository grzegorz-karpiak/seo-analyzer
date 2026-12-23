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
        $command = new AnalyzeUrlCommand($this->getFetcherMock());
        $tester = new CommandTester($command);
        $tester->execute(['url' => 'http://www.example.org', '--format' => 'json']);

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
        self::assertSame('url', $target['source'] ?? null);
    }

    public function testTableOutput(): void
    {
        $command = new AnalyzeUrlCommand($this->getFetcherMock());
        $tester = new CommandTester($command);
        $tester->execute(['url' => 'http://www.example.org']);

        $tester->assertCommandIsSuccessful();
        self::assertStringContainsString('Rule', $tester->getDisplay());
        self::assertStringContainsString('http.redirect', $tester->getDisplay());
    }

    public function testFailOnImpactOption(): void
    {
        $command = new AnalyzeUrlCommand($this->getFetcherMock());
        $tester = new CommandTester($command);
        $tester->execute(['url' => 'http://www.example.org', '--fail-on-impact' => 'warning']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
    }

    public function testInvalidFailOnImpactOption(): void
    {
        $command = new AnalyzeUrlCommand($this->getFetcherMock());
        $tester = new CommandTester($command);

        $this->expectException(\InvalidArgumentException::class);
        $tester->execute(['url' => 'http://www.example.org', '--fail-on-impact' => 'invalid']);
    }

    public function testResourcesOptionAddsRobotAndSitemapRules(): void
    {
        $command = new AnalyzeUrlCommand($this->getFetcherMock());
        $tester = new CommandTester($command);
        $tester->execute(['url' => 'http://www.example.org', '--format' => 'json', '--resources' => true]);

        $tester->assertCommandIsSuccessful();
        $decoded = json_decode($tester->getDisplay(), true);
        self::assertIsArray($decoded);
        $rules = $decoded['rules'] ?? [];
        self::assertIsArray($rules);
        $ruleIds = array_column($rules, 'ruleId');
        self::assertContains('resources.robots', $ruleIds);
        self::assertContains('resources.sitemap', $ruleIds);
    }
}
