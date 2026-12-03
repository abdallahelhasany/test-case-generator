<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\ApiSchema;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SaveSchema
{
    /**
     * Create or update a schema together with its ordered field list.
     * Updating bumps the definition version only when the definition really changed,
     * which is what marks the generated cases as stale.
     *
     * @param  array<string, mixed>  $data  validated input from SchemaRequest
     */
    public function handle(User $user, ?ApiSchema $schema, array $data): ApiSchema
    {
        return DB::transaction(function () use ($user, $schema, $data): ApiSchema {
            $attributes = [
                'name' => $data['name'],
                'kind' => $data['kind'],
                'method' => $data['method'],
                'path' => $data['path'],
                'success_status' => (int) $data['success_status'],
            ];

            if ($schema === null) {
                $schema = $user->schemas()->create($attributes);
                $before = null;
            } else {
                $schema->loadMissing('fields');
                $before = json_encode($schema->toSpec()->toArray());
                $schema->update($attributes);
                $schema->fields()->delete();
            }

            foreach (array_values($data['fields']) as $position => $field) {
                $schema->fields()->create([
                    'name' => $field['name'],
                    'type' => $field['type'],
                    'required' => (bool) ($field['required'] ?? false),
                    'is_unique' => (bool) ($field['unique'] ?? false),
                    'min_value' => $field['min'] ?? null,
                    'max_value' => $field['max'] ?? null,
                    'min_length' => $field['min_length'] ?? null,
                    'max_length' => $field['max_length'] ?? null,
                    'pattern' => $field['pattern'] ?? null,
                    'sample' => $field['sample'] ?? null,
                    'enum_values' => $field['enum_values'] ?? null,
                    'position' => $position,
                ]);
            }

            $schema->unsetRelation('fields');
            if ($before !== null) {
                $schema->load('fields');
                if (json_encode($schema->toSpec()->toArray()) !== $before) {
                    $schema->increment('definition_version');
                }
            }

            return $schema->refresh();
        });
    }
}
