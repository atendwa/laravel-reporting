<?php

declare(strict_types=1);

use Atendwa\Reporting\Generator\TestGenerator;
use Atendwa\Reporting\Services\DompdfPdfGenerator;

it('cleans up temp files after merging', function (): void {
    config(['reporting.pdf_chunk_size' => 3]);

    $generator = new TestGenerator;
    $data = $generator->generate([]);
    $path = sys_get_temp_dir() . '/test_dompdf_cleanup_' . uniqid() . '.pdf';

    $tempFilesBefore = glob(sys_get_temp_dir() . '/rpt_chunk_*');

    try {
        $pdfGenerator = new DompdfPdfGenerator;
        $pdfGenerator->generate($generator, $data, [], $path);

        $tempFilesAfter = glob(sys_get_temp_dir() . '/rpt_chunk_*');
        expect($tempFilesAfter)->toEqual($tempFilesBefore);
    } finally {
        if (file_exists($path)) {
            unlink($path);
        }
    }
});

it('generates a cross-tab pdf when the generator groups its rows', function (): void {
    $data = reportRows([
        ['outlet' => 'Main', 'month' => 'Jan', 'total' => 100],
        ['outlet' => 'Kiosk', 'month' => 'Feb', 'total' => 25],
    ]);
    $path = sys_get_temp_dir() . '/test_dompdf_grouped_' . uniqid() . '.pdf';

    try {
        (new DompdfPdfGenerator)->generate(new TestGenerator, $data, ['category' => 'Alpha'], $path, 'portrait', [
            'group_rows_by' => 'outlet', 'group_columns_by' => 'month', 'group_value_column' => 'total',
        ]);

        expect(str_starts_with((string) file_get_contents($path), '%PDF'))->toBeTrue();
    } finally {
        if (file_exists($path)) {
            unlink($path);
        }
    }
});
