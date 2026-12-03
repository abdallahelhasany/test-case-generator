<?php

declare(strict_types=1);

namespace App\Enums;

enum CaseCategory: string
{
    case Valid = 'valid';
    case Boundary = 'boundary';
    case Invalid = 'invalid';
    case Missing = 'missing';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function rank(): int
    {
        return match ($this) {
            self::Valid => 0,
            self::Boundary => 1,
            self::Invalid => 2,
            self::Missing => 3,
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $c): string => $c->value, self::cases());
    }
}
