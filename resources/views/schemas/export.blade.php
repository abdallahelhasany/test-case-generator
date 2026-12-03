@extends('layouts.app')
@section('title', 'Export '.$schema->name)
@section('content')
<div class="page-head">
    <div>
        <h1 class="title">Export</h1>
        <p class="meta">{{ $schema->name }} · excluded cases are left out of every format</p>
    </div>
    <a class="btn btn-quiet" href="{{ route('schemas.show', $schema) }}">Back to cases</a>
</div>

<div class="card">
    <div class="page-head" style="margin-bottom:12px">
        <div><h2 class="section" style="margin:0">PHPUnit test skeleton</h2>
            <p class="meta" style="margin:2px 0 0">Save as <code>tests/Feature/{{ $className }}.php</code>. One test method per case, requests sent as JSON.</p></div>
        <div class="actions"><button class="btn btn-sm" type="button" data-copy="code-phpunit">Copy</button>
            <a class="btn btn-sm btn-primary" href="{{ route('export.phpunit', $schema) }}">Download .php</a></div>
    </div>
    <pre class="code" id="code-phpunit">{{ $phpunit }}</pre>
</div>

<div class="card">
    <div class="page-head" style="margin-bottom:12px">
        <div><h2 class="section" style="margin:0">Markdown test plan</h2></div>
        <div class="actions"><button class="btn btn-sm" type="button" data-copy="code-md">Copy</button>
            <a class="btn btn-sm btn-primary" href="{{ route('export.markdown', $schema) }}">Download .md</a></div>
    </div>
    <pre class="code" id="code-md">{{ $markdown }}</pre>
</div>

<div class="card">
    <div class="page-head" style="margin-bottom:12px">
        <div><h2 class="section" style="margin:0">CSV</h2></div>
        <div class="actions"><button class="btn btn-sm" type="button" data-copy="code-csv">Copy</button>
            <a class="btn btn-sm btn-primary" href="{{ route('export.csv', $schema) }}">Download .csv</a></div>
    </div>
    <pre class="code" id="code-csv">{{ ltrim($csv, "\xEF\xBB\xBF") }}</pre>
</div>
@endsection
