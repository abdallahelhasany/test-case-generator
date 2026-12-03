<?php

declare(strict_types=1);

namespace App\Services\Generation;

use App\Enums\CaseCategory;

/** Collects generated cases, fixing the expected status from the outcome and dropping duplicates. */
final class CaseCollector
{
    public const INVALID_STATUS = 422;

    /** @var array<string, CaseSpec> */
    private array $cases = [];

    public function __construct(private readonly int $successStatus) {}

    public function valid(FieldSpec $field, string $title, mixed $value, string $reason): void
    {
        $this->add($field, CaseCategory::Valid, $title, $value, false, true, $reason);
    }

    public function boundary(FieldSpec $field, string $title, mixed $value, bool $accepted, string $reason): void
    {
        $this->add($field, CaseCategory::Boundary, $title, $value, false, $accepted, $reason);
    }

    public function invalid(FieldSpec $field, string $title, mixed $value, string $reason, bool $needsExisting = false): void
    {
        $this->add($field, CaseCategory::Invalid, $title, $value, false, false, $reason, $needsExisting);
    }

    public function missing(FieldSpec $field, string $title, mixed $value, bool $omitted, bool $accepted, string $reason): void
    {
        $this->add($field, CaseCategory::Missing, $title, $value, $omitted, $accepted, $reason);
    }

    /** @return list<CaseSpec> cases ordered by category, then by the order the fields were given */
    public function all(): array
    {
        $indexed = array_values($this->cases);
        $order = array_flip(array_keys($indexed));
        usort($indexed, static fn (CaseSpec $a, CaseSpec $b): int => [$a->category->rank(), $order[$a->fingerprint()] ?? 0]
            <=> [$b->category->rank(), $order[$b->fingerprint()] ?? 0]);

        return $indexed;
    }

    private function add(FieldSpec $field, CaseCategory $category, string $title, mixed $value, bool $omitted, bool $accepted, string $reason, bool $needsExisting = false): void
    {
        $case = new CaseSpec(
            field: $field->name,
            category: $category,
            title: $title,
            value: $omitted ? null : $value,
            omitted: $omitted,
            accepted: $accepted,
            expectedStatus: $accepted ? $this->successStatus : self::INVALID_STATUS,
            reason: $reason,
            needsExisting: $needsExisting,
        );
        $this->cases[$case->fingerprint()] ??= $case;
    }
}
