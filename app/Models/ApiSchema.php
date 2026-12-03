<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Generation\FieldSpec;
use App\Services\Generation\SchemaSpec;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApiSchema extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'kind', 'method', 'path', 'success_status'];

    protected function casts(): array
    {
        return [
            'success_status' => 'integer',
            'definition_version' => 'integer',
            'generated_version' => 'integer',
            'generated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fields(): HasMany
    {
        return $this->hasMany(SchemaField::class)->orderBy('position');
    }

    public function cases(): HasMany
    {
        return $this->hasMany(GeneratedCase::class, 'api_schema_id')->orderBy('position')->orderBy('id');
    }

    public function toSpec(): SchemaSpec
    {
        return new SchemaSpec(
            name: $this->name,
            method: $this->method,
            path: $this->path,
            successStatus: $this->success_status,
            fields: $this->fields->map(fn (SchemaField $f): FieldSpec => FieldSpec::fromModel($f))->values()->all(),
        );
    }

    public function hasGenerated(): bool
    {
        return $this->generated_version !== null;
    }

    /** True when the field list changed after the last generation run. */
    public function isStale(): bool
    {
        return $this->hasGenerated() && $this->generated_version !== $this->definition_version;
    }
}
