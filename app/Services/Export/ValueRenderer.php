<?php

declare(strict_types=1);

namespace App\Services\Export;

use App\Models\GeneratedCase;

/** Turns a case input into display text and PHP source. */
final class ValueRenderer
{
    private const LONG = 40;

    private const REPEAT_ABOVE = 20;

    public static function display(GeneratedCase $case): string
    {
        if ($case->omitted) {
            return '(field omitted)';
        }
        $value = $case->value();
        if (is_string($value) && mb_strlen($value) > self::LONG) {
            $head = mb_substr($value, 0, 12);

            return GeneratedCase::encode($head).'... ('.mb_strlen($value).' characters)';
        }

        return GeneratedCase::encode($value);
    }

    public static function raw(GeneratedCase $case): string
    {
        return $case->omitted ? '' : GeneratedCase::encode($case->value());
    }

    public static function php(mixed $value, int $indent = 0): string
    {
        if (is_string($value)) {
            if (mb_strlen($value) > self::REPEAT_ABOVE && count(array_unique(mb_str_split($value))) === 1) {
                return "str_repeat('".self::escape(mb_substr($value, 0, 1))."', ".mb_strlen($value).')';
            }

            return preg_match('/[\x00-\x1f\x7f]/', $value) === 1 ? var_export($value, true) : "'".self::escape($value)."'";
        }
        if (is_array($value)) {
            if ($value === []) {
                return '[]';
            }
            $pad = str_repeat('    ', $indent + 1);
            $isList = array_is_list($value);
            $lines = [];
            foreach ($value as $key => $item) {
                $lines[] = $pad.($isList ? '' : self::php($key).' => ').self::php($item, $indent + 1).',';
            }

            return "[\n".implode("\n", $lines)."\n".str_repeat('    ', $indent).']';
        }
        if ($value === null) {
            return 'null';
        }

        return var_export($value, true);
    }

    private static function escape(string $text): string
    {
        return str_replace(['\\', "'"], ['\\\\', "\\'"], $text);
    }
}
