<?php

namespace Tests\Feature;

use App\Actions\GenerateTestCases;
use App\Services\Generation\GenerationException;
use App\Services\Generation\OpenAiTestCaseGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\BuildsSchemas;
use Tests\TestCase;

class OpenAiGeneratorTest extends TestCase
{
    use BuildsSchemas;
    use RefreshDatabase;

    private const CONFIG = ['base_url' => 'https://llm.test/v1/', 'api_key' => 'test-key-not-real', 'model' => 'unit-model', 'timeout' => 5];

    /** @param list<array<string, mixed>> $cases */
    private function reply(array $cases): array
    {
        return ['choices' => [['message' => ['content' => json_encode(['cases' => $cases])]]]];
    }

    private function good(): array
    {
        return [
            ['field' => 'age', 'category' => 'boundary', 'title' => 'at 99', 'value' => 99, 'accepted' => true, 'expected_status' => 201, 'reason' => 'max'],
            ['field' => 'age', 'category' => 'boundary', 'title' => 'at 100', 'value' => 100, 'accepted' => false, 'expected_status' => 422, 'reason' => 'over'],
            ['field' => 'name', 'category' => 'missing', 'title' => 'no name', 'omitted' => true, 'accepted' => false, 'expected_status' => 422, 'reason' => 'required'],
            ['field' => null, 'category' => 'invalid', 'title' => 'empty body', 'value' => [], 'accepted' => false, 'expected_status' => 422, 'reason' => 'nothing sent'],
        ];
    }

    private function generator(Factory $http): OpenAiTestCaseGenerator
    {
        return new OpenAiTestCaseGenerator($http, self::CONFIG);
    }

    public function test_it_posts_the_schema_to_the_configured_endpoint_and_parses_the_cases(): void
    {
        Http::fake(['llm.test/*' => Http::response($this->reply($this->good()))]);

        $cases = $this->generator(Http::getFacadeRoot())->generate($this->userSpec());

        $this->assertCount(4, $cases);
        $this->assertSame(99, $cases[0]->value);
        $this->assertTrue($cases[2]->omitted);
        $this->assertNull($cases[3]->field);
        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://llm.test/v1/chat/completions'
                && $request->hasHeader('Authorization', 'Bearer test-key-not-real')
                && $request['model'] === 'unit-model'
                && $request['temperature'] === 0
                && $request['response_format'] === ['type' => 'json_object']
                && str_contains($request['messages'][1]['content'], '"name":"Create user"')
                && str_contains($request['messages'][1]['content'], '"max":"99"');
        });
    }

    public function test_it_is_never_called_when_not_configured(): void
    {
        Http::fake();

        $this->expectException(GenerationException::class);
        $this->expectExceptionMessage('OPENAI_API_KEY');
        try {
            (new OpenAiTestCaseGenerator(Http::getFacadeRoot(), ['api_key' => null, 'base_url' => 'https://x.test']))->generate($this->userSpec());
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_an_http_error_becomes_a_generation_exception(): void
    {
        Http::fake(['llm.test/*' => Http::response(['error' => 'rate limited'], 429)]);

        $this->expectExceptionMessage('HTTP 429');
        $this->generator(Http::getFacadeRoot())->generate($this->userSpec());
    }

    public function test_a_connection_failure_becomes_a_generation_exception(): void
    {
        Http::fake(fn () => throw new ConnectionException('timed out'));

        $this->expectExceptionMessage('Could not reach the model endpoint');
        $this->generator(Http::getFacadeRoot())->generate($this->userSpec());
    }

    public function test_replies_that_are_not_json_cases_are_rejected(): void
    {
        foreach (['not json at all', json_encode(['cases' => []]), json_encode(['other' => 1])] as $content) {
            Http::fake(['llm.test/*' => Http::response(['choices' => [['message' => ['content' => $content]]]])]);
            try {
                $this->generator(Http::getFacadeRoot())->generate($this->userSpec());
                $this->fail('expected a GenerationException for: '.$content);
            } catch (GenerationException $e) {
                $this->assertStringContainsString('list of cases', $e->getMessage());
            }
        }
    }

    public function test_a_malformed_case_is_named_by_position(): void
    {
        $cases = $this->good();
        $cases[1]['category'] = 'sideways';
        Http::fake(['llm.test/*' => Http::response($this->reply($cases))]);

        $this->expectExceptionMessage('malformed case at position 2');
        $this->generator(Http::getFacadeRoot())->generate($this->userSpec());
    }

    public function test_a_case_for_an_unknown_field_is_rejected(): void
    {
        $cases = $this->good();
        $cases[0]['field'] = 'ghost';
        Http::fake(['llm.test/*' => Http::response($this->reply($cases))]);

        $this->expectExceptionMessage('malformed case at position 1');
        $this->generator(Http::getFacadeRoot())->generate($this->userSpec());
    }

    public function test_a_case_without_a_value_or_omitted_flag_is_rejected(): void
    {
        $cases = $this->good();
        unset($cases[0]['value']);
        Http::fake(['llm.test/*' => Http::response($this->reply($cases))]);

        $this->expectExceptionMessage('malformed case at position 1');
        $this->generator(Http::getFacadeRoot())->generate($this->userSpec());
    }

    public function test_duplicate_cases_from_the_model_are_merged(): void
    {
        $cases = [$this->good()[0], $this->good()[0]];
        Http::fake(['llm.test/*' => Http::response($this->reply($cases))]);

        $this->assertCount(1, $this->generator(Http::getFacadeRoot())->generate($this->userSpec()));
    }

    public function test_the_driver_can_be_selected_by_config_and_persists_its_cases(): void
    {
        config(['testcases.driver' => 'openai', 'testcases.openai' => self::CONFIG]);
        Http::fake(['llm.test/*' => Http::response($this->reply($this->good()))]);
        $schema = $this->makeSchema(generate: false);

        $result = app(GenerateTestCases::class)->handle($schema);

        $this->assertSame(['created' => 4, 'kept' => 0, 'removed' => 0], $result);
        $this->assertSame(4, $schema->cases()->count());
        $this->assertSame(99, $schema->cases()->where('title', 'at 99')->first()->value());
        $this->assertTrue($schema->cases()->where('omitted', true)->exists());
    }
}
