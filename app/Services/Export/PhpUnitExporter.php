<?php

declare(strict_types=1);

namespace App\Services\Export;

use App\Models\ApiSchema;
use App\Models\GeneratedCase;
use App\Services\Generation\ValueFactory;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Writes a Laravel feature test class with one test method per included case.
 * Every request is sent as JSON, so validation failures come back as 422.
 */
final class PhpUnitExporter
{
    public function __construct(private readonly ValueFactory $values) {}

    public function className(ApiSchema $schema): string
    {
        $studly = Str::studly(Str::ascii($schema->name));
        $studly = preg_replace('/[^A-Za-z0-9]/', '', $studly) ?? '';
        if ($studly === '' || ctype_digit($studly[0])) {
            $studly = 'Schema'.$studly;
        }

        return $studly.'GeneratedTest';
    }

    public function export(ApiSchema $schema): string
    {
        $schema->load('fields', 'cases');
        $spec = $schema->toSpec();
        $method = var_export($schema->method, true);
        $uri = ValueRenderer::php($schema->path);
        $status = $schema->success_status;

        $payload = ValueRenderer::php($this->values->payload($spec), 0);
        $class = $this->className($schema);
        $title = $this->comment($schema->name);

        $out = "<?php\n\ndeclare(strict_types=1);\n\nnamespace Tests\\Feature;\n\n";
        $out .= "use Illuminate\\Foundation\\Testing\\RefreshDatabase;\nuse Tests\\TestCase;\n\n";
        $out .= "/**\n * Generated test plan for \"{$title}\" ({$schema->method} {$this->comment($schema->path)}).\n";
        $out .= " * Requests are sent as JSON. Rejected cases expect HTTP 422 with an error on the field.\n */\n";
        $out .= "final class {$class} extends TestCase\n{\n    use RefreshDatabase;\n\n";
        $out .= "    /** @return array<string, mixed> a payload that satisfies every constraint */\n";
        $out .= "    private function validPayload(): array\n    {\n        return ".$this->indentBlock($payload).";\n    }\n";

        $included = $schema->cases->where('excluded', false)->sortBy(fn (GeneratedCase $c): array => [$c->category->rank(), $c->position, $c->id])->values();
        foreach ($this->methods($included, $method, $uri, $status) as $block) {
            $out .= "\n".$block;
        }

        return $out."}\n";
    }

    /** @return list<string> */
    private function methods(Collection $cases, string $method, string $uri, int $status): array
    {
        $blocks = [];
        foreach ($cases->values() as $index => $case) {
            $blocks[] = $this->methodFor($case, $index + 1, $method, $uri, $status);
        }

        return $blocks;
    }

    private function methodFor(GeneratedCase $case, int $number, string $method, string $uri, int $defaultStatus): string
    {
        $name = $this->methodName($case, $number);
        $field = $case->field_name;
        $lines = [];
        $lines[] = '    /** '.$case->category->label().': '.$this->comment($case->title).'. '.$this->comment($case->reason).' */';
        $lines[] = "    public function {$name}(): void";
        $lines[] = '    {';
        $lines[] = '        $payload = $this->validPayload();';
        if ($field !== null) {
            $key = ValueRenderer::php($field);
            $lines[] = $case->omitted
                ? "        unset(\$payload[{$key}]);"
                : "        \$payload[{$key}] = ".ValueRenderer::php($case->value()).';';
        }
        $lines[] = '';
        if ($case->needs_existing) {
            $lines[] = '        // The value must already exist, so create the record once first.';
            $lines[] = "        \$this->json({$method}, {$uri}, \$this->validPayload())->assertStatus({$defaultStatus});";
            $lines[] = '';
        }
        $lines[] = "        \$response = \$this->json({$method}, {$uri}, \$payload);";
        $lines[] = '';
        $lines[] = "        \$response->assertStatus({$case->expected_status});";
        if (! $case->accepted && $field !== null && $case->expected_status === 422) {
            $lines[] = '        $response->assertJsonValidationErrors(['.ValueRenderer::php($field).']);';
        }
        $lines[] = '    }';

        return implode("\n", $lines)."\n";
    }

    private function methodName(GeneratedCase $case, int $number): string
    {
        $parts = [
            sprintf('%03d', $number),
            $case->category->value,
            $case->field_name ?? 'general',
            $case->title,
        ];
        $slug = Str::slug(Str::ascii(implode(' ', $parts)), '_');
        $slug = substr($slug, 0, 90);

        return 'test_'.rtrim($slug, '_');
    }

    private function comment(string $text): string
    {
        return trim(str_replace(['*/', "\r", "\n"], ['* /', ' ', ' '], $text));
    }

    private function indentBlock(string $block): string
    {
        return str_replace("\n", "\n        ", $block);
    }
}
