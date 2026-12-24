<?php

declare(strict_types=1);

use Atendwa\Reporting\Filament\Actions\ReportDownloadAction;
use Atendwa\Reporting\Generator\TestGenerator;
use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Models\ReportHistory;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

beforeEach(function (): void {
    Event::fake();
    Storage::fake('local');
    config(['reporting.disk' => 'local']);
    Report::query()->forceDelete();
});

/**
 * @param  array<string, mixed>  $data
 */
function downloadReport(string $generator, array $data = []): mixed
{
    return (new ReflectionMethod(ReportDownloadAction::class, 'handleDownload'))->invoke(null, $generator, $data);
}

function streamed(StreamedResponse $response): string
{
    ob_start();
    $response->sendContent();

    return (string) ob_get_clean();
}

it('says so when no report uses the generator', function (): void {
    expect(downloadReport(TestGenerator::class))->toBeNull();

    Notification::assertNotified('Report Not Found');
});

it('streams the CSV of a report that has no PDF', function (): void {
    Report::factory()->create([
        'generator_class' => TestGenerator::class,
        'is_heavy' => false,
        'generate_pdf' => false,
    ]);

    $response = downloadReport(TestGenerator::class);
    $history = ReportHistory::query()->sole();

    throw_unless($response instanceof StreamedResponse, RuntimeException::class, 'The CSV was not streamed.');

    expect($response->headers->get('Content-Type'))->toBe('text/csv')
        ->and(streamed($response))->toBe(Storage::disk('local')->get((string) $history->csv_file_path));
});

it('streams the PDF when it is asked for and was produced', function (): void {
    Report::factory()->create([
        'generator_class' => TestGenerator::class,
        'is_heavy' => false,
        'generate_pdf' => true,
    ]);

    $response = downloadReport(TestGenerator::class, ['_format' => 'pdf']);

    throw_unless($response instanceof StreamedResponse, RuntimeException::class, 'The PDF was not streamed.');

    expect($response->headers->get('Content-Type'))->toBe('application/pdf')
        ->and(streamed($response))->toStartWith('%PDF');
});

it('tells the user when the report fails', function (): void {
    Report::factory()->create([
        'generator_class' => 'App\\Reports\\Generators\\Missing',
        'is_heavy' => false,
    ]);

    expect(downloadReport('App\\Reports\\Generators\\Missing'))->toBeNull();

    Notification::assertNotified('Report Generation Failed');
});

it('tells the user when the run produced no file', function (): void {
    Report::factory()->create([
        'generator_class' => TestGenerator::class,
        'is_heavy' => false,
        'generate_csv' => false,
        'generate_pdf' => false,
    ]);

    expect(downloadReport(TestGenerator::class))->toBeNull();

    Notification::assertNotified('No File Available');
});
