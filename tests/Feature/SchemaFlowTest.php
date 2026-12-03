<?php

namespace Tests\Feature;

use App\Models\ApiSchema;
use App\Models\GeneratedCase;
use App\Models\User;
use App\Services\Generation\GenerationException;
use App\Services\Generation\SchemaSpec;
use App\Services\Generation\TestCaseGenerator;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\BuildsSchemas;
use Tests\TestCase;

class SchemaFlowTest extends TestCase
{
    use BuildsSchemas;
    use RefreshDatabase;

    /** @return array<string, mixed> */
    private function payload(array $override = []): array
    {
        return array_merge([
            'name' => 'Create order', 'kind' => 'endpoint', 'method' => 'POST', 'path' => '/api/orders', 'success_status' => '201',
            'fields' => [
                ['name' => 'quantity', 'type' => 'integer', 'required' => '1', 'min' => '1', 'max' => '10'],
                ['name' => 'status', 'type' => 'enum', 'required' => '1', 'enum_values' => 'new, paid , shipped'],
            ],
        ], $override);
    }

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/schemas')->assertRedirect(route('login'));
        $this->post('/schemas', $this->payload())->assertRedirect(route('login'));
    }

    public function test_registering_signs_the_user_in(): void
    {
        $this->post('/register', ['name' => 'Sara', 'email' => 'sara@example.com', 'password' => 'a-long-password', 'password_confirmation' => 'a-long-password'])
            ->assertRedirect(route('schemas.index'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'sara@example.com']);
    }

    public function test_login_rejects_a_wrong_password_and_accepts_the_right_one(): void
    {
        $user = User::factory()->create(['password' => 'correct-horse']);

        $this->post('/login', ['email' => $user->email, 'password' => 'nope'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => $user->email, 'password' => 'correct-horse'])->assertRedirect(route('schemas.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_schema_is_saved_with_its_fields_in_order(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/schemas', $this->payload());

        $schema = ApiSchema::firstOrFail();
        $response->assertRedirect(route('schemas.show', $schema));
        $this->assertSame($user->id, $schema->user_id);
        $this->assertSame(['quantity', 'status'], $schema->fields->pluck('name')->all());
        $this->assertSame(['new', 'paid', 'shipped'], $schema->fields[1]->enum_values);
        $this->assertTrue($schema->fields[0]->required);
        $this->assertFalse($schema->hasGenerated());
    }

    /** @dataProvider badPayloads */
    #[DataProvider('badPayloads')]
    public function test_invalid_schema_definitions_are_rejected(array $override, string $errorKey): void
    {
        $this->actingAs(User::factory()->create())->post('/schemas', $this->payload($override))->assertSessionHasErrors($errorKey);

        $this->assertDatabaseCount('api_schemas', 0);
    }

    /** @return array<string, array{array, string}> */
    public static function badPayloads(): array
    {
        $f = fn (array $field) => ['fields' => [array_merge(['name' => 'x', 'type' => 'integer'], $field)]];

        return [
            'no fields' => [['fields' => []], 'fields'],
            'bad field name' => [$f(['name' => 'Bad Name']), 'fields.0.name'],
            'duplicate names' => [['fields' => [['name' => 'a', 'type' => 'integer'], ['name' => 'a', 'type' => 'string']]], 'fields.1.name'],
            'unknown type' => [$f(['type' => 'uuid']), 'fields.0.type'],
            'min above max' => [$f(['min' => '9', 'max' => '3']), 'fields.0.min'],
            'integer min is text' => [$f(['min' => 'ten']), 'fields.0.min'],
            'bad date' => [$f(['type' => 'date', 'min' => '2026-02-30']), 'fields.0.min'],
            'date min after max' => [$f(['type' => 'date', 'min' => '2026-05-01', 'max' => '2026-04-01']), 'fields.0.min'],
            'length on integer' => [$f(['max_length' => '5']), 'fields.0.max_length'],
            'range on string' => [$f(['type' => 'string', 'min' => '1']), 'fields.0.min'],
            'enum without values' => [$f(['type' => 'enum']), 'fields.0.enum_values'],
            'enum value with comma chars' => [$f(['type' => 'enum', 'enum_values' => 'ok, bad;value']), 'fields.0.enum_values.1'],
            'pattern without sample' => [$f(['type' => 'string', 'pattern' => '/^a+$/']), 'fields.0.sample'],
            'sample does not match' => [$f(['type' => 'string', 'pattern' => '/^a+$/', 'sample' => 'bbb']), 'fields.0.sample'],
            'broken regex' => [$f(['type' => 'string', 'pattern' => '/(/', 'sample' => 'x']), 'fields.0.pattern'],
            'email max length too small' => [$f(['type' => 'email', 'max_length' => '5']), 'fields.0.max_length'],
            'unique on boolean' => [$f(['type' => 'boolean', 'unique' => '1']), 'fields.0.unique'],
            'relative path' => [['path' => 'api/orders'], 'path'],
            'method DELETE' => [['method' => 'DELETE'], 'method'],
        ];
    }

    public function test_generating_stores_cases_and_marks_the_schema_current(): void
    {
        $schema = $this->makeSchema(generate: false);

        $this->actingAs($schema->user)->post(route('schemas.generate', $schema))->assertRedirect(route('schemas.show', $schema));

        $schema->refresh();
        $this->assertTrue($schema->hasGenerated());
        $this->assertFalse($schema->isStale());
        $this->assertGreaterThan(50, $schema->cases()->count());
        $this->assertSame(0, $schema->cases()->where('source', '!=', 'generated')->count());
        $this->actingAs($schema->user)->get(route('schemas.show', $schema))->assertOk()->assertSee('Boundary')->assertSee('just below the maximum: 98');
    }

    public function test_editing_a_case_persists_and_marks_it_edited(): void
    {
        $schema = $this->makeSchema();
        $case = $schema->cases()->where('field_name', 'age')->where('category', 'boundary')->first();

        $this->actingAs($schema->user)->put(route('cases.update', [$schema, $case]), [
            'field_name' => 'age', 'category' => 'boundary', 'title' => 'age at 150', 'value' => '150', 'outcome' => 'rejected',
            'expected_status' => '422', 'reason' => 'far above the maximum',
        ])->assertRedirect(route('schemas.show', $schema));

        $case->refresh();
        $this->assertSame('age at 150', $case->title);
        $this->assertSame(150, $case->value());
        $this->assertFalse($case->accepted);
        $this->assertSame('edited', $case->source);
        $this->assertNotNull($case->fingerprint);
    }

    public function test_a_typed_value_is_read_as_json_when_it_parses_and_text_otherwise(): void
    {
        $schema = $this->makeSchema(generate: false);
        $base = ['field_name' => 'name', 'category' => 'invalid', 'outcome' => 'rejected', 'expected_status' => '422', 'reason' => 'r'];

        foreach (['true' => true, 'null' => null, '3.5' => 3.5, 'hello world' => 'hello world', '"quoted"' => 'quoted'] as $typed => $expected) {
            $this->actingAs($schema->user)->post(route('cases.store', $schema), $base + ['title' => $typed, 'value' => (string) $typed])->assertSessionHasNoErrors();
            $this->assertSame($expected, GeneratedCase::where('title', $typed)->firstOrFail()->value(), $typed);
        }
    }

    public function test_adding_a_manual_case_validates_the_field_and_status(): void
    {
        $schema = $this->makeSchema(generate: false);
        $this->actingAs($schema->user);

        $this->post(route('cases.store', $schema), ['field_name' => 'nope', 'category' => 'invalid', 'title' => 't', 'outcome' => 'rejected', 'expected_status' => '999', 'reason' => 'r'])
            ->assertSessionHasErrors(['field_name', 'expected_status']);
        $this->post(route('cases.store', $schema), ['field_name' => 'age', 'category' => 'invalid', 'title' => 'Age as word', 'value' => 'old', 'outcome' => 'rejected', 'expected_status' => '422', 'reason' => 'not a number'])
            ->assertSessionHasNoErrors();

        $case = $schema->cases()->firstOrFail();
        $this->assertSame('manual', $case->source);
        $this->assertSame('old', $case->value());
    }

    public function test_a_case_can_be_omitted_and_excluded_and_both_persist(): void
    {
        $schema = $this->makeSchema();
        $case = $schema->cases()->where('field_name', 'name')->where('category', 'invalid')->first();

        $this->actingAs($schema->user)->patch(route('cases.toggle', [$schema, $case]))->assertRedirect();
        $this->assertTrue($case->fresh()->excluded);
        $this->actingAs($schema->user)->patch(route('cases.toggle', [$schema, $case]))->assertRedirect();
        $this->assertFalse($case->fresh()->excluded);

        $this->actingAs($schema->user)->put(route('cases.update', [$schema, $case]), [
            'field_name' => 'name', 'category' => 'missing', 'title' => 'name left out', 'omitted' => '1', 'value' => 'ignored',
            'outcome' => 'rejected', 'expected_status' => '422', 'reason' => 'required',
        ]);
        $case->refresh();
        $this->assertTrue($case->omitted);
        $this->assertNull($case->input_value);
    }

    public function test_deleting_a_case_removes_it(): void
    {
        $schema = $this->makeSchema();
        $case = $schema->cases()->first();
        $count = $schema->cases()->count();

        $this->actingAs($schema->user)->delete(route('cases.destroy', [$schema, $case]))->assertRedirect(route('schemas.show', $schema));

        $this->assertModelMissing($case);
        $this->assertSame($count - 1, $schema->cases()->count());
    }

    public function test_regenerating_keeps_edits_manual_cases_and_exclusions_without_duplicates(): void
    {
        $schema = $this->makeSchema();
        $this->actingAs($schema->user);
        $generatedCount = $schema->cases()->count();

        $edited = $schema->cases()->where('field_name', 'age')->where('category', 'boundary')->first();
        $this->put(route('cases.update', [$schema, $edited]), [
            'field_name' => 'age', 'category' => 'boundary', 'title' => 'my wording', 'value' => (string) $edited->value(),
            'outcome' => $edited->accepted ? 'accepted' : 'rejected', 'expected_status' => (string) $edited->expected_status, 'reason' => 'mine',
        ]);
        $excluded = $schema->cases()->where('field_name', 'name')->where('category', 'invalid')->first();
        $this->patch(route('cases.toggle', [$schema, $excluded]));
        $this->post(route('cases.store', $schema), ['field_name' => 'age', 'category' => 'valid', 'title' => 'manual', 'value' => '50', 'outcome' => 'accepted', 'expected_status' => '201', 'reason' => 'm']);

        $this->post(route('schemas.generate', $schema))->assertSessionHas('status');

        $this->assertSame($generatedCount + 1, $schema->cases()->count(), 'edited case is not recreated, manual one is added');
        $this->assertSame('my wording', $edited->fresh()->title);
        $this->assertSame(1, $schema->cases()->where('source', 'manual')->count());
        $this->assertSame(1, $schema->cases()->where('source', 'edited')->count());
        $this->assertSame(1, $schema->cases()->where('excluded', true)->count());
        $this->assertTrue($schema->cases()->where('field_name', 'name')->where('category', 'invalid')->where('title', $excluded->title)->first()->excluded);
        $prints = $schema->cases()->whereNotNull('fingerprint')->pluck('fingerprint')->all();
        $this->assertSame($prints, array_values(array_unique($prints)));
    }

    public function test_changing_the_fields_marks_cases_stale_and_an_unchanged_save_does_not(): void
    {
        $schema = $this->makeSchema();
        $this->actingAs($schema->user);
        $same = $this->userSchemaData();
        $same['fields'] = array_map(fn ($f) => $f + ['enum_values' => $f['enum_values'] ?? null], $same['fields']);

        $this->put(route('schemas.update', $schema), $same)->assertSessionHasNoErrors();
        $this->assertFalse($schema->fresh()->isStale());

        $changed = $same;
        $changed['fields'][2]['max'] = '120';
        $this->put(route('schemas.update', $schema), $changed)->assertSessionHasNoErrors();

        $this->assertTrue($schema->fresh()->isStale());
        $this->get(route('schemas.show', $schema))->assertSee('field list changed');
        $this->post(route('schemas.generate', $schema));
        $this->assertFalse($schema->fresh()->isStale());
        $this->assertContains(121, $schema->cases()->where('field_name', 'age')->get()->map->value()->all());
    }

    public function test_the_list_can_be_filtered_by_class_and_state(): void
    {
        $schema = $this->makeSchema();
        $schema->cases()->where('field_name', 'age')->where('category', 'boundary')->first()->update(['excluded' => true, 'title' => 'EXCLUDED-MARKER']);
        $this->actingAs($schema->user);

        $this->get(route('schemas.show', ['schema' => $schema, 'class' => 'missing']))->assertOk()->assertSee('field omitted')->assertDontSee('malformed email');
        $this->get(route('schemas.show', ['schema' => $schema, 'state' => 'excluded']))->assertSee('EXCLUDED-MARKER')->assertDontSee('malformed email');
        $this->get(route('schemas.show', ['schema' => $schema, 'state' => 'included']))->assertDontSee('EXCLUDED-MARKER');
    }

    public function test_other_users_cannot_see_change_or_delete_a_schema(): void
    {
        $schema = $this->makeSchema();
        $case = $schema->cases()->first();
        $this->actingAs(User::factory()->create());

        $this->get(route('schemas.show', $schema))->assertForbidden();
        $this->get(route('schemas.edit', $schema))->assertForbidden();
        $this->put(route('schemas.update', $schema), $this->payload())->assertForbidden();
        $this->delete(route('schemas.destroy', $schema))->assertForbidden();
        $this->post(route('schemas.generate', $schema))->assertForbidden();
        $this->post(route('cases.store', $schema), [])->assertForbidden();
        $this->get(route('cases.edit', [$schema, $case]))->assertForbidden();
        $this->patch(route('cases.toggle', [$schema, $case]))->assertForbidden();
        $this->delete(route('cases.destroy', [$schema, $case]))->assertForbidden();
        $this->assertModelExists($schema);
    }

    public function test_a_case_cannot_be_reached_through_another_schema(): void
    {
        $mine = $this->makeSchema();
        $theirs = $this->makeSchema($mine->user, ['name' => 'Second']);
        $this->actingAs($mine->user);

        $this->get(route('cases.edit', [$mine, $theirs->cases()->first()]))->assertNotFound();
    }

    public function test_deleting_a_schema_removes_its_fields_and_cases(): void
    {
        $schema = $this->makeSchema();

        $this->actingAs($schema->user)->delete(route('schemas.destroy', $schema))->assertRedirect(route('schemas.index'));

        $this->assertDatabaseCount('api_schemas', 0);
        $this->assertDatabaseCount('schema_fields', 0);
        $this->assertDatabaseCount('test_cases', 0);
    }

    public function test_a_generator_failure_is_shown_and_leaves_existing_cases_alone(): void
    {
        $schema = $this->makeSchema();
        $count = $schema->cases()->count();
        $this->app->bind(TestCaseGenerator::class, fn () => new class implements TestCaseGenerator
        {
            public function generate(SchemaSpec $schema): array
            {
                throw new GenerationException('model offline');
            }
        });

        $this->actingAs($schema->user)->post(route('schemas.generate', $schema))->assertSessionHas('error', 'model offline');

        $this->assertSame($count, $schema->cases()->count());
    }

    public function test_the_openai_driver_without_a_key_fails_politely(): void
    {
        $schema = $this->makeSchema(generate: false);
        config(['testcases.driver' => 'openai', 'testcases.openai.api_key' => null]);

        $this->actingAs($schema->user)->post(route('schemas.generate', $schema))
            ->assertSessionHas('error', fn (string $m) => str_contains($m, 'OPENAI_API_KEY'));
        $this->assertSame(0, $schema->cases()->count());
    }

    public function test_an_unknown_driver_name_is_reported(): void
    {
        config(['testcases.driver' => 'banana']);

        $this->expectExceptionMessage('Unknown TESTCASE_DRIVER "banana"');
        app(TestCaseGenerator::class);
    }

    public function test_error_pages_use_the_house_layout(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('Abdallah Elhasany', false)->assertSee('Page not found')->assertSee('عبدالله الحسني');

        $schema = $this->makeSchema();
        $this->actingAs(User::factory()->create())->get(route('schemas.show', $schema))->assertForbidden()->assertSee('Abdallah Elhasany | عبدالله الحسني', false);
    }

    public function test_the_demo_seeder_builds_two_schemas_with_cases(): void
    {
        config(['demo.password' => 'seed-password-for-test']);

        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::count());
        $this->assertSame(2, ApiSchema::count());
        $this->assertTrue(ApiSchema::all()->every->hasGenerated());
        $this->post('/login', ['email' => config('demo.email'), 'password' => 'seed-password-for-test'])->assertRedirect(route('schemas.index'));
    }

    public function test_the_seeder_refuses_to_run_without_a_demo_password(): void
    {
        config(['demo.password' => null]);

        $this->expectExceptionMessage('DEMO_PASSWORD');
        $this->seed(DatabaseSeeder::class);
    }
}
