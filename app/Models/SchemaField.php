<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\FieldType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchemaField extends Model
{
    protected $fillable = [
        'name', 'type', 'required', 'is_unique', 'min_value', 'max_value', 'min_length',
        'max_length', 'pattern', 'sample', 'enum_values', 'position',
    ];

    protected function casts(): array
    {
        return [
            'type' => FieldType::class,
            'required' => 'boolean',
            'is_unique' => 'boolean',
            'min_length' => 'integer',
            'max_length' => 'integer',
            'enum_values' => 'array',
        ];
    }

    public function schema(): BelongsTo
    {
        return $this->belongsTo(ApiSchema::class, 'api_schema_id');
    }
}
