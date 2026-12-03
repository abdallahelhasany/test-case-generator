<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\FieldType;
use DateTimeImmutable;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class SchemaRequest extends FormRequest
{
    public function authorize(): bool
    {
        $schema = $this->route('schema');

        return $this->user() !== null && ($schema === null || $this->user()->can('update', $schema));
    }

    protected function prepareForValidation(): void
    {
        $fields = [];
        foreach ((array) $this->input('fields', []) as $row) {
            if (! is_array($row)) {
                continue;
            }
            $enum = $row['enum_values'] ?? null;
            if (is_string($enum)) {
                $enum = array_values(array_filter(array_map('trim', explode(',', $enum)), static fn (string $v): bool => $v !== ''));
            }
            foreach (['min', 'max', 'min_length', 'max_length', 'pattern', 'sample'] as $key) {
                if (($row[$key] ?? null) === '') {
                    $row[$key] = null;
                }
            }
            $row['enum_values'] = $enum === [] ? null : $enum;
            $row['required'] = filter_var($row['required'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $row['unique'] = filter_var($row['unique'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $fields[] = $row;
        }
        $this->merge(['fields' => $fields]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'kind' => ['required', 'in:endpoint,form'],
            'method' => ['required', 'in:POST,PUT,PATCH'],
            'path' => ['required', 'string', 'max:200', 'regex:#^/\S*$#'],
            'success_status' => ['required', 'integer', 'in:200,201,202,204'],
            'fields' => ['required', 'array', 'min:1', 'max:'.config('testcases.max_fields')],
            'fields.*.name' => ['required', 'string', 'max:64', 'regex:/^[a-z][a-z0-9_]*$/', 'distinct'],
            'fields.*.type' => ['required', 'in:'.implode(',', FieldType::values())],
            'fields.*.required' => ['boolean'],
            'fields.*.unique' => ['boolean'],
            'fields.*.min' => ['nullable', 'string', 'max:32'],
            'fields.*.max' => ['nullable', 'string', 'max:32'],
            'fields.*.min_length' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'fields.*.max_length' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'fields.*.pattern' => ['nullable', 'string', 'max:255'],
            'fields.*.sample' => ['nullable', 'string', 'max:255'],
            'fields.*.enum_values' => ['nullable', 'array', 'max:20'],
            'fields.*.enum_values.*' => ['string', 'max:64', 'regex:/^[A-Za-z0-9 _.\-]+$/', 'distinct'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'fields.required' => 'Add at least one field.',
            'fields.min' => 'Add at least one field.',
            'fields.*.name.regex' => 'Field names are lowercase snake_case, for example first_name.',
            'fields.*.name.distinct' => 'Field names must be unique within the schema.',
            'path.regex' => 'The path must start with a slash and contain no spaces.',
            'fields.*.enum_values.*.regex' => 'Enum values may use letters, digits, spaces, dots, dashes and underscores. No commas.',
        ];
    }

    /** @return array<int, callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            foreach ((array) $this->input('fields', []) as $i => $row) {
                $type = FieldType::tryFrom((string) ($row['type'] ?? ''));
                if ($type === null) {
                    continue;
                }
                $this->checkField($validator, "fields.{$i}", $row, $type);
            }
        }];
    }

    /** @param array<string, mixed> $row */
    private function checkField(Validator $validator, string $key, array $row, FieldType $type): void
    {
        $fail = static fn (string $attr, string $message) => $validator->errors()->add("{$key}.{$attr}", $message);

        if (! $type->supportsRange()) {
            foreach (['min', 'max'] as $attr) {
                if ($row[$attr] ?? null) {
                    $fail($attr, "{$attr} does not apply to {$type->value} fields.");
                }
            }
        }
        if (! $type->supportsLength()) {
            foreach (['min_length', 'max_length'] as $attr) {
                if (($row[$attr] ?? null) !== null) {
                    $fail($attr, "Length limits do not apply to {$type->value} fields.");
                }
            }
        }
        if (! $type->supportsPattern()) {
            foreach (['pattern', 'sample'] as $attr) {
                if (($row[$attr] ?? null) !== null) {
                    $fail($attr, "A pattern does not apply to {$type->value} fields.");
                }
            }
        }
        if (! empty($row['unique']) && ! $type->supportsUnique()) {
            $fail('unique', "unique does not apply to {$type->value} fields.");
        }
        if ($type !== FieldType::Enum && ! empty($row['enum_values'])) {
            $fail('enum_values', 'Allowed values only apply to enum fields.');
        }

        match ($type) {
            FieldType::Integer => $this->checkNumbers($row, $fail, '/^-?\d{1,9}$/', 'a whole number up to 9 digits'),
            FieldType::Decimal => $this->checkNumbers($row, $fail, '/^-?\d{1,7}(\.\d{1,2})?$/', 'a number with at most 2 decimals'),
            FieldType::Date => $this->checkDates($row, $fail),
            FieldType::String => $this->checkString($row, $fail),
            FieldType::Email => $this->checkEmail($row, $fail),
            FieldType::Enum => $this->checkEnum($row, $fail),
            default => null,
        };
    }

    /** @param array<string, mixed> $row */
    private function checkNumbers(array $row, callable $fail, string $regex, string $hint): void
    {
        $ok = true;
        foreach (['min', 'max'] as $attr) {
            if (($row[$attr] ?? null) !== null && preg_match($regex, (string) $row[$attr]) !== 1) {
                $fail($attr, "{$attr} must be {$hint}.");
                $ok = false;
            }
        }
        if ($ok && ($row['min'] ?? null) !== null && ($row['max'] ?? null) !== null && (float) $row['min'] > (float) $row['max']) {
            $fail('min', 'min cannot be greater than max.');
        }
    }

    /** @param array<string, mixed> $row */
    private function checkDates(array $row, callable $fail): void
    {
        $parsed = [];
        foreach (['min', 'max'] as $attr) {
            $value = $row[$attr] ?? null;
            if ($value === null) {
                continue;
            }
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $value);
            if ($date === false || $date->format('Y-m-d') !== $value || (int) $date->format('Y') < 1900 || (int) $date->format('Y') > 2200) {
                $fail($attr, "{$attr} must be a real date written as YYYY-MM-DD between 1900 and 2200.");

                continue;
            }
            $parsed[$attr] = $date;
        }
        if (isset($parsed['min'], $parsed['max']) && $parsed['min'] > $parsed['max']) {
            $fail('min', 'min cannot be after max.');
        }
    }

    /** @param array<string, mixed> $row */
    private function checkString(array $row, callable $fail): void
    {
        $min = $row['min_length'] ?? null;
        $max = $row['max_length'] ?? null;
        if ($min !== null && $max !== null && (int) $min > (int) $max) {
            $fail('min_length', 'min_length cannot be greater than max_length.');
        }
        $pattern = $row['pattern'] ?? null;
        $sample = $row['sample'] ?? null;
        if ($pattern === null) {
            if ($sample !== null) {
                $fail('sample', 'A sample only makes sense together with a pattern.');
            }

            return;
        }
        if (@preg_match($pattern, '') === false) {
            $fail('pattern', 'The pattern is not a valid regular expression. Include delimiters, for example /^[A-Z]{3}$/.');

            return;
        }
        if ($sample === null) {
            $fail('sample', 'Give one example value that matches the pattern, so valid cases can be generated.');

            return;
        }
        if (preg_match($pattern, (string) $sample) !== 1) {
            $fail('sample', 'The sample does not match the pattern.');
        }
        $length = mb_strlen((string) $sample);
        if (($min !== null && $length < (int) $min) || ($max !== null && $length > (int) $max)) {
            $fail('sample', 'The sample must also respect the length limits.');
        }
    }

    /** @param array<string, mixed> $row */
    private function checkEmail(array $row, callable $fail): void
    {
        $max = $row['max_length'] ?? null;
        if ($max !== null && ((int) $max < 20 || (int) $max > 254)) {
            $fail('max_length', 'An email max length must be between 20 and 254.');
        }
    }

    /** @param array<string, mixed> $row */
    private function checkEnum(array $row, callable $fail): void
    {
        if (empty($row['enum_values'])) {
            $fail('enum_values', 'List the allowed values, separated by commas.');
        }
    }
}
