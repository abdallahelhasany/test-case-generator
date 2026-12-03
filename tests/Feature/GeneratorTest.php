<?php

namespace Tests\Feature;

use App\Enums\CaseCategory;
use App\Services\Generation\CaseSpec;
use App\Services\Generation\LaravelRules;
use App\Services\Generation\LocalTestCaseGenerator;
use App\Services\Generation\SchemaSpec;
use App\Services\Generation\ValueFactory;
use Illuminate\Support\Facades\Validator;
use Tests\Concerns\BuildsSchemas;
use Tests\TestCase;

class GeneratorTest extends TestCase
{
    use BuildsSchemas;

    /** @return list<CaseSpec> */
    private function generate(SchemaSpec $spec): array
    {
        return app(LocalTestCaseGenerator::class)->generate($spec);
    }

    /** @return list<CaseSpec> */
    private function boundary(array $field): array
    {
        return array_values(array_filter(
            $this->generate($this->spec($field)),
            static fn (CaseSpec $c): bool => $c->category === CaseCategory::Boundary,
        ));
    }

    /** @param list<CaseSpec> $cases */
    private function values(array $cases): array
    {
        return array_map(static fn (CaseSpec $c): mixed => $c->value, $cases);
    }

    public function test_a_max_constraint_produces_exactly_the_three_boundary_values(): void
    {
        $cases = $this->boundary(['type' => 'integer', 'max' => 20]);

        $this->assertSame([19, 20, 21], $this->values($cases));
        $this->assertSame([true, true, false], array_map(fn ($c) => $c->accepted, $cases));
        $this->assertSame([201, 201, 422], array_map(fn ($c) => $c->expectedStatus, $cases));
    }

    public function test_a_min_only_field_produces_min_minus_one_and_min(): void
    {
        $cases = $this->boundary(['type' => 'integer', 'min' => 18]);

        $this->assertSame([17, 18], $this->values($cases));
        $this->assertSame([false, true], array_map(fn ($c) => $c->accepted, $cases));
    }

    public function test_min_and_max_together_cover_both_edges(): void
    {
        $cases = $this->boundary(['type' => 'integer', 'min' => 18, 'max' => 99]);

        $this->assertSame([17, 18, 98, 99, 100], $this->values($cases));
        $this->assertSame([false, true, true, true, false], array_map(fn ($c) => $c->accepted, $cases));
    }

    public function test_negative_ranges_do_not_break_the_arithmetic(): void
    {
        $cases = $this->boundary(['type' => 'integer', 'min' => -5, 'max' => -1]);

        $this->assertSame([-6, -5, -2, -1, 0], $this->values($cases));
    }

    public function test_string_length_limits_produce_lengths_around_the_maximum(): void
    {
        $cases = $this->boundary(['type' => 'string', 'max_length' => 20]);

        $this->assertSame([19, 20, 21], array_map(fn ($c) => strlen($c->value), $cases));
        $this->assertSame([true, true, false], array_map(fn ($c) => $c->accepted, $cases));
    }

    public function test_string_minimum_length_never_asks_for_a_negative_length(): void
    {
        $cases = $this->boundary(['type' => 'string', 'min_length' => 0, 'max_length' => 3]);

        $this->assertSame([0, 2, 3, 4], array_map(fn ($c) => strlen($c->value), $cases));
    }

    public function test_email_max_length_produces_addresses_of_exact_total_length(): void
    {
        $cases = $this->boundary(['type' => 'email', 'max_length' => 40]);

        $this->assertSame([39, 40, 41], array_map(fn ($c) => strlen($c->value), $cases));
        $this->assertSame([true, true, false], array_map(fn ($c) => $c->accepted, $cases));
    }

    public function test_decimal_boundaries_step_by_one_cent(): void
    {
        $cases = $this->boundary(['type' => 'decimal', 'min' => '5.00', 'max' => '10.50']);

        $this->assertSame([4.99, 5.0, 10.49, 10.5, 10.51], $this->values($cases));
        $this->assertSame([false, true, true, true, false], array_map(fn ($c) => $c->accepted, $cases));
    }

    public function test_a_required_enum_produces_every_allowed_value_plus_one_outside_the_set(): void
    {
        $cases = $this->generate($this->spec(['name' => 'role', 'type' => 'enum', 'required' => true, 'enum_values' => ['admin', 'editor', 'viewer']]));

        $valid = array_filter($cases, fn ($c) => $c->category === CaseCategory::Valid);
        $this->assertSame(['admin', 'editor', 'viewer'], array_values($this->values($valid)));

        $outside = array_values(array_filter($cases, fn ($c) => $c->category === CaseCategory::Invalid && ! in_array($c->value, ['ADMIN'], true)));
        $this->assertCount(1, $outside);
        $this->assertNotContains($outside[0]->value, ['admin', 'editor', 'viewer']);
        $this->assertFalse($outside[0]->accepted);
        $this->assertSame(422, $outside[0]->expectedStatus);
    }

    public function test_an_enum_wrong_letter_case_is_rejected(): void
    {
        $cases = $this->generate($this->spec(['type' => 'enum', 'enum_values' => ['admin']]));

        $this->assertContains('ADMIN', $this->values($cases));
    }

    public function test_a_date_range_produces_the_day_either_side(): void
    {
        $cases = $this->boundary(['type' => 'date', 'min' => '2026-06-01', 'max' => '2026-12-31']);

        $this->assertSame(['2026-05-31', '2026-06-01', '2026-12-31', '2027-01-01'], $this->values($cases));
        $this->assertSame([false, true, true, false], array_map(fn ($c) => $c->accepted, $cases));
    }

    public function test_dates_cross_month_and_leap_year_edges_correctly(): void
    {
        $cases = $this->boundary(['type' => 'date', 'min' => '2028-02-29', 'max' => '2028-03-01']);

        $this->assertSame(['2028-02-28', '2028-02-29', '2028-03-01', '2028-03-02'], $this->values($cases));
    }

    public function test_every_required_field_gets_missing_null_and_blank_rejections(): void
    {
        $spec = $this->userSpec();
        $cases = $this->generate($spec);

        foreach ($spec->fields as $field) {
            $missing = array_filter($cases, fn ($c) => $c->field === $field->name && $c->category === CaseCategory::Missing);
            $this->assertCount(3, $missing, "{$field->name} should have omitted, null and blank cases");
            $omitted = array_values(array_filter($missing, fn ($c) => $c->omitted));
            $this->assertCount(1, $omitted);
            $this->assertSame(! $field->required, $omitted[0]->accepted, "{$field->name} omitted outcome");
            $this->assertSame($field->required ? 422 : 201, $omitted[0]->expectedStatus);
        }
    }

    public function test_an_invalid_email_case_exists_for_email_fields(): void
    {
        $cases = $this->generate($this->spec(['type' => 'email', 'required' => true]));
        $invalid = array_filter($cases, fn ($c) => $c->category === CaseCategory::Invalid);

        $this->assertContains('plainaddress', $this->values($invalid));
        $this->assertContains('user@@example.com', $this->values($invalid));
        $this->assertGreaterThanOrEqual(5, count($invalid));
    }

    public function test_phone_boundaries_sit_at_six_seven_fifteen_and_sixteen_digits(): void
    {
        $cases = $this->boundary(['type' => 'phone']);

        $this->assertSame([6, 7, 15, 16], array_map(fn ($c) => strlen($c->value) - 1, $cases));
        $this->assertSame([false, true, true, false], array_map(fn ($c) => $c->accepted, $cases));
    }

    public function test_a_unique_field_gets_a_duplicate_case_that_needs_an_existing_record(): void
    {
        $cases = $this->generate($this->spec(['type' => 'email', 'unique' => true, 'required' => true]));
        $duplicates = array_values(array_filter($cases, fn ($c) => $c->needsExisting));

        $this->assertCount(1, $duplicates);
        $this->assertSame(ValueFactory::BASE_EMAIL, $duplicates[0]->value);
        $this->assertFalse($duplicates[0]->accepted);
    }

    public function test_a_pattern_field_gets_a_violating_value_and_no_length_boundaries(): void
    {
        $spec = $this->spec(['type' => 'string', 'pattern' => '/^[A-Z]{3}-[0-9]{4}$/', 'sample' => 'SAV-2026', 'min_length' => 3]);
        $cases = $this->generate($spec);

        $this->assertSame([], array_filter($cases, fn ($c) => $c->category === CaseCategory::Boundary));
        $violating = array_values(array_filter($cases, fn ($c) => $c->category === CaseCategory::Invalid && is_string($c->value)));
        $this->assertCount(1, $violating);
        $this->assertSame(0, preg_match('/^[A-Z]{3}-[0-9]{4}$/', $violating[0]->value));
        $this->assertContains('SAV-2026', $this->values(array_filter($cases, fn ($c) => $c->category === CaseCategory::Valid)));
    }

    public function test_the_success_status_comes_from_the_schema(): void
    {
        $cases = $this->generate($this->spec(['type' => 'boolean'], status: 200));

        $accepted = array_unique(array_map(fn ($c) => $c->expectedStatus, array_filter($cases, fn ($c) => $c->accepted)));
        $this->assertSame([200], array_values($accepted));
    }

    public function test_generation_is_deterministic_and_has_no_duplicate_cases(): void
    {
        $spec = $this->userSpec();

        $first = $this->generate($spec);
        $second = $this->generate($spec);

        $this->assertEquals($first, $second);
        $prints = array_map(fn (CaseSpec $c) => $c->fingerprint(), $first);
        $this->assertSame($prints, array_values(array_unique($prints)));
    }

    public function test_cases_are_ordered_valid_boundary_invalid_missing(): void
    {
        $spec = $this->userSpec();
        $ranks = array_map(fn (CaseSpec $c) => $c->category->rank(), $this->generate($spec));

        $sorted = $ranks;
        sort($sorted);
        $this->assertSame($sorted, $ranks);
    }

    /**
     * The strongest check: every generated expectation is replayed against a real Laravel validator
     * built from the same definition. Accepted cases must pass, rejected cases must fail on the field.
     */
    public function test_every_expectation_agrees_with_a_real_laravel_validator(): void
    {
        $definitions = [
            $this->userSpec(),
            new SchemaSpec('Checkout', 'POST', '/checkout', 200, [
                $this->field(['name' => 'coupon', 'type' => 'string', 'pattern' => '/^[A-Z]{3}-[0-9]{4}$/', 'sample' => 'SAV-2026']),
                $this->field(['name' => 'amount', 'type' => 'decimal', 'required' => true, 'min' => '5.00', 'max' => '5000.00']),
                $this->field(['name' => 'qty', 'type' => 'integer', 'required' => true, 'min' => '1']),
                $this->field(['name' => 'ship', 'type' => 'date', 'required' => true, 'min' => '2026-06-01']),
                $this->field(['name' => 'note', 'type' => 'string', 'max_length' => 5]),
                $this->field(['name' => 'flag', 'type' => 'boolean', 'required' => true]),
            ]),
        ];

        $checked = 0;
        foreach ($definitions as $spec) {
            $rules = LaravelRules::forSchema($spec);
            $baseline = app(ValueFactory::class)->payload($spec);
            $baselineCheck = Validator::make($baseline, $rules);
            $this->assertTrue($baselineCheck->passes(), 'baseline payload must be valid: '.json_encode($baselineCheck->errors()->all()).json_encode($baseline));

            foreach ($this->generate($spec) as $case) {
                if ($case->needsExisting) {
                    continue;
                }
                $payload = $baseline;
                if ($case->omitted) {
                    unset($payload[$case->field]);
                } else {
                    $payload[$case->field] = $case->value;
                }
                $validator = Validator::make($payload, $rules);
                $label = "{$case->field}: {$case->title} => ".json_encode($case->value);
                if ($case->accepted) {
                    $this->assertTrue($validator->passes(), "should pass, {$label}: ".json_encode($validator->errors()->all()));
                } else {
                    $this->assertTrue($validator->errors()->has($case->field), "should fail on the field, {$label}");
                }
                $checked++;
            }
        }
        $this->assertGreaterThan(100, $checked);
    }
}
