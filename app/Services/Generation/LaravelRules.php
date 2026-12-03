<?php

declare(strict_types=1);

namespace App\Services\Generation;

use App\Enums\FieldType;

/** Translates a field definition into the Laravel validation rules the generated cases are written against. */
final class LaravelRules
{
    public const PHONE_PATTERN = '/^\+?[0-9]{7,15}$/';

    /** @return list<string> */
    public static function for(FieldSpec $field): array
    {
        $rules = [$field->required ? 'required' : 'nullable'];

        switch ($field->type) {
            case FieldType::String:
                $rules[] = 'string';
                self::length($rules, $field);
                if ($field->pattern !== null) {
                    $rules[] = 'regex:'.$field->pattern;
                }
                break;
            case FieldType::Integer:
                $rules[] = 'integer';
                self::range($rules, $field);
                break;
            case FieldType::Decimal:
                $rules[] = 'numeric';
                $rules[] = 'decimal:0,2';
                self::range($rules, $field);
                break;
            case FieldType::Email:
                $rules[] = 'email';
                if ($field->maxLength !== null) {
                    $rules[] = 'max:'.$field->maxLength;
                }
                break;
            case FieldType::Phone:
                $rules[] = 'regex:'.self::PHONE_PATTERN;
                break;
            case FieldType::Date:
                $rules[] = 'date_format:Y-m-d';
                if ($field->min !== null) {
                    $rules[] = 'after_or_equal:'.$field->min;
                }
                if ($field->max !== null) {
                    $rules[] = 'before_or_equal:'.$field->max;
                }
                break;
            case FieldType::Boolean:
                $rules[] = 'boolean';
                break;
            case FieldType::Enum:
                $rules[] = 'in:'.implode(',', $field->enumValues);
                break;
        }

        return $rules;
    }

    /** @return array<string, list<string>> */
    public static function forSchema(SchemaSpec $schema): array
    {
        $rules = [];
        foreach ($schema->fields as $field) {
            $rules[$field->name] = self::for($field);
        }

        return $rules;
    }

    /** @param list<string> $rules */
    private static function length(array &$rules, FieldSpec $field): void
    {
        if ($field->minLength !== null) {
            $rules[] = 'min:'.$field->minLength;
        }
        if ($field->maxLength !== null) {
            $rules[] = 'max:'.$field->maxLength;
        }
    }

    /** @param list<string> $rules */
    private static function range(array &$rules, FieldSpec $field): void
    {
        if ($field->min !== null) {
            $rules[] = 'min:'.$field->min;
        }
        if ($field->max !== null) {
            $rules[] = 'max:'.$field->max;
        }
    }
}
