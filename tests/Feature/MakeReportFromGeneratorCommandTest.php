<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Artisan;
use Reporting\Consts\Reporting;
use Reporting\Database\Factories\ReportFactory;
use Reporting\Models\Report;

it('keeps the existing reports when re-registering the generators fails part-way', function (): void {
    config(['reporting.generator_paths' => [__DIR__ . '/../../src/Generator']]);
    $report = ReportFactory::new()->createOne();
    Report::creating(fn (): never => throw new RuntimeException('The database went away.'));

    expect(fn (): int => Artisan::call(Reporting::NAME . ':make:report-from-generator', ['--regenerate' => true]))
        ->toThrow(RuntimeException::class, 'The database went away.');

    expect(Report::query()->whereKey($report->getKey())->exists())->toBeTrue();
});
