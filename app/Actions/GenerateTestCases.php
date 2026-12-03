<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\ApiSchema;
use App\Models\GeneratedCase;
use App\Services\Generation\TestCaseGenerator;
use Illuminate\Support\Facades\DB;

final class GenerateTestCases
{
    public function __construct(private readonly TestCaseGenerator $generator) {}

    /**
     * Regenerate the schema's cases without losing human work.
     * Untouched generated cases are replaced. Edited and manual cases stay, and a generated case
     * the user already edited is not created a second time. Exclusions made on generated cases
     * are carried over to the regenerated ones.
     *
     * @return array{created: int, kept: int, removed: int}
     */
    public function handle(ApiSchema $schema): array
    {
        $schema->load('fields');
        $generated = $this->generator->generate($schema->toSpec());

        return DB::transaction(function () use ($schema, $generated): array {
            $schema->load('cases');

            $excludedPrints = $schema->cases
                ->where('source', GeneratedCase::SOURCE_GENERATED)
                ->where('excluded', true)
                ->pluck('fingerprint')
                ->filter()
                ->all();

            $stale = $schema->cases->where('source', GeneratedCase::SOURCE_GENERATED);
            $removed = $stale->count();
            GeneratedCase::query()->whereIn('id', $stale->pluck('id'))->delete();

            $kept = $schema->cases->where('source', '!=', GeneratedCase::SOURCE_GENERATED);
            $keptPrints = $kept->pluck('fingerprint')->filter()->all();
            $position = (int) ($kept->max('position') ?? -1) + 1;

            $created = 0;
            foreach ($generated as $case) {
                $print = $case->fingerprint();
                if (in_array($print, $keptPrints, true)) {
                    continue;
                }
                $schema->cases()->create([
                    'field_name' => $case->field,
                    'category' => $case->category,
                    'title' => $case->title,
                    'input_value' => $case->omitted ? null : GeneratedCase::encode($case->value),
                    'omitted' => $case->omitted,
                    'accepted' => $case->accepted,
                    'expected_status' => $case->expectedStatus,
                    'reason' => $case->reason,
                    'needs_existing' => $case->needsExisting,
                    'excluded' => in_array($print, $excludedPrints, true),
                    'source' => GeneratedCase::SOURCE_GENERATED,
                    'fingerprint' => $print,
                    'position' => $position++,
                ]);
                $created++;
            }

            $schema->forceFill([
                'generated_version' => $schema->definition_version,
                'generated_at' => now(),
            ])->save();

            return ['created' => $created, 'kept' => $kept->count(), 'removed' => $removed];
        });
    }
}
