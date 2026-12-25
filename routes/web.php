<?php

declare(strict_types=1);

use Atendwa\Reporting\Http\Controllers\ReportFileController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('reporting')->name('reporting.')->group(function (): void {
    Route::get('preview/{reportHistory}', [ReportFileController::class, 'preview'])->name('preview');
    Route::get('download/{reportHistory}/pdf', [ReportFileController::class, 'pdf'])->name('download.pdf');
    Route::get('download/{reportHistory}/csv', [ReportFileController::class, 'csv'])->name('download.csv');
});
