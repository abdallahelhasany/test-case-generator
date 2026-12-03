<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\GenerateTestCases;
use App\Actions\SaveTestCase;
use App\Enums\CaseCategory;
use App\Http\Requests\CaseRequest;
use App\Models\ApiSchema;
use App\Models\GeneratedCase;
use App\Services\Export\ValueRenderer;
use App\Services\Generation\GenerationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CaseController extends Controller
{
    public function generate(ApiSchema $schema, GenerateTestCases $generate): RedirectResponse
    {
        Gate::authorize('update', $schema);

        try {
            $result = $generate->handle($schema);
        } catch (GenerationException $e) {
            return redirect()->route('schemas.show', $schema)->with('error', $e->getMessage());
        }

        return redirect()->route('schemas.show', $schema)->with('status', sprintf(
            '%d cases generated. %d edited or manual cases kept, %d old generated cases replaced.',
            $result['created'], $result['kept'], $result['removed'],
        ));
    }

    public function store(CaseRequest $request, ApiSchema $schema, SaveTestCase $save): RedirectResponse
    {
        Gate::authorize('update', $schema);
        $save->handle($schema, null, $request->validated());

        return redirect()->route('schemas.show', $schema)->with('status', 'Case added.');
    }

    public function edit(ApiSchema $schema, GeneratedCase $case): View
    {
        Gate::authorize('update', $schema);
        $schema->load('fields');

        return view('cases.edit', [
            'schema' => $schema,
            'case' => $case,
            'categories' => CaseCategory::cases(),
            'valueText' => ValueRenderer::raw($case),
        ]);
    }

    public function update(CaseRequest $request, ApiSchema $schema, GeneratedCase $case, SaveTestCase $save): RedirectResponse
    {
        Gate::authorize('update', $schema);
        $save->handle($schema, $case, $request->validated());

        return redirect()->route('schemas.show', $schema)->with('status', 'Case saved.');
    }

    public function toggle(ApiSchema $schema, GeneratedCase $case): RedirectResponse
    {
        Gate::authorize('update', $schema);
        $case->update(['excluded' => ! $case->excluded]);

        return back()->with('status', $case->excluded ? 'Case excluded from exports.' : 'Case included again.');
    }

    public function destroy(ApiSchema $schema, GeneratedCase $case): RedirectResponse
    {
        Gate::authorize('update', $schema);
        $case->delete();

        return redirect()->route('schemas.show', $schema)->with('status', 'Case deleted.');
    }
}
