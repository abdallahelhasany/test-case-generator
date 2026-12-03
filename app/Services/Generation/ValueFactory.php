<?php

declare(strict_types=1);

namespace App\Services\Generation;

use App\Enums\FieldType;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;

/** Builds the known-good baseline value for a field and for a whole payload. */
final class ValueFactory
{
    public const DEFAULT_DATE = '2026-01-15';

    public const BASE_EMAIL = 'user@example.com';

    public const BASE_EMAIL_DOMAIN = '@example.com';

    public const BASE_PHONE = '+201001234567';

    public const BASE_TEXT = 'Sample value';

    /** @return array<string, mixed> */
    public function payload(SchemaSpec $schema): array
    {
        $payload = [];
        foreach ($schema->fields as $field) {
            $payload[$field->name] = $this->valid($field);
        }

        return $payload;
    }

    public function valid(FieldSpec $field): mixed
    {
        return match ($field->type) {
            FieldType::String => $this->string($field),
            FieldType::Integer => $this->integer($field),
            FieldType::Decimal => $this->decimal($field),
            FieldType::Email => self::BASE_EMAIL,
            FieldType::Phone => self::BASE_PHONE,
            FieldType::Date => $this->date($field),
            FieldType::Boolean => true,
            FieldType::Enum => $field->enumValues[0],
        };
    }

    public function filler(int $length): string
    {
        return str_repeat('a', max(0, $length));
    }

    public function emailOfLength(int $length): string
    {
        return $this->filler($length - strlen(self::BASE_EMAIL_DOMAIN)).self::BASE_EMAIL_DOMAIN;
    }

    public function scale(string $number): int
    {
        return (int) round((float) $number * 100);
    }

    private function string(FieldSpec $field): string
    {
        if ($field->sample !== null && $field->sample !== '') {
            return $field->sample;
        }
        $target = match (true) {
            $field->minLength !== null && $field->maxLength !== null => intdiv($field->minLength + $field->maxLength, 2),
            $field->minLength !== null => max($field->minLength, strlen(self::BASE_TEXT)),
            $field->maxLength !== null => min($field->maxLength, strlen(self::BASE_TEXT)),
            default => strlen(self::BASE_TEXT),
        };
        if ($target <= strlen(self::BASE_TEXT)) {
            return substr(self::BASE_TEXT, 0, $target);
        }

        return self::BASE_TEXT.str_repeat('x', $target - strlen(self::BASE_TEXT));
    }

    private function integer(FieldSpec $field): int
    {
        $min = $field->min !== null ? (int) $field->min : null;
        $max = $field->max !== null ? (int) $field->max : null;

        return match (true) {
            $min !== null && $max !== null => (int) floor(($min + $max) / 2),
            $min !== null => $min + 1,
            $max !== null => $max - 1,
            default => 42,
        };
    }

    private function decimal(FieldSpec $field): float
    {
        $min = $field->min !== null ? $this->scale($field->min) : null;
        $max = $field->max !== null ? $this->scale($field->max) : null;
        $scaled = match (true) {
            $min !== null && $max !== null => (int) floor(($min + $max) / 2),
            $min !== null => $min + 100,
            $max !== null => $max - 100,
            default => 4999,
        };

        return $scaled / 100;
    }

    private function date(FieldSpec $field): string
    {
        $min = $field->min !== null ? $this->parseDate($field->min) : null;
        $max = $field->max !== null ? $this->parseDate($field->max) : null;
        $day = match (true) {
            $min !== null && $max !== null => $min->add(new DateInterval('P'.intdiv((int) $min->diff($max)->format('%r%a'), 2).'D')),
            $min !== null => $min->add(new DateInterval('P30D')),
            $max !== null => $max->sub(new DateInterval('P30D')),
            default => $this->parseDate(self::DEFAULT_DATE),
        };

        return $day->format('Y-m-d');
    }

    public function parseDate(string $date): DateTimeImmutable
    {
        return new DateTimeImmutable($date.' 00:00:00', new DateTimeZone('UTC'));
    }
}
