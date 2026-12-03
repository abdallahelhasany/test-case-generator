<?php

declare(strict_types=1);

namespace App\Services\Export;

use App\Models\ApiSchema;

final class CsvExporter
{
    public const HEADER = ['id', 'class', 'field', 'case', 'input', 'expected', 'status', 'reason', 'source'];

    /** UTF-8 with a byte order mark so spreadsheet apps read Arabic text correctly. */
    public function export(ApiSchema $schema): string
    {
        $schema->load('cases');
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, self::HEADER, ',', '"', '');
        $cases = $schema->cases->where('excluded', false)->sortBy(fn ($c): array => [$c->category->rank(), $c->position, $c->id]);
        foreach ($cases as $case) {
            fputcsv($handle, [
                $case->id,
                $case->category->value,
                $case->field_name ?? '',
                $case->title,
                $case->omitted ? '(field omitted)' : ValueRenderer::raw($case),
                $case->accepted ? 'accepted' : 'rejected',
                $case->expected_status,
                $case->reason,
                $case->source,
            ], ',', '"', '');
        }
        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }
}
