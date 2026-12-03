@extends('layouts.app')
@section('title', 'Edit case')
@section('content')
<div class="page-head">
    <div>
        <h1 class="title">Edit case</h1>
        <p class="meta">{{ $schema->name }} · <code>{{ $schema->method }} {{ $schema->path }}</code>@if ($case->source === 'generated') · saving marks this generated case as edited, so regenerating keeps it @endif</p>
    </div>
</div>
<div class="card">
    @include('cases._form', ['action' => route('cases.update', [$schema, $case]), 'case' => $case, 'schema' => $schema, 'categories' => $categories, 'valueText' => $valueText, 'submit' => 'Save case'])
</div>
@endsection
