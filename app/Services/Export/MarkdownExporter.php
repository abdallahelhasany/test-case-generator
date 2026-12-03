<?php

declare(strict_types=1);

namespace App\Services\Export;

use App\Enums\CaseCategory;
use App\Models\ApiSchema;
use App\Models\GeneratedCase;
use App\Services\CoverageAnalyzer;
use App\Services\Generation\LaravelRules;

final class MarkdownExporter
{
    public function __construct(private readonly CoverageAnalyzer $coverage) {}

    public function export(ApiSchema $schema): string
    {
        $schema->load('fields', 'cases');
        $spec = $schema->toSpec();
        $cover = $this->coverage->analyze($schema);

        $md = "# Test plan: {$schema->name}\n\n";
        $md .= "`{$schema->method} {$schema->path}` - success status {$schema->success_status}, rejected input 422.\n\n";

        $md .= "## Fields\n\n| Field | Type | Rules |\n| --- | --- | --- |\n";
        foreach ($spec->fields as $field) {
            $rules = implode(', ', LaravelRules::for($field)).($field->unique ? ', unique' : '');
            $md .= "| {$field->name} | {$field->type->value} | ".$this->cell($rules)." |\n";
        }

        $md .= "\n## Coverage\n\n";
        $md .= "{$cover['included']} cases included, {$cover['excluded']} excluded. {$cover['percent']}% of applicable field and class cells are covered.\n\n";
        $md .= "| Field | Valid | Boundary | Invalid | Missing |\n| --- | --- | --- | --- | --- |\n";
        foreach ($cover['fields'] as $row) {
            $cells = array_map(
                static fn (string $class): string => $row['status'][$class] === CoverageAnalyzer::NA ? 'n/a' : $row['counts'][$class].' ('.$row['status'][$class].')',
                CaseCategory::values(),
            );
            $md .= "| {$row['name']} | ".implode(' | ', $cells)." |\n";
        }

        $included = $schema->cases->where('excluded', false);
        $number = 0;
        foreach (CaseCategory::cases() as $category) {
            $group = $included->where('category', $category)->values();
            $md .= "\n## {$category->label()} ({$group->count()})\n\n";
            if ($group->isEmpty()) {
                $md .= "No cases in this class.\n";

                continue;
            }
            $md .= "| # | Field | Case | Input | Expected | Status | Reason |\n| --- | --- | --- | --- | --- | --- | --- |\n";
            foreach ($group as $case) {
                /** @var GeneratedCase $case */
                $number++;
                $md .= sprintf(
                    "| %d | %s | %s | %s | %s | %d | %s |\n",
                    $number,
                    $case->field_name ?? '-',
                    $this->cell($case->title),
                    $this->cell('`'.ValueRenderer::display($case).'`'),
                    $case->accepted ? 'accepted' : 'rejected',
                    $case->expected_status,
                    $this->cell($case->reason),
                );
            }
        }

        return $md;
    }

    private function cell(string $text): string
    {
        return str_replace(['|', "\n", "\r"], ['\\|', ' ', ' '], $text);
    }
}
