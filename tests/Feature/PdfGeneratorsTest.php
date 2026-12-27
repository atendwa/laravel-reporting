<?php

declare(strict_types=1);

use Atendwa\Reporting\Contracts\PdfGeneratorContract;
use Atendwa\Reporting\Generator\TestGenerator;
use Atendwa\Reporting\Services\DompdfPdfGenerator;
use Atendwa\Reporting\Services\MpdfPdfGenerator;
use Illuminate\Support\Facades\File;

/**
 * @param  array<int, array<string, mixed>>  $rows
 * @param  array<string, mixed>  $modifiers
 *
 * @return array{text: string, widths: list<int>}
 */
function printedPdf(array $rows, array $modifiers = [], string $orientation = 'landscape'): array
{
    $path = sys_get_temp_dir() . '/report-' . uniqid() . '.pdf';

    try {
        app(PdfGeneratorContract::class)->generate(new TestGenerator, reportRows($rows), $modifiers, $path, $orientation);
        $pdf = File::get($path);
    } finally {
        File::delete($path);
    }

    preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $streams);
    preg_match_all('~/Type /Page\b.*?/MediaBox \[\S+ \S+ (\d+)~s', $pdf, $pages);

    return [
        'text' => str_replace("\0", '', implode('', array_map(fn (string $stream): string => (string) @gzuncompress($stream), $streams[1]))),
        'widths' => array_map(intval(...), $pages[1]),
    ];
}

/**
 * @return array<int, array<string, mixed>>
 */
function numberedRows(int $count): array
{
    return array_map(fn (int $number): array => [
        'id' => $number, 'name' => "Item {$number}.", 'category' => 'Alpha', 'amount' => 10, 'date' => "2026-01-0{$number}",
    ], range(1, $count));
}

dataset('engines', [
    'dompdf' => ['dompdf', DompdfPdfGenerator::class],
    'mpdf' => ['mpdf', MpdfPdfGenerator::class],
]);

beforeEach(function (): void {
    config(['reporting.pdf_chunk_size' => 3]);
});

it('prints every row and column, on pages that all lie the same way', function (string $engine, string $class, string $orientation, int $width, int $rows): void {
    config(['reporting.pdf_engine' => $engine]);

    $pdf = printedPdf(numberedRows($rows), orientation: $orientation);

    expect(app(PdfGeneratorContract::class)::class)->toBe($class)
        ->and(array_values(array_unique($pdf['widths'])))->toBe([$width])
        ->and($pdf['text'])->toContain('Test Report', ...array_map(fn (int $number): string => "Item {$number}.", range(1, $rows)))
        ->toContain(...array_map(fn (int $number): string => "2026-01-0{$number}", range(1, $rows)));
})->with('engines')->with([
    'landscape' => ['landscape', 841],
    'portrait' => ['portrait', 595],
])->with([
    'one full part' => [3],
    'one row more than a part' => [4],
    'three parts' => [7],
]);

it('names the filters, and says when there are no rows', function (string $engine): void {
    config(['reporting.pdf_engine' => $engine]);

    expect(printedPdf([], ['category' => 'Alpha'])['text'])->toContain('Category: Alpha', 'No data');
})->with('engines');

it('prints markup in the data as plain text', function (string $engine): void {
    config(['reporting.pdf_engine' => $engine]);

    expect(printedPdf([[...numberedRows(1)[0], 'name' => '<b>Bold</b>']])['text'])->toContain('<b>Bold</b>');
})->with('engines');
