<?php

namespace Tests\Feature;

use App\Models\GeneratedCase;
use App\Models\User;
use App\Services\CoverageAnalyzer;
use App\Services\Export\CsvExporter;
use App\Services\Export\MarkdownExporter;
use App\Services\Export\PhpUnitExporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsSchemas;
use Tests\TestCase;

class ExportTest extends TestCase
{
    use BuildsSchemas;
    use RefreshDatabase;

    public function test_the_phpunit_export_has_one_method_per_included_case_and_is_valid_php(): void
    {
        $schema = $this->makeSchema();
        $schema->cases()->limit(3)->get()->each->update(['excluded' => true]);
        $included = $schema->cases()->where('excluded', false)->count();

        $code = app(PhpUnitExporter::class)->export($schema);

        $this->assertSame($included, preg_match_all('/public function test_\d{3}_/', $code));
        $this->assertNotEmpty(token_get_all($code, TOKEN_PARSE));
        $this->assertStringStartsWith("<?php\n\ndeclare(strict_types=1);", $code);
        $this->assertStringContainsString('final class CreateUserGeneratedTest extends TestCase', $code);
    }

    public function test_the_phpunit_export_passes_the_php_linter(): void
    {
        $code = app(PhpUnitExporter::class)->export($this->makeSchema());
        $file = tempnam(sys_get_temp_dir(), 'gen').'.php';
        file_put_contents($file, $code);

        exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($file).' 2>&1', $output, $status);
        unlink($file);

        $this->assertSame(0, $status, implode("\n", $output));
    }

    public function test_method_names_are_unique_and_ascii(): void
    {
        $code = app(PhpUnitExporter::class)->export($this->makeSchema());
        preg_match_all('/public function (test_[A-Za-z0-9_]+)\(\)/', $code, $m);

        $this->assertSame($m[1], array_values(array_unique($m[1])));
        $this->assertSame(substr_count($code, 'public function test_'), count($m[1]));
    }

    public function test_the_skeleton_encodes_each_outcome_correctly(): void
    {
        $code = app(PhpUnitExporter::class)->export($this->makeSchema());

        $this->assertStringContainsString("\$payload['age'] = 17;", $code);
        $this->assertStringContainsString("unset(\$payload['name']);", $code);
        $this->assertStringContainsString("\$payload['name'] = str_repeat('a', 21);", $code);
        $this->assertStringContainsString("assertJsonValidationErrors(['age'])", $code);
        $this->assertStringContainsString("\$this->json('POST', '/api/users', \$payload)", $code);
        $this->assertStringContainsString('->assertStatus(201)', $code);
        $this->assertStringContainsString('->assertStatus(422)', $code);
        $this->assertStringContainsString("\$payload['newsletter'] = false;", $code);
    }

    public function test_a_unique_case_creates_the_existing_record_first(): void
    {
        $code = app(PhpUnitExporter::class)->export($this->makeSchema());

        $this->assertStringContainsString("create the record once first.\n        \$this->json('POST', '/api/users', \$this->validPayload())->assertStatus(201);", $code);
    }

    public function test_strings_with_quotes_and_backslashes_survive_in_the_skeleton(): void
    {
        $schema = $this->makeSchema(generate: false);
        $schema->cases()->create([
            'field_name' => 'name', 'category' => 'invalid', 'title' => 'quote */ and \\ tricky', 'input_value' => GeneratedCase::encode("O'Brien \\ \"x\" */"),
            'accepted' => false, 'expected_status' => 422, 'reason' => 'odd characters */ here', 'source' => 'manual',
        ]);

        $code = app(PhpUnitExporter::class)->export($schema);

        $this->assertNotEmpty(token_get_all($code, TOKEN_PARSE));
        $this->assertStringContainsString("'O\\'Brien \\\\ \"x\" */'", $code);
    }

    public function test_a_schema_name_that_is_not_a_valid_class_name_is_repaired(): void
    {
        $schema = $this->makeSchema(override: ['name' => '3 خطوات checkout!'], generate: false);

        $this->assertStringStartsWith('Schema3', app(PhpUnitExporter::class)->className($schema));
        $this->assertStringEndsWith('CheckoutGeneratedTest', app(PhpUnitExporter::class)->className($schema));
        $this->assertMatchesRegularExpression('/^[A-Za-z_][A-Za-z0-9_]*$/', app(PhpUnitExporter::class)->className($schema));
    }

    public function test_the_markdown_export_lists_every_included_case_and_no_excluded_one(): void
    {
        $schema = $this->makeSchema();
        $excluded = $schema->cases()->where('category', 'invalid')->first();
        $excluded->update(['excluded' => true, 'title' => 'THIS-ONE-IS-EXCLUDED']);

        $md = app(MarkdownExporter::class)->export($schema);

        foreach ($schema->cases()->where('excluded', false)->get() as $case) {
            $this->assertStringContainsString($case->title, $md);
            $this->assertStringContainsString($case->reason, $md);
        }
        $this->assertStringNotContainsString('THIS-ONE-IS-EXCLUDED', $md);
        $this->assertStringContainsString('# Test plan: Create user', $md);
        $this->assertStringContainsString('required, string, min:2, max:20', $md);
        $this->assertStringContainsString('## Boundary (', $md);
    }

    public function test_markdown_escapes_pipes_so_tables_stay_intact(): void
    {
        $schema = $this->makeSchema(generate: false);
        $schema->cases()->create([
            'field_name' => 'name', 'category' => 'invalid', 'title' => 'a|b', 'input_value' => GeneratedCase::encode('x|y'),
            'accepted' => false, 'expected_status' => 422, 'reason' => 'pipe | in reason', 'source' => 'manual',
        ]);

        $md = app(MarkdownExporter::class)->export($schema);

        $this->assertStringContainsString('a\\|b', $md);
        $this->assertStringContainsString('pipe \\| in reason', $md);
    }

    public function test_the_csv_export_round_trips_and_skips_excluded_cases(): void
    {
        $schema = $this->makeSchema();
        $schema->cases()->first()->update(['excluded' => true]);
        $schema->cases()->create([
            'field_name' => 'name', 'category' => 'valid', 'title' => 'with, comma "and quotes"', 'input_value' => GeneratedCase::encode('عبدالله'),
            'accepted' => true, 'expected_status' => 201, 'reason' => 'arabic', 'source' => 'manual',
        ]);

        $csv = app(CsvExporter::class)->export($schema);

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $rows = array_map(fn ($line) => str_getcsv($line, ',', '"', ''), array_filter(explode("\n", substr($csv, 3))));
        $this->assertSame(CsvExporter::HEADER, $rows[0]);
        $this->assertCount($schema->cases()->where('excluded', false)->count(), array_slice($rows, 1));
        $manual = collect($rows)->firstWhere(3, 'with, comma "and quotes"');
        $this->assertSame('"عبدالله"', $manual[4]);
        $this->assertSame('accepted', $manual[5]);
    }

    public function test_download_routes_send_the_right_headers_to_the_owner_only(): void
    {
        $schema = $this->makeSchema();
        $owner = $schema->user;
        $other = User::factory()->create();

        $this->actingAs($owner)->get(route('export.phpunit', $schema))
            ->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="CreateUserGeneratedTest.php"');
        $this->actingAs($owner)->get(route('export.markdown', $schema))
            ->assertOk()->assertHeader('Content-Type', 'text/markdown; charset=UTF-8');
        $this->actingAs($owner)->get(route('export.csv', $schema))
            ->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="create-user-test-cases.csv"');
        $this->actingAs($owner)->get(route('export.show', $schema))->assertOk()->assertSee('PHPUnit test skeleton');

        foreach (['export.phpunit', 'export.markdown', 'export.csv', 'export.show'] as $route) {
            $this->actingAs($other)->get(route($route, $schema))->assertForbidden();
        }
    }

    public function test_the_coverage_summary_counts_fields_and_classes(): void
    {
        $schema = $this->makeSchema(override: ['fields' => [
            ['name' => 'age', 'type' => 'integer', 'required' => true, 'min' => '18'],
            ['name' => 'agree', 'type' => 'boolean'],
        ]]);

        $cover = app(CoverageAnalyzer::class)->analyze($schema);

        $total = $schema->cases()->count();
        $this->assertSame($total, $cover['total']);
        $this->assertSame($total, $cover['included']);
        $this->assertSame(array_sum($cover['by_class']), $cover['included']);
        $age = collect($cover['fields'])->firstWhere('name', 'age');
        $this->assertSame(['valid' => 1, 'boundary' => 2, 'invalid' => 2, 'missing' => 3], $age['counts']);
        $this->assertSame(['valid' => 'thin', 'boundary' => 'covered', 'invalid' => 'covered', 'missing' => 'covered'], $age['status']);
        $agree = collect($cover['fields'])->firstWhere('name', 'agree');
        $this->assertSame('n/a', $agree['status']['boundary']);
        $this->assertSame(7, $cover['covered_cells']);
        $this->assertSame(7, $cover['applicable_cells']);
        $this->assertSame(100, $cover['percent']);
        $this->assertContains('age: valid', $cover['thin']);
    }

    public function test_excluding_cases_opens_gaps_and_lowers_coverage(): void
    {
        $schema = $this->makeSchema(override: ['fields' => [['name' => 'age', 'type' => 'integer', 'required' => true, 'min' => '18']]]);
        $schema->cases()->where('category', 'invalid')->update(['excluded' => true]);

        $cover = app(CoverageAnalyzer::class)->analyze($schema->fresh());

        $this->assertSame('none', $cover['fields'][0]['status']['invalid']);
        $this->assertContains('age: invalid', $cover['gaps']);
        $this->assertSame(75, $cover['percent']);
        $this->assertSame(2, $cover['excluded']);
    }

    public function test_coverage_separates_generated_edited_and_manual_cases(): void
    {
        $schema = $this->makeSchema();
        $schema->cases()->first()->update(['source' => 'edited']);
        $schema->cases()->create([
            'field_name' => 'name', 'category' => 'valid', 'title' => 'mine', 'input_value' => '"Zed"',
            'accepted' => true, 'expected_status' => 201, 'reason' => 'manual', 'source' => 'manual',
        ]);

        $cover = app(CoverageAnalyzer::class)->analyze($schema->fresh());

        $this->assertSame(1, $cover['by_source']['edited']);
        $this->assertSame(1, $cover['by_source']['manual']);
        $this->assertSame($cover['included'] - 2, $cover['by_source']['generated']);
    }
}
