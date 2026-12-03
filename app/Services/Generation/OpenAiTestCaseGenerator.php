<?php

declare(strict_types=1);

namespace App\Services\Generation;

use App\Enums\CaseCategory;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as Http;
use Illuminate\Support\Facades\Validator;

/**
 * HTTP adapter for an OpenAI-compatible chat completions endpoint.
 * Configured only through env vars (see config/testcases.php). The demo never uses it:
 * the default driver is the local deterministic generator.
 */
final class OpenAiTestCaseGenerator implements TestCaseGenerator
{
    private const SYSTEM_PROMPT = 'You generate API test cases for a Laravel validation schema. '
        .'Reply with one JSON object: {"cases":[{"field":string|null,"category":"valid|boundary|invalid|missing",'
        .'"title":string,"value":any,"omitted":bool,"accepted":bool,"expected_status":int,"reason":string,'
        .'"needs_existing":bool}]}. Use the schema success status for accepted cases and 422 for rejected ones. '
        .'Derive boundary values from the actual constraints. Cover every field. Output JSON only.';

    /** @param array{base_url?: ?string, api_key?: ?string, model?: ?string, timeout?: int} $config */
    public function __construct(private readonly Http $http, private readonly array $config) {}

    public function generate(SchemaSpec $schema): array
    {
        $key = $this->config['api_key'] ?? null;
        $base = $this->config['base_url'] ?? null;
        if (! is_string($key) || $key === '' || ! is_string($base) || $base === '') {
            throw new GenerationException('The OpenAI driver is selected but OPENAI_API_KEY or OPENAI_BASE_URL is not set.');
        }

        try {
            $response = $this->http
                ->withToken($key)
                ->acceptJson()
                ->timeout($this->config['timeout'] ?? 60)
                ->post(rtrim($base, '/').'/chat/completions', [
                    'model' => $this->config['model'] ?? 'gpt-4o-mini',
                    'temperature' => 0,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => self::SYSTEM_PROMPT],
                        ['role' => 'user', 'content' => json_encode($schema->toArray(), JSON_UNESCAPED_UNICODE)],
                    ],
                ]);
        } catch (ConnectionException $e) {
            throw new GenerationException('Could not reach the model endpoint: '.$e->getMessage(), 0, $e);
        }

        if ($response->failed()) {
            throw new GenerationException('The model endpoint answered with HTTP '.$response->status().'.');
        }

        $content = $response->json('choices.0.message.content');
        $decoded = is_string($content) ? json_decode($content, true) : null;
        if (! is_array($decoded) || ! isset($decoded['cases']) || ! is_array($decoded['cases']) || $decoded['cases'] === []) {
            throw new GenerationException('The model reply did not contain a list of cases.');
        }

        $collected = [];
        foreach ($decoded['cases'] as $index => $item) {
            $case = $this->toCase($schema, is_array($item) ? $item : [], $index);
            $collected[$case->fingerprint()] ??= $case;
        }

        return array_values($collected);
    }

    /** @param array<string, mixed> $item */
    private function toCase(SchemaSpec $schema, array $item, int $index): CaseSpec
    {
        $names = array_map(static fn (FieldSpec $f): string => $f->name, $schema->fields);
        $validator = Validator::make($item, [
            'field' => ['nullable', 'string', 'in:'.implode(',', $names)],
            'category' => ['required', 'in:'.implode(',', CaseCategory::values())],
            'title' => ['required', 'string', 'max:200'],
            'omitted' => ['sometimes', 'boolean'],
            'accepted' => ['required', 'boolean'],
            'expected_status' => ['required', 'integer', 'between:100,599'],
            'reason' => ['required', 'string', 'max:255'],
            'needs_existing' => ['sometimes', 'boolean'],
        ]);
        if ($validator->fails() || ! array_key_exists('value', $item) && empty($item['omitted'])) {
            throw new GenerationException('The model returned a malformed case at position '.($index + 1).'.');
        }

        $omitted = (bool) ($item['omitted'] ?? false);

        return new CaseSpec(
            field: $item['field'] ?? null,
            category: CaseCategory::from($item['category']),
            title: $item['title'],
            value: $omitted ? null : $item['value'],
            omitted: $omitted,
            accepted: (bool) $item['accepted'],
            expectedStatus: (int) $item['expected_status'],
            reason: $item['reason'],
            needsExisting: (bool) ($item['needs_existing'] ?? false),
        );
    }
}
