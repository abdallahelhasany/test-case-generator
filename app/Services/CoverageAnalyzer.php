<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CaseCategory;
use App\Models\ApiSchema;
use App\Models\GeneratedCase;
use App\Services\Generation\FieldSpec;

/**
 * Counts included (non-excluded) cases per field and per class and flags thin spots.
 * A cell is "none" with no case, "thin" with exactly one, "covered" with two or more,
 * and "n/a" when the class does not apply to the field (boundary without constraints).
 */
final class CoverageAnalyzer
{
    public const NA = 'n/a';

    public const NONE = 'none';

    public const THIN = 'thin';

    public const COVERED = 'covered';

    /**
     * @return array{
     *     total: int, included: int, excluded: int,
     *     by_class: array<string, int>, by_source: array<string, int>,
     *     fields: list<array{name: string, counts: array<string, int>, status: array<string, string>}>,
     *     applicable_cells: int, covered_cells: int, percent: int, thin: list<string>, gaps: list<string>
     * }
     */
    public function analyze(ApiSchema $schema): array
    {
        $schema->load('fields', 'cases');
        $cases = $schema->cases;
        $included = $cases->where('excluded', false);

        $byClass = array_fill_keys(CaseCategory::values(), 0);
        foreach ($included as $case) {
            $byClass[$case->category->value]++;
        }
        $bySource = [
            GeneratedCase::SOURCE_GENERATED => $included->where('source', GeneratedCase::SOURCE_GENERATED)->count(),
            GeneratedCase::SOURCE_EDITED => $included->where('source', GeneratedCase::SOURCE_EDITED)->count(),
            GeneratedCase::SOURCE_MANUAL => $included->where('source', GeneratedCase::SOURCE_MANUAL)->count(),
        ];

        $rows = [];
        $applicable = 0;
        $covered = 0;
        $thin = [];
        $gaps = [];
        foreach ($schema->fields as $field) {
            $spec = FieldSpec::fromModel($field);
            $counts = array_fill_keys(CaseCategory::values(), 0);
            foreach ($included->where('field_name', $field->name) as $case) {
                $counts[$case->category->value]++;
            }
            $status = [];
            foreach (CaseCategory::cases() as $category) {
                $key = $category->value;
                if ($category === CaseCategory::Boundary && ! $spec->hasBoundaries()) {
                    $status[$key] = self::NA;

                    continue;
                }
                $applicable++;
                $status[$key] = match (true) {
                    $counts[$key] === 0 => self::NONE,
                    $counts[$key] === 1 => self::THIN,
                    default => self::COVERED,
                };
                if ($status[$key] !== self::NONE) {
                    $covered++;
                }
                if ($status[$key] === self::THIN) {
                    $thin[] = "{$field->name}: {$key}";
                }
                if ($status[$key] === self::NONE) {
                    $gaps[] = "{$field->name}: {$key}";
                }
            }
            $rows[] = ['name' => $field->name, 'counts' => $counts, 'status' => $status];
        }

        return [
            'total' => $cases->count(),
            'included' => $included->count(),
            'excluded' => $cases->count() - $included->count(),
            'by_class' => $byClass,
            'by_source' => $bySource,
            'fields' => $rows,
            'applicable_cells' => $applicable,
            'covered_cells' => $covered,
            'percent' => $applicable === 0 ? 0 : (int) round($covered / $applicable * 100),
            'thin' => $thin,
            'gaps' => $gaps,
        ];
    }
}
