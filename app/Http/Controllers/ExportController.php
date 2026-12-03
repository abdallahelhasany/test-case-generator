<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\ApiSchema;
use App\Services\Export\CsvExporter;
use App\Services\Export\MarkdownExporter;
use App\Services\Export\PhpUnitExporter;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ExportController extends Controller
{
    public function show(ApiSchema $schema, MarkdownExporter $markdown, PhpUnitExporter $phpunit, CsvExporter $csv): View
    {
        Gate::authorize('export', $schema);

        return view('schemas.export', [
            'schema' => $schema,
            'markdown' => $markdown->export($schema),
            'phpunit' => $phpunit->export($schema),
            'csv' => $csv->export($schema),
            'className' => $phpunit->className($schema),
        ]);
    }

    public function markdown(ApiSchema $schema, MarkdownExporter $exporter): Response
    {
        Gate::authorize('export', $schema);

        return $this->download($exporter->export($schema), 'text/markdown; charset=UTF-8', $this->base($schema).'-test-plan.md');
    }

    public function csv(ApiSchema $schema, CsvExporter $exporter): Response
    {
        Gate::authorize('export', $schema);

        return $this->download($exporter->export($schema), 'text/csv; charset=UTF-8', $this->base($schema).'-test-cases.csv');
    }

    public function phpunit(ApiSchema $schema, PhpUnitExporter $exporter): Response
    {
        Gate::authorize('export', $schema);

        return $this->download($exporter->export($schema), 'text/x-php; charset=UTF-8', $exporter->className($schema).'.php');
    }

    private function download(string $body, string $type, string $filename): Response
    {
        return response($body, 200, [
            'Content-Type' => $type,
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function base(ApiSchema $schema): string
    {
        return Str::slug(Str::ascii($schema->name)) ?: 'schema';
    }
}
