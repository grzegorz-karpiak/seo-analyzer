<?php

declare(strict_types=1);

namespace Tests\TestCase;

use SeoAnalyzer\Analyzer;
use SeoAnalyzer\Metric\MetricFactory;
use SeoAnalyzer\Metric\RuleCatalog;
use SeoAnalyzer\RuleStatus;
use SeoAnalyzer\Severity;
use Tests\TestCase;

/**
 * Conformance between the built-in metric registry and the specification catalog.
 */
final class RuleCatalogTest extends TestCase
{
    /**
     * @return array<mixed>
     */
    private function loadCatalog(): array
    {
        $contents = file_get_contents(__DIR__ . '/../../specification/rules.json');
        if ($contents === false) {
            self::fail('Cannot read specification/rules.json');
        }
        $catalog = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($catalog)) {
            self::fail('specification/rules.json is not a JSON object');
        }

        return $catalog;
    }

    /**
     * @return list<array<mixed>>
     */
    private function rules(): array
    {
        $catalog = $this->loadCatalog();
        $rules = $catalog['rules'] ?? null;
        if (!is_array($rules)) {
            self::fail('specification/rules.json has no rules list');
        }
        $result = [];
        foreach ($rules as $rule) {
            if (!is_array($rule)) {
                self::fail('Every rule must be a JSON object');
            }
            $result[] = $rule;
        }

        return $result;
    }

    /**
     * @param array<mixed> $rule
     * @return list<string>
     */
    private function stringList(array $rule, string $field): array
    {
        $value = $rule[$field] ?? null;
        if (!is_array($value) || $value === []) {
            self::fail(sprintf('Rule field "%s" must be a non-empty list.', $field));
        }
        $result = [];
        foreach ($value as $item) {
            if (!is_string($item)) {
                self::fail(sprintf('Rule field "%s" must contain strings only.', $field));
            }
            $result[] = $item;
        }

        return $result;
    }

    public function testEveryBuiltInMetricHasARule(): void
    {
        $covered = [];
        foreach ($this->rules() as $rule) {
            $metric = $rule['metric'] ?? null;
            if (is_string($metric)) {
                $covered[$metric] = true;
            }
        }
        foreach (array_keys(MetricFactory::defaults()) as $metric) {
            self::assertArrayHasKey($metric, $covered, sprintf('Metric "%s" has no catalog rule.', $metric));
        }
    }

    public function testEveryRuleTargetsABuiltInMetric(): void
    {
        $metrics = MetricFactory::defaults();
        foreach ($this->rules() as $rule) {
            $metric = $rule['metric'] ?? null;
            if (!is_string($metric)) {
                self::fail('Every rule needs a string "metric".');
            }
            self::assertArrayHasKey($metric, $metrics);
        }
    }

    public function testRuleIdsAreUniqueAndFollowTheDotConvention(): void
    {
        $seen = [];
        foreach ($this->rules() as $rule) {
            $id = $rule['id'] ?? null;
            if (!is_string($id)) {
                self::fail('Every rule needs a string "id".');
            }
            self::assertMatchesRegularExpression('/^[a-z][a-z0-9_]*(\.[a-z0-9_]+)+$/', $id);
            self::assertArrayNotHasKey($id, $seen, sprintf('Duplicate rule ID "%s".', $id));
            $seen[$id] = true;
        }
    }

    public function testLegacyIdsAreUnique(): void
    {
        $seen = [];
        foreach ($this->rules() as $rule) {
            foreach ($this->stringList($rule, 'legacyIds') as $legacyId) {
                self::assertArrayNotHasKey($legacyId, $seen, sprintf('Duplicate legacy ID "%s".', $legacyId));
                $seen[$legacyId] = true;
            }
        }
    }

    public function testSeveritiesAndStatusesAreContractValues(): void
    {
        foreach ($this->rules() as $rule) {
            foreach ($this->stringList($rule, 'severities') as $severity) {
                self::assertNotNull(Severity::tryFrom($severity), sprintf('Unknown severity "%s".', $severity));
            }
            foreach ($this->stringList($rule, 'statuses') as $status) {
                self::assertNotNull(RuleStatus::tryFrom($status), sprintf('Unknown status "%s".', $status));
            }
            $category = $rule['category'] ?? null;
            self::assertIsString($category);
            $limitations = $rule['limitations'] ?? null;
            self::assertIsString($limitations);
            self::assertNotSame('', $limitations);
            self::assertNotEmpty($this->stringList($rule, 'evidence'));
        }
    }

    public function testSpecificationVersionMatchesTheVersionFile(): void
    {
        $version = trim((string) file_get_contents(__DIR__ . '/../../specification/VERSION'));
        $catalog = $this->loadCatalog();
        self::assertSame($version, $catalog['specVersion'] ?? null);
    }

    public function testRulesMarkdownDocumentsEveryRule(): void
    {
        $markdown = file_get_contents(__DIR__ . '/../../specification/rules.md');
        if ($markdown === false) {
            self::fail('Cannot read specification/rules.md');
        }
        foreach ($this->rules() as $rule) {
            $id = $rule['id'] ?? null;
            if (!is_string($id)) {
                self::fail('Every rule needs a string "id".');
            }
            self::assertStringContainsString('`' . $id . '`', $markdown);
        }
    }

    public function testPhpCatalogMatchesTheSpecificationCatalog(): void
    {
        $fromJson = [];
        foreach ($this->rules() as $rule) {
            $id = $rule['id'] ?? null;
            if (!is_string($id)) {
                self::fail('Every rule needs a string "id".');
            }
            foreach ($this->stringList($rule, 'legacyIds') as $legacyId) {
                $fromJson[$legacyId] = $id;
            }
        }
        $fromPhp = RuleCatalog::legacyToId();
        ksort($fromJson);
        ksort($fromPhp);
        self::assertSame($fromJson, $fromPhp);
    }

    public function testUnknownLegacyNamesKeepTheirIdentity(): void
    {
        self::assertSame('CustomRule', RuleCatalog::idFor('CustomRule'));
    }

    public function testReportsUseStableRuleIds(): void
    {
        $html = '<html lang="en"><head><title>Example page title</title></head><body><h1>Hi</h1></body></html>';
        $report = (new Analyzer())->analyzeHtml($html);
        self::assertNotEmpty($report->rules);
        foreach ($report->rules as $rule) {
            self::assertMatchesRegularExpression('/^[a-z][a-z0-9_]*(\.[a-z0-9_]+)+$/', $rule->ruleId);
        }
    }

    public function testReadmeDocumentsEveryRule(): void
    {
        $readme = file_get_contents(__DIR__ . '/../../README.md');
        if ($readme === false) {
            self::fail('Cannot read README.md');
        }
        foreach ($this->rules() as $rule) {
            $id = $rule['id'] ?? null;
            if (!is_string($id)) {
                self::fail('Every rule needs a string "id".');
            }
            self::assertStringContainsString('`' . $id . '`', $readme);
        }
    }

    public function testMigrationGuideMapsEveryRule(): void
    {
        $guide = file_get_contents(__DIR__ . '/../../UPGRADE-2.0.md');
        if ($guide === false) {
            self::fail('Cannot read UPGRADE-2.0.md');
        }
        foreach ($this->rules() as $rule) {
            $id = $rule['id'] ?? null;
            if (!is_string($id)) {
                self::fail('Every rule needs a string "id".');
            }
            self::assertStringContainsString('`' . $id . '`', $guide);
            foreach ($this->stringList($rule, 'legacyIds') as $legacyId) {
                self::assertStringContainsString('`' . $legacyId . '`', $guide);
            }
        }
    }
}
