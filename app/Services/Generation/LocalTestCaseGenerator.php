<?php

declare(strict_types=1);

namespace App\Services\Generation;

use App\Enums\FieldType;
use Closure;

/**
 * Deterministic, constraint-driven generator. No randomness, no network, no model.
 * The same schema always produces the same cases in the same order.
 */
final class LocalTestCaseGenerator implements TestCaseGenerator
{
    private const INVALID_EMAILS = [
        'plainaddress' => 'has no @ sign',
        '@example.com' => 'has no local part',
        'user@' => 'has no domain',
        'user@@example.com' => 'has two @ signs',
        'user name@example.com' => 'contains a space',
    ];

    private const INVALID_DATES = [
        'not-a-date' => 'is not a date',
        '2026-02-30' => 'is a calendar date that does not exist',
        '31/12/2026' => 'is not in Y-m-d format',
        '2026-13-01' => 'has month 13',
    ];

    private const PATTERN_PROBES = ['!!!', 'invalid', '000', 'zzz-zzz', ' ', 'lowercase only', '#'];

    public function __construct(private readonly ValueFactory $values) {}

    public function generate(SchemaSpec $schema): array
    {
        $collector = new CaseCollector($schema->successStatus);
        foreach ($schema->fields as $field) {
            $this->validCases($field, $collector);
            $this->boundaryCases($field, $collector);
            $this->invalidCases($field, $collector);
            $this->missingCases($field, $collector);
        }

        return $collector->all();
    }

    private function validCases(FieldSpec $f, CaseCollector $c): void
    {
        $name = $f->name;
        switch ($f->type) {
            case FieldType::Enum:
                foreach ($f->enumValues as $value) {
                    $c->valid($f, "allowed value \"{$value}\"", $value, "\"{$value}\" is in the allowed set for {$name}");
                }
                break;
            case FieldType::Boolean:
                $c->valid($f, 'true', true, "{$name} accepts true");
                $c->valid($f, 'false', false, "{$name} accepts false");
                break;
            default:
                $value = $this->values->valid($f);
                $c->valid($f, 'typical valid value', $value, "a normal {$f->type->value} value satisfies every constraint on {$name}");
        }

        if ($f->type === FieldType::Email) {
            $c->valid($f, 'plus-tagged address', 'user+tag@example.com', 'a plus tag in the local part is a valid email');
        }
        if ($f->type === FieldType::Phone) {
            $c->valid($f, 'national format without plus', '01001234567', 'the leading plus is optional');
        }
        if ($f->type === FieldType::String && $f->pattern === null) {
            $arabic = 'عبدالله';
            $length = mb_strlen($arabic);
            if (($f->minLength === null || $length >= $f->minLength) && ($f->maxLength === null || $length <= $f->maxLength)) {
                $c->valid($f, 'Arabic text', $arabic, "length is counted in characters, so {$length} Arabic characters fit");
            }
        }
        if ($f->unique) {
            // The baseline is already the unique-value happy path; the duplicate lives in invalidCases().
            $c->valid($f, 'first use of a unique value', $this->values->valid($f), "{$name} is unique, so a value nobody has used yet is accepted");
        }
    }

    private function boundaryCases(FieldSpec $f, CaseCollector $c): void
    {
        if (! $f->hasBoundaries()) {
            return;
        }
        $name = $f->name;

        switch ($f->type) {
            case FieldType::String:
                $this->rangeCases($f, $c, $f->minLength, $f->maxLength, true, 0,
                    fn (int $n): string => $this->values->filler($n),
                    fn (int $n): string => $n === 1 ? '1 character' : "{$n} characters",
                    fn (string $bound): string => "{$bound} characters");
                break;
            case FieldType::Email:
                $this->rangeCases($f, $c, null, $f->maxLength, true, 13,
                    fn (int $n): string => $this->values->emailOfLength($n),
                    fn (int $n): string => "{$n} characters",
                    fn (string $bound): string => "{$bound} characters");
                break;
            case FieldType::Integer:
                $this->rangeCases($f, $c,
                    $f->min !== null ? (int) $f->min : null,
                    $f->max !== null ? (int) $f->max : null,
                    true, null,
                    static fn (int $n): int => $n,
                    static fn (int $n): string => (string) $n,
                    static fn (string $bound): string => $bound);
                break;
            case FieldType::Decimal:
                $this->rangeCases($f, $c,
                    $f->min !== null ? $this->values->scale($f->min) : null,
                    $f->max !== null ? $this->values->scale($f->max) : null,
                    true, null,
                    static fn (int $n): float => $n / 100,
                    static fn (int $n): string => number_format($n / 100, 2, '.', ''),
                    static fn (string $bound): string => number_format((float) $bound, 2, '.', ''));
                break;
            case FieldType::Date:
                $this->rangeCases($f, $c,
                    $f->min !== null ? $this->dayNumber($f->min) : null,
                    $f->max !== null ? $this->dayNumber($f->max) : null,
                    false, null,
                    static fn (int $n): string => gmdate('Y-m-d', $n * 86400),
                    static fn (int $n): string => gmdate('Y-m-d', $n * 86400),
                    static fn (string $bound): string => $bound);
                break;
            case FieldType::Phone:
                $this->rangeCases($f, $c, 7, 15, false, 1,
                    static fn (int $n): string => '+'.substr(str_repeat('1234567890', 2), 0, $n),
                    static fn (int $n): string => "{$n} digits",
                    static fn (string $bound): string => "{$bound} digits");
                break;
            default:
                break;
        }
    }

    /**
     * Shared boundary logic. A minimum yields min-1 and min; a maximum yields max-1, max and max+1
     * (max-1 is skipped when $inner is false). Acceptance is computed from the bounds, not assumed.
     *
     * @param  Closure(int): mixed  $value
     * @param  Closure(int): string  $label
     * @param  Closure(string): string  $describe  turns a bound into its phrase in a reason
     */
    private function rangeCases(FieldSpec $f, CaseCollector $c, ?int $min, ?int $max, bool $inner, ?int $floor, Closure $value, Closure $label, Closure $describe): void
    {
        $candidates = [];
        if ($min !== null) {
            $candidates[$min - 1] = 'just below the minimum';
            $candidates[$min] = 'the minimum';
        }
        if ($max !== null) {
            if ($inner) {
                $candidates[$max - 1] = 'just below the maximum';
            }
            $candidates[$max] = 'the maximum';
            $candidates[$max + 1] = 'just above the maximum';
        }
        ksort($candidates);

        foreach ($candidates as $n => $where) {
            if ($floor !== null && $n < $floor) {
                continue;
            }
            $accepted = ($min === null || $n >= $min) && ($max === null || $n <= $max);
            $text = $label($n);
            $limits = [];
            if ($min !== null) {
                $limits[] = 'minimum '.$describe((string) $this->original($min, $f, 'min'));
            }
            if ($max !== null) {
                $limits[] = 'maximum '.$describe((string) $this->original($max, $f, 'max'));
            }
            $reason = $accepted
                ? "{$text} is {$where} and still inside the limits of {$f->name} (".implode(', ', $limits).')'
                : "{$text} is {$where} and falls outside the limits of {$f->name} (".implode(', ', $limits).')';
            $c->boundary($f, "{$where}: {$text}", $value($n), $accepted, $reason);
        }
    }

    private function original(int $scaled, FieldSpec $f, string $which): string
    {
        return match ($f->type) {
            FieldType::Decimal => (string) ($which === 'min' ? $f->min : $f->max),
            FieldType::Date => (string) ($which === 'min' ? $f->min : $f->max),
            FieldType::String, FieldType::Email => (string) $scaled,
            default => (string) $scaled,
        };
    }

    private function invalidCases(FieldSpec $f, CaseCollector $c): void
    {
        $name = $f->name;
        switch ($f->type) {
            case FieldType::String:
                $c->invalid($f, 'number instead of text', 12345, "{$name} must be a string, a JSON number is rejected");
                if ($f->pattern !== null) {
                    $probe = $this->patternViolation($f);
                    if ($probe !== null) {
                        $c->invalid($f, 'violates the pattern', $probe, "\"{$probe}\" does not match {$f->pattern}");
                    }
                }
                break;
            case FieldType::Integer:
                $c->invalid($f, 'text instead of integer', 'abc', "{$name} must be an integer, \"abc\" is not numeric");
                $c->invalid($f, 'fractional number', 12.5, "{$name} must be an integer, 12.5 has a fractional part");
                break;
            case FieldType::Decimal:
                $c->invalid($f, 'text instead of number', 'abc', "{$name} must be numeric, \"abc\" is not");
                $c->invalid($f, 'three decimal places', round(((float) $this->values->valid($f)) + 0.005, 3), "{$name} allows at most 2 decimal places");
                break;
            case FieldType::Email:
                foreach (self::INVALID_EMAILS as $email => $why) {
                    $c->invalid($f, "malformed email: {$why}", $email, "\"{$email}\" {$why}");
                }
                break;
            case FieldType::Phone:
                $c->invalid($f, 'letters in phone number', 'call-me-maybe', "{$name} accepts digits with an optional leading plus only");
                $c->invalid($f, 'double plus prefix', '++201001234567', 'only one leading plus is allowed');
                break;
            case FieldType::Date:
                foreach (self::INVALID_DATES as $date => $why) {
                    $c->invalid($f, "bad date: {$why}", $date, "\"{$date}\" {$why}");
                }
                break;
            case FieldType::Boolean:
                $c->invalid($f, 'word instead of boolean', 'maybe', "{$name} must be true or false, \"maybe\" is neither");
                $c->invalid($f, 'number outside 0 and 1', 2, "{$name} accepts only 0 and 1 as numbers");
                break;
            case FieldType::Enum:
                $outside = 'not_allowed';
                while (in_array($outside, $f->enumValues, true)) {
                    $outside .= '_x';
                }
                $c->invalid($f, 'value outside the allowed set', $outside, "\"{$outside}\" is not one of: ".implode(', ', $f->enumValues));
                $first = $f->enumValues[0];
                $cased = strtoupper($first) !== $first ? strtoupper($first) : strtolower($first);
                if ($cased !== $first && ! in_array($cased, $f->enumValues, true)) {
                    $c->invalid($f, 'wrong letter case', $cased, "allowed values are case-sensitive, \"{$cased}\" does not match \"{$first}\"");
                }
                break;
        }

        if ($f->unique) {
            $c->invalid($f, 'duplicate of an existing value', $this->values->valid($f), "{$name} must be unique and this value is already taken", true);
        }
    }

    private function missingCases(FieldSpec $f, CaseCollector $c): void
    {
        $name = $f->name;
        if ($f->required) {
            $c->missing($f, 'field omitted', null, true, false, "{$name} is required and was not sent");
            $c->missing($f, 'explicit null', null, false, false, "{$name} is required and null is not a value");
            $c->missing($f, 'empty string', '', false, false, "{$name} is required and an empty string counts as missing");

            return;
        }
        $c->missing($f, 'optional field omitted', null, true, true, "{$name} is optional, so leaving it out is fine");
        $c->missing($f, 'optional field null', null, false, true, "{$name} is optional and nullable");
        $c->missing($f, 'optional field empty string', '', false, true, "{$name} is optional and an empty string is treated as not provided");
    }

    private function patternViolation(FieldSpec $f): ?string
    {
        $candidates = self::PATTERN_PROBES;
        if ($f->sample !== null) {
            $candidates[] = $f->sample.'!';
            $candidates[] = '!'.$f->sample;
        }
        foreach ($candidates as $probe) {
            if (@preg_match((string) $f->pattern, $probe) === 0) {
                return $probe;
            }
        }

        return null;
    }

    private function dayNumber(string $date): int
    {
        return intdiv($this->values->parseDate($date)->getTimestamp(), 86400);
    }
}
