@extends('layouts.app')
@section('title', 'Schemas')
@section('content')
<div class="page-head">
    <div>
        <h1 class="title">Your schemas</h1>
        <p class="meta">Describe an endpoint or a form. Get valid, boundary, invalid and missing cases back.</p>
    </div>
    <a class="btn btn-primary" href="{{ route('schemas.create') }}">New schema</a>
</div>

@if ($schemas->isEmpty())
    <div class="empty">
        <p style="margin:0 0 12px">No schemas yet. List the fields of an endpoint or form and generate its test plan.</p>
        <a class="btn btn-primary" href="{{ route('schemas.create') }}">Describe your first schema</a>
    </div>
@else
    <div class="card table-wrap" style="padding:0">
        <table class="data">
            <thead><tr><th>Name</th><th>Request</th><th class="num-cell">Fields</th><th class="num-cell">Included cases</th><th>Generated</th><th></th></tr></thead>
            <tbody>
            @foreach ($schemas as $schema)
                <tr>
                    <td><a href="{{ route('schemas.show', $schema) }}" style="color:var(--brand);font-weight:500">{{ $schema->name }}</a>
                        <div class="meta">{{ ucfirst($schema->kind) }}</div></td>
                    <td><code>{{ $schema->method }} {{ $schema->path }}</code></td>
                    <td class="num-cell">{{ $schema->fields_count }}</td>
                    <td class="num-cell">{{ $schema->included_cases_count }}</td>
                    <td>
                        @if (! $schema->hasGenerated())<span class="badge b-muted">not yet</span>
                        @elseif ($schema->isStale())<span class="badge b-warn">out of date</span>
                        @else<span class="badge b-ok">{{ $schema->generated_at->diffForHumans() }}</span>@endif
                    </td>
                    <td style="text-align:right"><a class="btn btn-sm" href="{{ route('schemas.show', $schema) }}">Open</a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
@endsection
