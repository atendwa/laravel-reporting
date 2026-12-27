<?php

declare(strict_types=1);

use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Models\ReportHistory;
use Atendwa\Reporting\Notifications\ReportCompletedNotification;
use Atendwa\Reporting\Notifications\ReportFailedNotification;
use Filament\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;
use Support\Models\User;

it('links the generated report to its preview page as well as its downloads', function (): void {
    Notification::fake();
    $user = User::query()->create([
        'name' => 'Jane',
        'email' => 'jane@example.test',
        'password' => 'secret',
    ]);
    $history = ReportHistory::factory()->create([
        'triggered_by_user_id' => $user->id,
        'pdf_file_path' => 'reports/a.pdf',
        'csv_file_path' => 'reports/a.csv',
    ]);

    ReportCompletedNotification::send($history->report()->firstOrFail(), $history);

    Notification::assertSentTo($user, DatabaseNotification::class, fn (DatabaseNotification $notification): bool => collect((array) ($notification->data['actions'] ?? []))->pluck('url', 'name')->all() === [
        'preview_pdf' => route('reporting.preview', $history),
        'download_pdf' => route('reporting.download.pdf', $history),
        'download_csv' => route('reporting.download.csv', $history),
    ]);
});

it('tells nobody when the person who started the run is gone', function (string $notification): void {
    Notification::fake();
    $history = ReportHistory::factory()->triggeredBy(999)->createOne();

    $notification::send($history->report()->firstOrFail(), $history);

    Notification::assertNothingSent();
})->with([
    'generated' => [ReportCompletedNotification::class],
    'failed' => [ReportFailedNotification::class],
]);

it('shows the name of a report and its error as plain text', function (string $notification, string $body): void {
    Notification::fake();
    $user = User::query()->create(['name' => 'Jane', 'email' => 'jane@example.test', 'password' => 'secret']);
    $report = Report::factory()->createOne(['name' => '<b>Sales</b>']);
    $history = ReportHistory::factory()->createOne(['report_id' => $report->id, 'triggered_by_user_id' => $user->id, 'error_message' => '<a href="https://evil.test">Open</a>']);

    $notification::send($report, $history);

    Notification::assertSentTo($user, DatabaseNotification::class, fn (DatabaseNotification $sent): bool => $sent->data['body'] === $body);
})->with([
    'generated' => [ReportCompletedNotification::class, 'Report: &lt;b&gt;Sales&lt;/b&gt; has been generated successfully.'],
    'failed' => [ReportFailedNotification::class, 'Report: &lt;b&gt;Sales&lt;/b&gt; failed: &lt;a href=&quot;https://evil.test&quot;&gt;Open&lt;/a&gt;'],
]);
