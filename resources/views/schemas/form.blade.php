@extends('layouts.app')
@section('title', $schema->exists ? 'Edit '.$schema->name : 'New schema')
@section('content')
<div class="page-head">
    <div>
        <h1 class="title">{{ $schema->exists ? 'Edit schema' : 'New schema' }}</h1>
        <p class="meta">Describe the request. Cases are generated from these constraints only.</p>
    </div>
</div>

<form method="POST" action="{{ $schema->exists ? route('schemas.update', $schema) : route('schemas.store') }}" novalidate>
    @csrf
    @if ($schema->exists) @method('PUT') @endif

    @if ($errors->any())
        <div class="flash flash-error" role="alert">Some details need fixing. The messages are next to the fields.</div>
    @endif

    <div class="card">
        <div class="form-grid">
            <div style="grid-column: span 2">
                <label class="lbl" for="name">Name</label>
                <input class="input" id="name" name="name" value="{{ old('name', $schema->name) }}" placeholder="Create user" required maxlength="120">
                @error('name')<div class="field-error">{{ $message }}</div>@enderror
            </div>
            <div>
                <label class="lbl" for="kind">Kind</label>
                <select class="input" id="kind" name="kind">
                    @foreach (['endpoint' => 'API endpoint', 'form' => 'Form'] as $v => $l)
                        <option value="{{ $v }}" @selected(old('kind', $schema->kind) === $v)>{{ $l }}</option>
                    @endforeach
                </select>
                @error('kind')<div class="field-error">{{ $message }}</div>@enderror
            </div>
            <div>
                <label class="lbl" for="method">Method</label>
                <select class="input" id="method" name="method">
                    @foreach (['POST', 'PUT', 'PATCH'] as $m)
                        <option @selected(old('method', $schema->method) === $m)>{{ $m }}</option>
                    @endforeach
                </select>
                @error('method')<div class="field-error">{{ $message }}</div>@enderror
            </div>
            <div style="grid-column: span 2">
                <label class="lbl" for="path">Path</label>
                <input class="input mono" id="path" name="path" value="{{ old('path', $schema->path) }}" placeholder="/api/users" required maxlength="200">
                @error('path')<div class="field-error">{{ $message }}</div>@enderror
            </div>
            <div>
                <label class="lbl" for="success_status">Success status</label>
                <select class="input" id="success_status" name="success_status">
                    @foreach ([200, 201, 202, 204] as $s)
                        <option @selected((int) old('success_status', $schema->success_status) === $s)>{{ $s }}</option>
                    @endforeach
                </select>
                @error('success_status')<div class="field-error">{{ $message }}</div>@enderror
            </div>
        </div>
    </div>

    <div class="card">
        <h2 class="section">Fields</h2>
        @error('fields')<div class="field-error" style="margin-bottom:8px">{{ $message }}</div>@enderror
        <div data-field-list>
            @foreach ($rows as $i => $row)
                @include('schemas._field_row', ['i' => $i, 'row' => $row, 'types' => $types])
            @endforeach
        </div>
        <template data-field-template>
            @include('schemas._field_row', ['i' => 0, 'row' => ['type' => 'string', 'required' => true], 'types' => $types])
        </template>
        <div style="margin-top:14px"><button type="button" class="btn" data-add-row>Add field</button></div>
        <p class="hint">Boundary cases come from min, max and length limits. A string with a pattern needs one sample that matches it. Unique fields get a duplicate-value case.</p>
    </div>

    <div class="actions" style="margin-top:16px">
        <button class="btn btn-primary" type="submit">{{ $schema->exists ? 'Save changes' : 'Save schema' }}</button>
        <a class="btn btn-quiet" href="{{ $schema->exists ? route('schemas.show', $schema) : route('schemas.index') }}">Cancel</a>
    </div>
</form>
@endsection
