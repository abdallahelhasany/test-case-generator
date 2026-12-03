<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\SaveSchema;
use App\Enums\CaseCategory;
use App\Enums\FieldType;
use App\Http\Requests\SchemaRequest;
use App\Models\ApiSchema;
use App\Services\CoverageAnalyzer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SchemaController extends Controller
{
    public function index(Request $request): View
    {
        $schemas = $request->user()->schemas()
            ->withCount(['fields', 'cases as included_cases_count' => fn ($q) => $q->where('excluded', false)])
            ->latest('updated_at')
            ->get();

        return view('schemas.index', ['schemas' => $schemas]);
    }

    public function create(): View
    {
        return view('schemas.form', [
            'schema' => new ApiSchema(['kind' => 'endpoint', 'method' => 'POST', 'success_status' => 201]),
            'rows' => [$this->blankRow()],
            'types' => FieldType::cases(),
        ]);
    }

    public function store(SchemaRequest $request, SaveSchema $save): RedirectResponse
    {
        $schema = $save->handle($request->user(), null, $request->validated());

        return redirect()->route('schemas.show', $schema)->with('status', 'Schema saved. Generate its cases when you are ready.');
    }

    public function show(Request $request, ApiSchema $schema, CoverageAnalyzer $coverage): View
    {
        Gate::authorize('view', $schema);
        $schema->load('fields', 'cases');

        $category = CaseCategory::tryFrom((string) $request->query('class'));
        $state = in_array($request->query('state'), ['included', 'excluded'], true) ? $request->query('state') : null;
        $cases = $schema->cases
            ->when($category, fn ($c) => $c->where('category', $category))
            ->when($state === 'included', fn ($c) => $c->where('excluded', false))
            ->when($state === 'excluded', fn ($c) => $c->where('excluded', true))
            ->sortBy(fn ($c): array => [$c->category->rank(), $c->position, $c->id])
            ->values();

        return view('schemas.show', [
            'schema' => $schema,
            'cases' => $cases,
            'coverage' => $coverage->analyze($schema),
            'filterClass' => $category?->value,
            'filterState' => $state,
            'categories' => CaseCategory::cases(),
        ]);
    }

    public function edit(ApiSchema $schema): View
    {
        Gate::authorize('update', $schema);
        $schema->load('fields');

        return view('schemas.form', [
            'schema' => $schema,
            'rows' => old('fields', $schema->fields->map(fn ($f): array => [
                'name' => $f->name,
                'type' => $f->type->value,
                'required' => $f->required,
                'unique' => $f->is_unique,
                'min' => $f->min_value,
                'max' => $f->max_value,
                'min_length' => $f->min_length,
                'max_length' => $f->max_length,
                'pattern' => $f->pattern,
                'sample' => $f->sample,
                'enum_values' => implode(', ', $f->enum_values ?? []),
            ])->all()),
            'types' => FieldType::cases(),
        ]);
    }

    public function update(SchemaRequest $request, ApiSchema $schema, SaveSchema $save): RedirectResponse
    {
        Gate::authorize('update', $schema);
        $save->handle($request->user(), $schema, $request->validated());

        return redirect()->route('schemas.show', $schema)->with('status', 'Schema updated.');
    }

    public function destroy(ApiSchema $schema): RedirectResponse
    {
        Gate::authorize('delete', $schema);
        $schema->delete();

        return redirect()->route('schemas.index')->with('status', 'Schema deleted.');
    }

    /** @return array<string, mixed> */
    private function blankRow(): array
    {
        return ['name' => '', 'type' => 'string', 'required' => true, 'unique' => false, 'min' => '', 'max' => '',
            'min_length' => '', 'max_length' => '', 'pattern' => '', 'sample' => '', 'enum_values' => ''];
    }
}
