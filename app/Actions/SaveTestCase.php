<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\ApiSchema;
use App\Models\GeneratedCase;
use Illuminate\Support\Facades\DB;

final class SaveTestCase
{
    /**
     * Add a manual case or edit an existing one. Editing a generated case marks it as edited,
     * so it is kept (and not duplicated) when the schema is regenerated.
     *
     * @param  array<string, mixed>  $data  validated input from CaseRequest
     */
    public function handle(ApiSchema $schema, ?GeneratedCase $case, array $data): GeneratedCase
    {
        return DB::transaction(function () use ($schema, $case, $data): GeneratedCase {
            $omitted = (bool) ($data['omitted'] ?? false);
            $attributes = [
                'field_name' => ($data['field_name'] ?? null) ?: null,
                'category' => $data['category'],
                'title' => $data['title'],
                'omitted' => $omitted,
                'input_value' => $omitted ? null : GeneratedCase::encode($this->parse($data['value'] ?? '')),
                'accepted' => (bool) $data['accepted'],
                'expected_status' => (int) $data['expected_status'],
                'reason' => $data['reason'],
                'needs_existing' => (bool) ($data['needs_existing'] ?? false),
            ];

            if ($case === null) {
                return $schema->cases()->create($attributes + [
                    'source' => GeneratedCase::SOURCE_MANUAL,
                    'position' => (int) ($schema->cases()->max('position') ?? -1) + 1,
                ]);
            }

            if ($case->source === GeneratedCase::SOURCE_GENERATED) {
                $attributes['source'] = GeneratedCase::SOURCE_EDITED;
            }
            $case->update($attributes);

            return $case->refresh();
        });
    }

    /** Read the typed text as a JSON literal (19, true, null, "text"), otherwise as plain text. */
    public function parse(string $text): mixed
    {
        $trimmed = trim($text);
        if ($trimmed !== '') {
            $decoded = json_decode($trimmed, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
        }

        return $text;
    }
}
