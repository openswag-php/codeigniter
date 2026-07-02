<?php

declare(strict_types=1);

namespace OpenSwag\CodeIgniter\Extractors;

use OpenSwag\Core\Contracts\SchemaExtractorInterface;
use OpenSwag\Core\ExampleGenerator;
use ReflectionClass;

/**
 * Converts CodeIgniter 4 $validationRules arrays (models, controllers, or any
 * class declaring one) into OpenAPI schemas.
 *
 * The property is read via reflection default values, so nothing is
 * instantiated — CI4 models with database dependencies work fine.
 */
class ValidationRulesExtractor implements SchemaExtractorInterface
{
    /**
     * CI4 validation rule to OpenAPI type mapping.
     */
    private const RULE_TYPE_MAP = [
        'integer' => 'integer',
        'is_natural' => 'integer',
        'is_natural_no_zero' => 'integer',
        'numeric' => 'number',
        'decimal' => 'number',
        'string' => 'string',
        'alpha' => 'string',
        'alpha_numeric' => 'string',
        'alpha_numeric_space' => 'string',
        'alpha_dash' => 'string',
        'alpha_space' => 'string',
    ];

    /**
     * CI4 validation rule to OpenAPI format mapping.
     */
    private const RULE_FORMAT_MAP = [
        'valid_email' => 'email',
        'valid_url' => 'uri',
        'valid_url_strict' => 'uri',
        'valid_date' => 'date',
    ];

    public function __construct(
        private ?ExampleGenerator $exampleGenerator = null,
    ) {
    }

    public function supports(string $className): bool
    {
        return $this->rulesFor($className) !== null;
    }

    public function extract(string $className): array
    {
        $rules = $this->rulesFor($className) ?? [];

        $properties = [];
        $required = [];

        foreach ($rules as $field => $fieldRules) {
            $parsedRules = $this->normalizeRules($fieldRules);
            $properties[$field] = $this->buildPropertySchema($parsedRules);

            if (in_array('required', $parsedRules, true)) {
                $required[] = $field;
            }
        }

        if ($this->exampleGenerator !== null) {
            foreach ($properties as $fieldName => &$propSchema) {
                $type = $propSchema['type'] ?? 'string';
                $propSchema['example'] = $this->exampleGenerator->fromFieldName($fieldName, $type);
            }
            unset($propSchema);
        }

        $result = [
            'type' => 'object',
            'properties' => $properties,
        ];

        if (!empty($required)) {
            $result['required'] = $required;
        }

        return $result;
    }

    /**
     * Read the class's $validationRules default value via reflection.
     */
    private function rulesFor(string $className): ?array
    {
        if (!class_exists($className)) {
            return null;
        }

        $defaults = (new ReflectionClass($className))->getDefaultProperties();
        $rules = $defaults['validationRules'] ?? null;

        return is_array($rules) && $rules !== [] ? $rules : null;
    }

    /**
     * Normalize a field's rules to a flat array of rule strings.
     * Handles "required|valid_email" strings, rule arrays, and CI4's
     * ['rules' => ..., 'label' => ...] shape.
     *
     * @return string[]
     */
    private function normalizeRules(mixed $fieldRules): array
    {
        if (is_array($fieldRules) && isset($fieldRules['rules'])) {
            $fieldRules = $fieldRules['rules'];
        }

        if (is_string($fieldRules)) {
            return explode('|', $fieldRules);
        }

        if (is_array($fieldRules)) {
            $normalized = [];
            foreach ($fieldRules as $rule) {
                if (is_string($rule)) {
                    foreach (explode('|', $rule) as $r) {
                        $normalized[] = $r;
                    }
                }
            }

            return $normalized;
        }

        return [];
    }

    /**
     * @param string[] $rules
     */
    private function buildPropertySchema(array $rules): array
    {
        $schema = ['type' => $this->inferType($rules) ?? 'string'];

        $format = $this->inferFormat($rules);
        if ($format !== null) {
            $schema['format'] = $format;
        }

        if (in_array('permit_empty', $rules, true)) {
            $schema['nullable'] = true;
        }

        foreach ($rules as $rule) {
            if (preg_match('/^(\w+)\[(.+)\]$/', trim($rule), $matches)) {
                [$_, $name, $argument] = $matches;

                match ($name) {
                    'in_list' => $schema['enum'] = array_map('trim', explode(',', $argument)),
                    'max_length' => $schema['maxLength'] = (int) $argument,
                    'min_length' => $schema['minLength'] = (int) $argument,
                    'greater_than_equal_to' => $schema['minimum'] = $argument + 0,
                    'less_than_equal_to' => $schema['maximum'] = $argument + 0,
                    default => null,
                };
            }
        }

        return $schema;
    }

    /**
     * @param string[] $rules
     */
    private function inferType(array $rules): ?string
    {
        foreach ($rules as $rule) {
            $ruleName = strtolower(trim($rule));

            if (isset(self::RULE_TYPE_MAP[$ruleName])) {
                return self::RULE_TYPE_MAP[$ruleName];
            }
        }

        return null;
    }

    /**
     * @param string[] $rules
     */
    private function inferFormat(array $rules): ?string
    {
        foreach ($rules as $rule) {
            $ruleName = strtolower(trim($rule));

            if (isset(self::RULE_FORMAT_MAP[$ruleName])) {
                return self::RULE_FORMAT_MAP[$ruleName];
            }
        }

        return null;
    }
}
