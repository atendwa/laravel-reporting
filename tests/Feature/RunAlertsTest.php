<?php

declare(strict_types=1);

use Atendwa\Reporting\Events\ReportFailed;
use Atendwa\Reporting\Events\ReportGenerated;
use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Models\ReportHistory;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Support\Models\User;

beforeEach(function (): void {
    Queue::fake([SendQueuedNotifications::class]);
    Storage::fake('local');
    $this->report = Report::factory()->createOne();
});

it('tells the person who started a run how it ended', function (string $class, string $title): void {
    $user = User::query()->create(['name' => 'Ann', 'email' => 'ann@example.test', 'password' => 'secret']);
    $run = ReportHistory::factory()->createOne(['report_id' => $this->report->id, 'triggered_by_user_id' => $user->id]);

    event(new $class($this->report, $run, new RuntimeException('No rows')));

    Queue::assertPushed(SendQueuedNotifications::class, fn (SendQueuedNotifications $job): bool => $job->notifiables->pluck('id')->all() === [$user->id] && data_get($job->notification, 'data.title') === $title);
})->with([
    'generated' => [ReportGenerated::class, 'Report Generated'],
    'failed' => [ReportFailed::class, 'Report Generation Failed'],
]);

it('tells nobody when nobody started the run', function (string $class): void {
    $run = ReportHistory::factory()->createOne(['report_id' => $this->report->id, 'triggered_by_user_id' => null]);

    event(new $class($this->report, $run, new RuntimeException('No rows')));

    Queue::assertNothingPushed();
})->with(['generated' => [ReportGenerated::class], 'failed' => [ReportFailed::class]]);

it('deletes the files with the run', function (): void {
    Storage::disk('local')->put('reports/a.csv', 'a');
    Storage::disk('local')->put('reports/a.pdf', 'a');
    $run = ReportHistory::factory()->createOne(['report_id' => $this->report->id, 'csv_file_path' => 'reports/a.csv', 'pdf_file_path' => 'reports/a.pdf']);

    $run->delete();

    Storage::disk('local')->assertMissing(['reports/a.csv', 'reports/a.pdf']);
});
