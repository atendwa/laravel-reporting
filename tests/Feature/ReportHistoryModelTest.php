<?php

declare(strict_types=1);

use Atendwa\Reporting\Models\ReportHistory;

it('gives the time of a run in milliseconds, and in seconds from one second', function (int $milliseconds, string $shown): void {
    expect(ReportHistory::factory()->createOne(['execution_time_ms' => $milliseconds])->formattedExecutionTime())->toBe($shown);
})->with([
    'just under a second' => [999, '999ms'],
    'one second' => [1000, '1s'],
    'more' => [2500, '2.5s'],
]);

it('formats file size', function (): void {
    $history = ReportHistory::factory()->create([
        'file_size' => 1536,
    ]);

    expect($history->formattedFileSize())->toBe('1.5 KB');
});

it('shows a dash for what is not known yet', function (): void {
    $history = ReportHistory::factory()->createOne(['execution_time_ms' => null, 'file_size' => null]);

    expect($history->formattedExecutionTime())->toBe('-')
        ->and($history->formattedFileSize())->toBe('-')
        ->and($history->isPending())->toBeTrue();
});
