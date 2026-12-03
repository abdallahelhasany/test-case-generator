<?php

declare(strict_types=1);

namespace App\Services\Generation;

use App\Enums\CaseCategory;

final readonly class CaseSpec
{
    public function __construct(
        public ?string $field,
        public CaseCategory $category,
        public string $title,
        public mixed $value,
        public bool $omitted,
        public bool $accepted,
        public int $expectedStatus,
        public string $reason,
        public bool $needsExisting = false,
    ) {}

    public function fingerprint(): string
    {
        return self::fingerprintFor($this->field, $this->category->value, $this->value, $this->omitted);
    }

    public static function fingerprintFor(?string $field, string $category, mixed $value, bool $omitted): string
    {
        return sha1(json_encode([$field, $category, $omitted ? null : $value, $omitted], JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION));
    }
}
