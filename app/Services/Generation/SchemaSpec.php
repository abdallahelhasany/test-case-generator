<?php

declare(strict_types=1);

namespace App\Services\Generation;

final readonly class SchemaSpec
{
    /** @param list<FieldSpec> $fields */
    public function __construct(
        public string $name,
        public string $method,
        public string $path,
        public int $successStatus,
        public array $fields,
    ) {}

    public function field(string $name): ?FieldSpec
    {
        foreach ($this->fields as $field) {
            if ($field->name === $name) {
                return $field;
            }
        }

        return null;
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'method' => $this->method,
            'path' => $this->path,
            'success_status' => $this->successStatus,
            'fields' => array_map(static fn (FieldSpec $f): array => $f->toArray(), $this->fields),
        ];
    }
}
