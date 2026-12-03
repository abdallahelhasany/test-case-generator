<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CaseCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeneratedCase extends Model
{
    public const SOURCE_GENERATED = 'generated';

    public const SOURCE_EDITED = 'edited';

    public const SOURCE_MANUAL = 'manual';

    protected $table = 'test_cases';

    protected $fillable = [
        'field_name', 'category', 'title', 'input_value', 'omitted', 'accepted', 'expected_status',
        'reason', 'needs_existing', 'excluded', 'source', 'fingerprint', 'position',
    ];

    protected function casts(): array
    {
        return [
            'category' => CaseCategory::class,
            'omitted' => 'boolean',
            'accepted' => 'boolean',
            'needs_existing' => 'boolean',
            'excluded' => 'boolean',
            'expected_status' => 'integer',
        ];
    }

    public function schema(): BelongsTo
    {
        return $this->belongsTo(ApiSchema::class, 'api_schema_id');
    }

    /** The value that is sent for the field. Meaningless when the case omits the field. */
    public function value(): mixed
    {
        return $this->input_value === null ? null : json_decode($this->input_value, true);
    }

    public static function encode(mixed $value): string
    {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
    }
}
