<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Generated test plan for "Create user" (POST /api/users).
 * Requests are sent as JSON. Rejected cases expect HTTP 422 with an error on the field.
 */
final class CreateUserGeneratedTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, mixed> a payload that satisfies every constraint */
    private function validPayload(): array
    {
        return [
            'name' => 'Sample valu',
            'email' => 'user@example.com',
            'age' => 58,
            'role' => 'admin',
            'birthday' => '1979-07-02',
            'phone' => '+201001234567',
            'newsletter' => true,
        ];
    }

    /** Valid: typical valid value. a normal string value satisfies every constraint on name */
    public function test_001_valid_name_typical_valid_value(): void
    {
        $payload = $this->validPayload();
        $payload['name'] = 'Sample valu';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Valid: Arabic text. length is counted in characters, so 7 Arabic characters fit */
    public function test_002_valid_name_arabic_text(): void
    {
        $payload = $this->validPayload();
        $payload['name'] = 'عبدالله';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Valid: typical valid value. a normal email value satisfies every constraint on email */
    public function test_003_valid_email_typical_valid_value(): void
    {
        $payload = $this->validPayload();
        $payload['email'] = 'user@example.com';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Valid: plus-tagged address. a plus tag in the local part is a valid email */
    public function test_004_valid_email_plus_tagged_address(): void
    {
        $payload = $this->validPayload();
        $payload['email'] = 'user+tag@example.com';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Valid: typical valid value. a normal integer value satisfies every constraint on age */
    public function test_005_valid_age_typical_valid_value(): void
    {
        $payload = $this->validPayload();
        $payload['age'] = 58;

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Valid: allowed value "admin". "admin" is in the allowed set for role */
    public function test_006_valid_role_allowed_value_admin(): void
    {
        $payload = $this->validPayload();
        $payload['role'] = 'admin';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Valid: allowed value "editor". "editor" is in the allowed set for role */
    public function test_007_valid_role_allowed_value_editor(): void
    {
        $payload = $this->validPayload();
        $payload['role'] = 'editor';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Valid: allowed value "viewer". "viewer" is in the allowed set for role */
    public function test_008_valid_role_allowed_value_viewer(): void
    {
        $payload = $this->validPayload();
        $payload['role'] = 'viewer';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Valid: typical valid value. a normal date value satisfies every constraint on birthday */
    public function test_009_valid_birthday_typical_valid_value(): void
    {
        $payload = $this->validPayload();
        $payload['birthday'] = '1979-07-02';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Valid: typical valid value. a normal phone value satisfies every constraint on phone */
    public function test_010_valid_phone_typical_valid_value(): void
    {
        $payload = $this->validPayload();
        $payload['phone'] = '+201001234567';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Valid: national format without plus. the leading plus is optional */
    public function test_011_valid_phone_national_format_without_plus(): void
    {
        $payload = $this->validPayload();
        $payload['phone'] = '01001234567';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Valid: true. newsletter accepts true */
    public function test_012_valid_newsletter_true(): void
    {
        $payload = $this->validPayload();
        $payload['newsletter'] = true;

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Valid: false. newsletter accepts false */
    public function test_013_valid_newsletter_false(): void
    {
        $payload = $this->validPayload();
        $payload['newsletter'] = false;

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Boundary: just below the minimum: 1 character. 1 character is just below the minimum and falls outside the limits of name (minimum 2 characters, maximum 20 characters) */
    public function test_014_boundary_name_just_below_the_minimum_1_character(): void
    {
        $payload = $this->validPayload();
        $payload['name'] = 'a';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }

    /** Boundary: the minimum: 2 characters. 2 characters is the minimum and still inside the limits of name (minimum 2 characters, maximum 20 characters) */
    public function test_015_boundary_name_the_minimum_2_characters(): void
    {
        $payload = $this->validPayload();
        $payload['name'] = 'aa';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Boundary: just below the maximum: 19 characters. 19 characters is just below the maximum and still inside the limits of name (minimum 2 characters, maximum 20 characters) */
    public function test_016_boundary_name_just_below_the_maximum_19_characters(): void
    {
        $payload = $this->validPayload();
        $payload['name'] = 'aaaaaaaaaaaaaaaaaaa';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Boundary: the maximum: 20 characters. 20 characters is the maximum and still inside the limits of name (minimum 2 characters, maximum 20 characters) */
    public function test_017_boundary_name_the_maximum_20_characters(): void
    {
        $payload = $this->validPayload();
        $payload['name'] = 'aaaaaaaaaaaaaaaaaaaa';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Boundary: just above the maximum: 21 characters. 21 characters is just above the maximum and falls outside the limits of name (minimum 2 characters, maximum 20 characters) */
    public function test_018_boundary_name_just_above_the_maximum_21_characters(): void
    {
        $payload = $this->validPayload();
        $payload['name'] = str_repeat('a', 21);

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }

    /** Boundary: just below the maximum: 59 characters. 59 characters is just below the maximum and still inside the limits of email (maximum 60 characters) */
    public function test_019_boundary_email_just_below_the_maximum_59_characters(): void
    {
        $payload = $this->validPayload();
        $payload['email'] = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa@example.com';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Boundary: the maximum: 60 characters. 60 characters is the maximum and still inside the limits of email (maximum 60 characters) */
    public function test_020_boundary_email_the_maximum_60_characters(): void
    {
        $payload = $this->validPayload();
        $payload['email'] = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa@example.com';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Boundary: just above the maximum: 61 characters. 61 characters is just above the maximum and falls outside the limits of email (maximum 60 characters) */
    public function test_021_boundary_email_just_above_the_maximum_61_characters(): void
    {
        $payload = $this->validPayload();
        $payload['email'] = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa@example.com';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }

    /** Boundary: just below the minimum: 17. 17 is just below the minimum and falls outside the limits of age (minimum 18, maximum 99) */
    public function test_022_boundary_age_just_below_the_minimum_17(): void
    {
        $payload = $this->validPayload();
        $payload['age'] = 17;

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['age']);
    }

    /** Boundary: the minimum: 18. 18 is the minimum and still inside the limits of age (minimum 18, maximum 99) */
    public function test_023_boundary_age_the_minimum_18(): void
    {
        $payload = $this->validPayload();
        $payload['age'] = 18;

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Boundary: just below the maximum: 98. 98 is just below the maximum and still inside the limits of age (minimum 18, maximum 99) */
    public function test_024_boundary_age_just_below_the_maximum_98(): void
    {
        $payload = $this->validPayload();
        $payload['age'] = 98;

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Boundary: the maximum: 99. 99 is the maximum and still inside the limits of age (minimum 18, maximum 99) */
    public function test_025_boundary_age_the_maximum_99(): void
    {
        $payload = $this->validPayload();
        $payload['age'] = 99;

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Boundary: just above the maximum: 100. 100 is just above the maximum and falls outside the limits of age (minimum 18, maximum 99) */
    public function test_026_boundary_age_just_above_the_maximum_100(): void
    {
        $payload = $this->validPayload();
        $payload['age'] = 100;

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['age']);
    }

    /** Boundary: just below the minimum: 1949-12-31. 1949-12-31 is just below the minimum and falls outside the limits of birthday (minimum 1950-01-01, maximum 2008-12-31) */
    public function test_027_boundary_birthday_just_below_the_minimum_1949_12_31(): void
    {
        $payload = $this->validPayload();
        $payload['birthday'] = '1949-12-31';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['birthday']);
    }

    /** Boundary: the minimum: 1950-01-01. 1950-01-01 is the minimum and still inside the limits of birthday (minimum 1950-01-01, maximum 2008-12-31) */
    public function test_028_boundary_birthday_the_minimum_1950_01_01(): void
    {
        $payload = $this->validPayload();
        $payload['birthday'] = '1950-01-01';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Boundary: the maximum: 2008-12-31. 2008-12-31 is the maximum and still inside the limits of birthday (minimum 1950-01-01, maximum 2008-12-31) */
    public function test_029_boundary_birthday_the_maximum_2008_12_31(): void
    {
        $payload = $this->validPayload();
        $payload['birthday'] = '2008-12-31';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Boundary: just above the maximum: 2009-01-01. 2009-01-01 is just above the maximum and falls outside the limits of birthday (minimum 1950-01-01, maximum 2008-12-31) */
    public function test_030_boundary_birthday_just_above_the_maximum_2009_01_01(): void
    {
        $payload = $this->validPayload();
        $payload['birthday'] = '2009-01-01';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['birthday']);
    }

    /** Boundary: just below the minimum: 6 digits. 6 digits is just below the minimum and falls outside the limits of phone (minimum 7 digits, maximum 15 digits) */
    public function test_031_boundary_phone_just_below_the_minimum_6_digits(): void
    {
        $payload = $this->validPayload();
        $payload['phone'] = '+123456';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['phone']);
    }

    /** Boundary: the minimum: 7 digits. 7 digits is the minimum and still inside the limits of phone (minimum 7 digits, maximum 15 digits) */
    public function test_032_boundary_phone_the_minimum_7_digits(): void
    {
        $payload = $this->validPayload();
        $payload['phone'] = '+1234567';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Boundary: the maximum: 15 digits. 15 digits is the maximum and still inside the limits of phone (minimum 7 digits, maximum 15 digits) */
    public function test_033_boundary_phone_the_maximum_15_digits(): void
    {
        $payload = $this->validPayload();
        $payload['phone'] = '+123456789012345';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Boundary: just above the maximum: 16 digits. 16 digits is just above the maximum and falls outside the limits of phone (minimum 7 digits, maximum 15 digits) */
    public function test_034_boundary_phone_just_above_the_maximum_16_digits(): void
    {
        $payload = $this->validPayload();
        $payload['phone'] = '+1234567890123456';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['phone']);
    }

    /** Invalid: number instead of text. name must be a string, a JSON number is rejected */
    public function test_035_invalid_name_number_instead_of_text(): void
    {
        $payload = $this->validPayload();
        $payload['name'] = 12345;

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }

    /** Invalid: malformed email: has no @ sign. "plainaddress" has no @ sign */
    public function test_036_invalid_email_malformed_email_has_no_at_sign(): void
    {
        $payload = $this->validPayload();
        $payload['email'] = 'plainaddress';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }

    /** Invalid: malformed email: has no local part. "@example.com" has no local part */
    public function test_037_invalid_email_malformed_email_has_no_local_part(): void
    {
        $payload = $this->validPayload();
        $payload['email'] = '@example.com';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }

    /** Invalid: malformed email: has no domain. "user@" has no domain */
    public function test_038_invalid_email_malformed_email_has_no_domain(): void
    {
        $payload = $this->validPayload();
        $payload['email'] = 'user@';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }

    /** Invalid: malformed email: has two @ signs. "user@@example.com" has two @ signs */
    public function test_039_invalid_email_malformed_email_has_two_at_signs(): void
    {
        $payload = $this->validPayload();
        $payload['email'] = 'user@@example.com';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }

    /** Invalid: malformed email: contains a space. "user name@example.com" contains a space */
    public function test_040_invalid_email_malformed_email_contains_a_space(): void
    {
        $payload = $this->validPayload();
        $payload['email'] = 'user name@example.com';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }

    /** Invalid: duplicate of an existing value. email must be unique and this value is already taken */
    public function test_041_invalid_email_duplicate_of_an_existing_value(): void
    {
        $payload = $this->validPayload();
        $payload['email'] = 'user@example.com';

        // The value must already exist, so create the record once first.
        $this->json('POST', '/api/users', $this->validPayload())->assertStatus(201);

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }

    /** Invalid: text instead of integer. age must be an integer, "abc" is not numeric */
    public function test_042_invalid_age_text_instead_of_integer(): void
    {
        $payload = $this->validPayload();
        $payload['age'] = 'abc';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['age']);
    }

    /** Invalid: fractional number. age must be an integer, 12.5 has a fractional part */
    public function test_043_invalid_age_fractional_number(): void
    {
        $payload = $this->validPayload();
        $payload['age'] = 12.5;

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['age']);
    }

    /** Invalid: value outside the allowed set. "not_allowed" is not one of: admin, editor, viewer */
    public function test_044_invalid_role_value_outside_the_allowed_set(): void
    {
        $payload = $this->validPayload();
        $payload['role'] = 'not_allowed';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['role']);
    }

    /** Invalid: wrong letter case. allowed values are case-sensitive, "ADMIN" does not match "admin" */
    public function test_045_invalid_role_wrong_letter_case(): void
    {
        $payload = $this->validPayload();
        $payload['role'] = 'ADMIN';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['role']);
    }

    /** Invalid: bad date: is not a date. "not-a-date" is not a date */
    public function test_046_invalid_birthday_bad_date_is_not_a_date(): void
    {
        $payload = $this->validPayload();
        $payload['birthday'] = 'not-a-date';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['birthday']);
    }

    /** Invalid: bad date: is a calendar date that does not exist. "2026-02-30" is a calendar date that does not exist */
    public function test_047_invalid_birthday_bad_date_is_a_calendar_date_that_does_not_exist(): void
    {
        $payload = $this->validPayload();
        $payload['birthday'] = '2026-02-30';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['birthday']);
    }

    /** Invalid: bad date: is not in Y-m-d format. "31/12/2026" is not in Y-m-d format */
    public function test_048_invalid_birthday_bad_date_is_not_in_y_m_d_format(): void
    {
        $payload = $this->validPayload();
        $payload['birthday'] = '31/12/2026';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['birthday']);
    }

    /** Invalid: bad date: has month 13. "2026-13-01" has month 13 */
    public function test_049_invalid_birthday_bad_date_has_month_13(): void
    {
        $payload = $this->validPayload();
        $payload['birthday'] = '2026-13-01';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['birthday']);
    }

    /** Invalid: letters in phone number. phone accepts digits with an optional leading plus only */
    public function test_050_invalid_phone_letters_in_phone_number(): void
    {
        $payload = $this->validPayload();
        $payload['phone'] = 'call-me-maybe';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['phone']);
    }

    /** Invalid: double plus prefix. only one leading plus is allowed */
    public function test_051_invalid_phone_double_plus_prefix(): void
    {
        $payload = $this->validPayload();
        $payload['phone'] = '++201001234567';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['phone']);
    }

    /** Invalid: word instead of boolean. newsletter must be true or false, "maybe" is neither */
    public function test_052_invalid_newsletter_word_instead_of_boolean(): void
    {
        $payload = $this->validPayload();
        $payload['newsletter'] = 'maybe';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['newsletter']);
    }

    /** Invalid: number outside 0 and 1. newsletter accepts only 0 and 1 as numbers */
    public function test_053_invalid_newsletter_number_outside_0_and_1(): void
    {
        $payload = $this->validPayload();
        $payload['newsletter'] = 2;

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['newsletter']);
    }

    /** Missing: field omitted. name is required and was not sent */
    public function test_054_missing_name_field_omitted(): void
    {
        $payload = $this->validPayload();
        unset($payload['name']);

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }

    /** Missing: explicit null. name is required and null is not a value */
    public function test_055_missing_name_explicit_null(): void
    {
        $payload = $this->validPayload();
        $payload['name'] = null;

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }

    /** Missing: empty string. name is required and an empty string counts as missing */
    public function test_056_missing_name_empty_string(): void
    {
        $payload = $this->validPayload();
        $payload['name'] = '';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }

    /** Missing: field omitted. email is required and was not sent */
    public function test_057_missing_email_field_omitted(): void
    {
        $payload = $this->validPayload();
        unset($payload['email']);

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }

    /** Missing: explicit null. email is required and null is not a value */
    public function test_058_missing_email_explicit_null(): void
    {
        $payload = $this->validPayload();
        $payload['email'] = null;

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }

    /** Missing: empty string. email is required and an empty string counts as missing */
    public function test_059_missing_email_empty_string(): void
    {
        $payload = $this->validPayload();
        $payload['email'] = '';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email']);
    }

    /** Missing: field omitted. age is required and was not sent */
    public function test_060_missing_age_field_omitted(): void
    {
        $payload = $this->validPayload();
        unset($payload['age']);

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['age']);
    }

    /** Missing: explicit null. age is required and null is not a value */
    public function test_061_missing_age_explicit_null(): void
    {
        $payload = $this->validPayload();
        $payload['age'] = null;

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['age']);
    }

    /** Missing: empty string. age is required and an empty string counts as missing */
    public function test_062_missing_age_empty_string(): void
    {
        $payload = $this->validPayload();
        $payload['age'] = '';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['age']);
    }

    /** Missing: field omitted. role is required and was not sent */
    public function test_063_missing_role_field_omitted(): void
    {
        $payload = $this->validPayload();
        unset($payload['role']);

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['role']);
    }

    /** Missing: explicit null. role is required and null is not a value */
    public function test_064_missing_role_explicit_null(): void
    {
        $payload = $this->validPayload();
        $payload['role'] = null;

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['role']);
    }

    /** Missing: empty string. role is required and an empty string counts as missing */
    public function test_065_missing_role_empty_string(): void
    {
        $payload = $this->validPayload();
        $payload['role'] = '';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['role']);
    }

    /** Missing: optional field omitted. birthday is optional, so leaving it out is fine */
    public function test_066_missing_birthday_optional_field_omitted(): void
    {
        $payload = $this->validPayload();
        unset($payload['birthday']);

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Missing: optional field null. birthday is optional and nullable */
    public function test_067_missing_birthday_optional_field_null(): void
    {
        $payload = $this->validPayload();
        $payload['birthday'] = null;

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Missing: optional field empty string. birthday is optional and an empty string is treated as not provided */
    public function test_068_missing_birthday_optional_field_empty_string(): void
    {
        $payload = $this->validPayload();
        $payload['birthday'] = '';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Missing: optional field omitted. phone is optional, so leaving it out is fine */
    public function test_069_missing_phone_optional_field_omitted(): void
    {
        $payload = $this->validPayload();
        unset($payload['phone']);

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Missing: optional field null. phone is optional and nullable */
    public function test_070_missing_phone_optional_field_null(): void
    {
        $payload = $this->validPayload();
        $payload['phone'] = null;

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Missing: optional field empty string. phone is optional and an empty string is treated as not provided */
    public function test_071_missing_phone_optional_field_empty_string(): void
    {
        $payload = $this->validPayload();
        $payload['phone'] = '';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Missing: optional field omitted. newsletter is optional, so leaving it out is fine */
    public function test_072_missing_newsletter_optional_field_omitted(): void
    {
        $payload = $this->validPayload();
        unset($payload['newsletter']);

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Missing: optional field null. newsletter is optional and nullable */
    public function test_073_missing_newsletter_optional_field_null(): void
    {
        $payload = $this->validPayload();
        $payload['newsletter'] = null;

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }

    /** Missing: optional field empty string. newsletter is optional and an empty string is treated as not provided */
    public function test_074_missing_newsletter_optional_field_empty_string(): void
    {
        $payload = $this->validPayload();
        $payload['newsletter'] = '';

        $response = $this->json('POST', '/api/users', $payload);

        $response->assertStatus(201);
    }
}
