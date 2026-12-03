<?php

declare(strict_types=1);

namespace App\Enums;

enum FieldType: string
{
    case String = 'string';
    case Integer = 'integer';
    case Decimal = 'decimal';
    case Email = 'email';
    case Phone = 'phone';
    case Date = 'date';
    case Boolean = 'boolean';
    case Enum = 'enum';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function supportsLength(): bool
    {
        return $this === self::String || $this === self::Email;
    }

    public function supportsRange(): bool
    {
        return in_array($this, [self::Integer, self::Decimal, self::Date], true);
    }

    public function supportsPattern(): bool
    {
        return $this === self::String;
    }

    public function supportsUnique(): bool
    {
        return in_array($this, [self::String, self::Integer, self::Email, self::Phone], true);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(static fn (self $t): string => $t->value, self::cases());
    }
}
