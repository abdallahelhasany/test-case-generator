<?php

declare(strict_types=1);

namespace App\Services\Generation;

use App\Enums\FieldType;
use App\Models\SchemaField;

final readonly class FieldSpec
{
    /** @param list<string> $enumValues */
    public function __construct(
        public string $name,
        public FieldType $type,
        public bool $required = false,
        public bool $unique = false,
        public ?string $min = null,
        public ?string $max = null,
        public ?int $minLength = null,
        public ?int $maxLength = null,
        public ?string $pattern = null,
        public ?string $sample = null,
        public array $enumValues = [],
    ) {}

    public static function fromModel(SchemaField $field): self
    {
        return new self(
            name: $field->name,
            type: $field->type,
            required: $field->required,
            unique: $field->is_unique,
            min: $field->min_value,
            max: $field->max_value,
            minLength: $field->min_length,
            maxLength: $field->max_length,
            pattern: $field->pattern,
            sample: $field->sample,
            enumValues: array_values($field->enum_values ?? []),
        );
    }

    /** Whether boundary cases apply to this field. */
    public function hasBoundaries(): bool
    {
        return match ($this->type) {
            FieldType::String => $this->pattern === null && ($this->minLength !== null || $this->maxLength !== null),
            FieldType::Email => $this->maxLength !== null,
            FieldType::Integer, FieldType::Decimal, FieldType::Date => $this->min !== null || $this->max !== null,
            FieldType::Phone => true,
            FieldType::Boolean, FieldType::Enum => false,
        };
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'type' => $this->type->value,
            'required' => $this->required,
            'unique' => $this->unique,
            'min' => $this->min,
            'max' => $this->max,
            'min_length' => $this->minLength,
            'max_length' => $this->maxLength,
            'pattern' => $this->pattern,
            'sample' => $this->sample,
            'enum_values' => $this->enumValues,
        ];
    }
}
