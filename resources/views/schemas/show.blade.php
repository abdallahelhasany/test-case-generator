@extends('layouts.app')
@section('title', $schema->name)
@section('content')
@php
    $badge = ['valid' => 'b-valid', 'boundary' => 'b-boundary', 'invalid' => 'b-invalid', 'missing' => 'b-missing'];
    $cellClass = ['covered' => 'cell-covered', 'thin' => 'cell-thin', 'none' => 'cell-none', 'n/a' => 'cell-na'];
@endphp
<div class="page-head">
    <div>
        <h1 class="title">{{ $schema->name }}</h1>
        <p class="meta"><code>{{ $schema->method }} {{ $schema->path }}</code> · {{ ucfirst($schema->kind) }} · success {{ $schema->success_status }}, rejected 422</p>
    </div>
    <div class="actions">
        <a class="btn" href="{{ route('schemas.edit', $schema) }}">Edit schema</a>
        <a class="btn" href="{{ route('export.show', $schema) }}">Export</a>
        <form method="POST" action="{{ route('schemas.generate', $schema) }}">@csrf
            <button class="btn btn-primary" type="submit">{{ $schema->hasGenerated() ? 'Regenerate cases' : 'Generate cases' }}</button>
        </form>
    </div>
</div>

@if (! $schema->hasGenerated())
    <div class="flash flash-warn">No cases yet. Generate them from the {{ $schema->fields->count() }} field{{ $schema->fields->count() === 1 ? '' : 's' }} below.</div>
@elseif ($schema->isStale())
    <div class="flash flash-warn">The field list changed since the last generation. Regenerate to refresh the generated cases. Your edited and manual cases are kept.</div>
@endif

<div class="card">
    <div class="grid-stats">
        <div class="stat"><div class="num">{{ $coverage['included'] }}</div><div class="lbl">cases included</div></div>
        @foreach ($categories as $cat)
            <div class="stat"><div class="num">{{ $coverage['by_class'][$cat->value] }}</div><div class="lbl">{{ strtolower($cat->label()) }}</div></div>
        @endforeach
        <div class="stat"><div class="num">{{ $coverage['excluded'] }}</div><div class="lbl">excluded</div></div>
        <div class="stat"><div class="num">{{ $coverage['percent'] }}%</div><div class="lbl">coverage of applicable cells</div></div>
    </div>
</div>

<div class="card">
    <h2 class="section">Coverage by field and class</h2>
    <div class="table-wrap">
        <table class="data cov">
            <thead><tr><th style="text-align:left">Field</th>@foreach ($categories as $cat)<th>{{ $cat->label() }}</th>@endforeach</tr></thead>
            <tbody>
            @foreach ($coverage['fields'] as $row)
                <tr>
                    <td><code>{{ $row['name'] }}</code></td>
                    @foreach ($categories as $cat)
                        @php $st = $row['status'][$cat->value]; @endphp
                        <td class="cell {{ $cellClass[$st] }}">{{ $st === 'n/a' ? 'n/a' : $row['counts'][$cat->value].' '.$st }}</td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @if ($coverage['gaps'] || $coverage['thin'])
        <p class="hint" style="margin-top:12px">
            @if ($coverage['gaps'])<strong style="color:var(--danger)">Gaps:</strong> {{ implode(', ', $coverage['gaps']) }}. @endif
            @if ($coverage['thin'])<strong style="color:var(--warn)">Thin:</strong> {{ implode(', ', $coverage['thin']) }}. @endif
        </p>
    @endif
</div>

<div class="card">
    <h2 class="section">Cases</h2>
    <div class="tabs">
        <a class="tab {{ ! $filterClass ? 'active' : '' }}" href="{{ route('schemas.show', ['schema' => $schema, 'state' => $filterState]) }}">All</a>
        @foreach ($categories as $cat)
            <a class="tab {{ $filterClass === $cat->value ? 'active' : '' }}" href="{{ route('schemas.show', ['schema' => $schema, 'class' => $cat->value, 'state' => $filterState]) }}">{{ $cat->label() }}</a>
        @endforeach
        <span style="flex:1"></span>
        @foreach ([null => 'Any state', 'included' => 'Included', 'excluded' => 'Excluded'] as $key => $label)
            <a class="tab {{ $filterState === $key ? 'active' : '' }}" href="{{ route('schemas.show', array_filter(['schema' => $schema, 'class' => $filterClass, 'state' => $key])) }}">{{ $label }}</a>
        @endforeach
    </div>

    @if ($cases->isEmpty())
        <div class="empty">No cases match. @if (! $schema->hasGenerated()) Generate them to see the test plan. @endif</div>
    @else
    <div class="table-wrap">
        <table class="data">
            <thead><tr><th>Class</th><th>Field</th><th>Case</th><th>Input</th><th>Expected</th><th>Reason</th><th></th></tr></thead>
            <tbody>
            @foreach ($cases as $case)
                <tr class="{{ $case->excluded ? 'is-excluded' : '' }}" id="case-{{ $case->id }}">
                    <td><span class="badge {{ $badge[$case->category->value] }}">{{ $case->category->label() }}</span></td>
                    <td>@if ($case->field_name)<code>{{ $case->field_name }}</code>@else<span class="meta">whole payload</span>@endif</td>
                    <td><span class="case-title">{{ $case->title }}</span>
                        <div class="meta">
                            @if ($case->source !== 'generated')<span class="badge b-info">{{ $case->source }}</span>@endif
                            @if ($case->excluded)<span class="badge b-muted">excluded</span>@endif
                            @if ($case->needs_existing)<span class="badge b-muted">needs existing record</span>@endif
                        </div></td>
                    <td><span class="value mono">{{ \App\Services\Export\ValueRenderer::display($case) }}</span></td>
                    <td class="num-cell"><span class="badge {{ $case->accepted ? 'b-ok' : 'b-danger' }}">{{ $case->expected_status }}</span>
                        <div class="meta">{{ $case->accepted ? 'accepted' : 'rejected' }}</div></td>
                    <td style="max-width:300px">{{ $case->reason }}</td>
                    <td style="white-space:nowrap">
                        <form method="POST" action="{{ route('cases.toggle', [$schema, $case]) }}" style="display:inline">@csrf @method('PATCH')
                            <button class="btn btn-quiet btn-sm" type="submit">{{ $case->excluded ? 'Include' : 'Exclude' }}</button></form>
                        <a class="btn btn-quiet btn-sm" href="{{ route('cases.edit', [$schema, $case]) }}">Edit</a>
                        <form method="POST" action="{{ route('cases.destroy', [$schema, $case]) }}" style="display:inline" onsubmit="return confirm('Delete this case?')">@csrf @method('DELETE')
                            <button class="btn btn-quiet btn-sm" type="submit" style="color:var(--danger)">Delete</button></form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>

<div class="card">
    <h2 class="section">Add a case</h2>
    @include('cases._form', ['action' => route('cases.store', $schema), 'case' => null, 'schema' => $schema, 'categories' => $categories, 'valueText' => '', 'submit' => 'Add case'])
</div>

<form method="POST" action="{{ route('schemas.destroy', $schema) }}" onsubmit="return confirm('Delete this schema and all its cases?')" style="margin-top:16px">
    @csrf @method('DELETE')
    <button class="btn btn-quiet" style="color:var(--danger)" type="submit">Delete schema</button>
</form>
@endsection
