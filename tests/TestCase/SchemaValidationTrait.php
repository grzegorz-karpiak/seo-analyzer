<?php

declare(strict_types=1);

namespace Tests\TestCase;

use JsonSchema\Validator;

/**
 * JSON Schema validation helpers shared by the report contract tests.
 *
 * The schemas live in specification/; call setUpSchemas() from setUp().
 */
trait SchemaValidationTrait
{
    /**
     * @var array<mixed>
     */
    private array $reportSchema = [];

    /**
     * @var array<mixed>
     */
    private array $findingSchema = [];

    protected function setUpSchemas(): void
    {
        $this->reportSchema = $this->loadSchema('report.schema.json');
        $this->findingSchema = $this->loadSchema('finding.schema.json');
    }

    /**
     * Loads a schema file from specification/.
     *
     * @return array<mixed>
     */
    private function loadSchema(string $filename): array
    {
        $contents = file_get_contents(__DIR__ . '/../../specification/' . $filename);
        if ($contents === false) {
            self::fail('Cannot read schema ' . $filename);
        }

        $schema = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($schema)) {
            self::fail('Schema ' . $filename . ' is not a JSON object');
        }

        return $schema;
    }

    /**
     * Returns the $defs section of the finding schema.
     *
     * @return array<mixed>
     */
    private function getFindingDefinitions(): array
    {
        $defs = $this->findingSchema['$defs'] ?? null;
        if (!is_array($defs)) {
            self::fail('finding.schema.json has no $defs section');
        }

        return $defs;
    }

    /**
     * Returns one named definition of the finding schema.
     *
     * @return array<mixed>
     */
    private function getFindingDefinition(string $name): array
    {
        $defs = $this->getFindingDefinitions();
        $definition = $defs[$name] ?? null;
        if (!is_array($definition)) {
            self::fail('finding.schema.json has no definition ' . $name);
        }

        return $definition;
    }

    /**
     * Builds a self-contained report schema by inlining the finding schema
     * definitions referenced from report.schema.json.
     *
     * @return array<mixed>
     */
    private function getResolvedReportSchema(): array
    {
        $defs = $this->getFindingDefinitions();

        $replace = function (mixed $node) use (&$replace, $defs): mixed {
            if (!is_array($node)) {
                return $node;
            }
            $ref = $node['$ref'] ?? null;
            if (
                is_string($ref)
                && preg_match('/^finding\.schema\.json#\/\$defs\/(\w+)$/', $ref, $matches) === 1
            ) {
                $definition = $defs[$matches[1]] ?? null;
                if (!is_array($definition)) {
                    self::fail('Unresolved $ref ' . $ref);
                }

                return $definition;
            }
            foreach ($node as $key => $value) {
                $node[$key] = $replace($value);
            }

            return $node;
        };

        $resolved = $replace($this->reportSchema);
        if (!is_array($resolved)) {
            self::fail('Resolved report schema is not an array');
        }

        return $resolved;
    }

    /**
     * Renders a value from a validator error for a failure message.
     */
    private function stringify(mixed $value): string
    {
        if (is_scalar($value)) {
            return (string) $value;
        }

        return (string) json_encode($value);
    }

    /**
     * Validates data against a schema and reports every violation.
     *
     * The data is round-tripped through JSON first so associative arrays
     * become objects, exactly as a consumer receives them on the wire.
     *
     * @param array<mixed> $data
     * @param array<mixed> $schema
     */
    private function assertValidAgainstSchema(array $data, array $schema, string $label): void
    {
        $decoded = json_decode(
            json_encode($data, JSON_THROW_ON_ERROR),
            false,
            512,
            JSON_THROW_ON_ERROR
        );

        $validator = new Validator();
        $validator->validate($decoded, $schema);
        if ($validator->isValid() === true) {
            self::addToAssertionCount(1);

            return;
        }

        $errors = $validator->getErrors();
        if (!is_array($errors)) {
            self::fail($label . ' schema validation failed without error details');
        }

        $messages = [];
        foreach ($errors as $error) {
            if (!is_array($error)) {
                continue;
            }
            $messages[] = sprintf(
                '[%s] %s',
                $this->stringify($error['property'] ?? null),
                $this->stringify($error['message'] ?? null)
            );
        }
        self::fail($label . ' schema violations: ' . implode('; ', $messages));
    }
}
