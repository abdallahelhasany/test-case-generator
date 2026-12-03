# Test Case Generator

Describe an API endpoint or a form by listing its fields. The app generates a test plan from the constraints: **valid**, **boundary**, **invalid** and **missing** cases, each with the field, the input value, the expected status code and a one-line reason. Edit, add, delete or exclude cases, then export a Markdown test plan, a CSV, or a Laravel PHPUnit skeleton you can paste into a real project.

Built with Laravel 13 and PHP 8.3. SQLite for the demo, MySQL-compatible migrations, a built Tailwind stylesheet (no CDN).

## Which generator does the demo use? (read this first)

Generation sits behind one interface, `App\Services\Generation\TestCaseGenerator`, with two implementations:

| Driver | Class | What it is |
| --- | --- | --- |
| `local` (**the demo default**) | `LocalTestCaseGenerator` | Deterministic, constraint-driven code. No model, no network, no API key, no randomness. The same schema always yields the same cases. |
| `openai` | `OpenAiTestCaseGenerator` | A real HTTP adapter for an OpenAI-compatible `/chat/completions` endpoint. Configured only by env vars. **The demo never calls it.** |

The local generator is rule-based code, not an AI model, and the app does not present it as one. The OpenAI adapter is tested against a faked HTTP client only. It has not been run against a live endpoint in this repository, and its output is validated strictly (unknown fields, bad categories, missing values and empty lists are rejected rather than guessed at).

To switch:

```dotenv
TESTCASE_DRIVER=openai
OPENAI_BASE_URL=https://api.openai.com/v1   # any OpenAI-compatible base URL
OPENAI_API_KEY=...
OPENAI_MODEL=gpt-4o-mini
```

With `openai` selected and no key, generating shows a clear error and changes nothing.

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
# set DEMO_PASSWORD in .env, then:
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

Sign in with `DEMO_EMAIL` / `DEMO_PASSWORD` from your `.env` (the seeder refuses to run without a password). It creates two schemas, "Create user" (74 cases) and "Checkout form" (37 cases). You can also register your own account. Each account only sees its own schemas.

For MySQL, set `DB_CONNECTION=mysql` and the usual `DB_*` values. Nothing in the migrations is SQLite specific.

## Describing a schema

Each field has a type and constraints.

| Type | Constraints | Laravel rules the cases are written against |
| --- | --- | --- |
| string | min/max length, pattern + one sample, unique | `string`, `min`, `max`, `regex` |
| integer | min, max, unique | `integer`, `min`, `max` |
| decimal | min, max (2 decimal places) | `numeric`, `decimal:0,2`, `min`, `max` |
| email | max length (20 to 254), unique | `email`, `max` |
| phone | digits with optional `+`, 7 to 15 digits | `regex:/^\+?[0-9]{7,15}$/` |
| date | min, max (`YYYY-MM-DD`) | `date_format:Y-m-d`, `after_or_equal`, `before_or_equal` |
| boolean | none | `boolean` |
| enum | allowed values | `in:` |

Every field also has `required`. Optional fields are `nullable`.

## What gets generated

* **valid**: a typical value, every allowed enum value, true and false, a plus-tagged email, Arabic text where the length limits allow it, and a first-use case for unique fields.
* **boundary**: derived from the actual limits, never hard-coded.
  * A **max** of 20 gives 19, 20, 21 (accepted, accepted, rejected).
  * A **min** of 18 gives 17 and 18 (rejected, accepted).
  * Decimals step by 0.01. Dates give the day before and the day after the range (min-1, min, max, max+1). Phone gives 6, 7, 15 and 16 digits. Email lengths are exact total lengths.
* **invalid**: wrong type, fractional integer, three decimal places, five kinds of malformed email, impossible calendar dates, a value outside an enum plus a wrong-case variant, a value that breaks the pattern, and a duplicate for unique fields.
* **missing**: for a required field the field omitted, explicit `null` and an empty string, all rejected. For an optional field the same three, all accepted.

Every case is a full payload: the known-good baseline with one field changed. Rejected cases expect `422`, accepted cases expect the schema's success status.

All expectations are checked in the test suite against a real `Illuminate\Validation\Validator` built from the same definition (see Tests).

## Editing cases

Add a case, edit one, delete one, or **exclude** it (it stays visible but is left out of every export and the coverage numbers). The input box reads JSON literals (`19`, `true`, `null`, `"text"`) and falls back to plain text. Editing a generated case marks it `edited`. Regenerating replaces untouched generated cases only: edited and manual cases are kept, an edited case is not created a second time, and exclusions carry over.

## Exports

* **Markdown test plan**: fields with rules, coverage table, then one table per class.
* **CSV**: UTF-8 with a byte order mark so spreadsheets read Arabic correctly.
* **PHPUnit skeleton**: a `final class <Name>GeneratedTest extends Tests\TestCase` with `RefreshDatabase`, a `validPayload()` helper and one `test_NNN_...` method per included case. Requests go out as JSON. Rejected cases also assert `assertJsonValidationErrors([field])`.

`docs/sample/` holds real output for the demo schema, including `CreateUserGeneratedTest.php`. That file was dropped into a Laravel `tests/Feature` folder next to a reference endpoint validating with the rules above, and all 74 generated tests passed (`docs/sample/skeleton-run-output.txt`).

## Coverage summary

For each field and class the page shows how many included cases exist: `none` (0), `thin` (1) or `covered` (2 or more), and `n/a` for boundary on fields with no limits. The headline percentage is the share of applicable cells that are not `none`. Excluding cases opens visible gaps.

## Architecture

```
app/Services/Generation   FieldSpec, SchemaSpec, CaseSpec (plain DTOs), TestCaseGenerator (interface),
                          LocalTestCaseGenerator, OpenAiTestCaseGenerator, ValueFactory, LaravelRules
app/Services/Export       MarkdownExporter, CsvExporter, PhpUnitExporter, ValueRenderer
app/Services              CoverageAnalyzer
app/Actions               SaveSchema, GenerateTestCases, SaveTestCase (all transactional)
app/Policies              ApiSchemaPolicy (owner only)
app/Http/Requests         SchemaRequest (cross-field checks), CaseRequest, LoginRequest, RegisterRequest
```

The generator and exporters take plain objects and models, so they run without HTTP. The generator call happens before the database transaction opens.

## Limits worth knowing

* A string with a **pattern** gets no length boundary cases, because a value that satisfies both a regex and a length limit cannot be built from an arbitrary pattern. You give one sample, and the generator probes for a value that breaks the pattern.
* **Unique** cases create the record first by sending the valid payload with the schema's method. That fits `POST` create endpoints. For `PUT` or `PATCH` you will want to adapt that step.
* Forms are exercised as JSON/AJAX submissions, so a failed form returns `422`, not a redirect.
* The cases describe validation behaviour only. They do not know your business rules or authentication, so add `actingAs` in the skeleton if the route needs it.
* The decimal rule is fixed at 0 to 2 decimal places.
* Email validity follows Laravel's default `email` rule (RFC checks, no DNS).

## Tests

```bash
php artisan test
```

Feature tests cover: exact boundary values (max gives three, min-only gives two, both edges, negatives, leap day, decimals, string and email lengths, phone digits); enum values plus one outside; a missing-field case for every required field; unique duplicates; pattern probing; determinism and ordering; **every generated expectation replayed against a real Laravel validator**; PHPUnit export (one method per included case, valid PHP by token parse and `php -l`, quoting edge cases); Markdown and CSV round trips; coverage maths; schema validation rules; ownership policies; edit, exclude, regenerate-keeps-edits flows; and the OpenAI adapter against a faked HTTP client (request shape, errors, malformed replies, duplicates).

Run `vendor/bin/pint` for code style.

---

Abdallah Elhasany | عبدالله الحسني
