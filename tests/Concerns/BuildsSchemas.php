<?php

namespace Tests\Concerns;

use App\Actions\GenerateTestCases;
use App\Actions\SaveSchema;
use App\Enums\FieldType;
use App\Models\ApiSchema;
use App\Models\User;
use App\Services\Generation\FieldSpec;
use App\Services\Generation\SchemaSpec;

trait BuildsSchemas
{
    /** @return array<string, mixed> */
    protected function userSchemaData(array $override = []): array
    {
        return array_merge([
            'name' => 'Create user', 'kind' => 'endpoint', 'method' => 'POST', 'path' => '/api/users', 'success_status' => 201,
            'fields' => [
                ['name' => 'name', 'type' => 'string', 'required' => true, 'min_length' => 2, 'max_length' => 20],
                ['name' => 'email', 'type' => 'email', 'required' => true, 'unique' => true, 'max_length' => 60],
                ['name' => 'age', 'type' => 'integer', 'required' => true, 'min' => '18', 'max' => '99'],
                ['name' => 'role', 'type' => 'enum', 'required' => true, 'enum_values' => ['admin', 'editor', 'viewer']],
                ['name' => 'birthday', 'type' => 'date', 'min' => '1950-01-01', 'max' => '2008-12-31'],
                ['name' => 'phone', 'type' => 'phone'],
                ['name' => 'newsletter', 'type' => 'boolean'],
            ],
        ], $override);
    }

    protected function makeSchema(?User $user = null, array $override = [], bool $generate = true): ApiSchema
    {
        $user ??= User::factory()->create();
        $schema = app(SaveSchema::class)->handle($user, null, $this->userSchemaData($override));
        if ($generate) {
            app(GenerateTestCases::class)->handle($schema);
        }

        return $schema->refresh();
    }

    protected function userSpec(): SchemaSpec
    {
        $data = $this->userSchemaData();

        return new SchemaSpec($data['name'], $data['method'], $data['path'], $data['success_status'],
            array_map(fn (array $f) => $this->field($f), $data['fields']));
    }

    /** @param array<string, mixed> $field */
    protected function spec(array $field, int $status = 201): SchemaSpec
    {
        return new SchemaSpec('Spec', 'POST', '/api/spec', $status, [$this->field($field)]);
    }

    /** @param array<string, mixed> $field */
    protected function field(array $field): FieldSpec
    {
        return new FieldSpec(
            name: $field['name'] ?? 'value',
            type: FieldType::from($field['type']),
            required: $field['required'] ?? false,
            unique: $field['unique'] ?? false,
            min: isset($field['min']) ? (string) $field['min'] : null,
            max: isset($field['max']) ? (string) $field['max'] : null,
            minLength: $field['min_length'] ?? null,
            maxLength: $field['max_length'] ?? null,
            pattern: $field['pattern'] ?? null,
            sample: $field['sample'] ?? null,
            enumValues: $field['enum_values'] ?? [],
        );
    }
}
