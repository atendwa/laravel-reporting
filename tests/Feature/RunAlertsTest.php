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
    Queue::fake();
    Storage::fake('local');
    $this->report = Report::factory()->createOne();
});

it('tells the person who started a run, and nobody when there is no such person', function (string $event, bool $isKnown): void {
    $user = User::query()->create(['name' => 'Ann', 'email' => 'ann@example.test', 'password' => 'secret']);
    $run = ReportHistory::factory()->createOne(['report_id' => $this->report->id, 'triggered_by_user_id' => $isKnown ? $user->id : null]);

    event($event === ReportFailed::class ? new ReportFailed($this->report, $run, new RuntimeException('No rows')) : new ReportGenerated($this->report, $run));

    $isKnown ? Queue::assertPushed(SendQueuedNotifications::class) : Queue::assertNotPushed(SendQueuedNotifications::class);
})->with([ReportGenerated::class, ReportFailed::class])->with([true, false]);

it('deletes the files with the run', function (): void {
    Storage::disk('local')->put('reports/a.csv', 'a');
    Storage::disk('local')->put('reports/a.pdf', 'a');
    $run = ReportHistory::factory()->createOne(['report_id' => $this->report->id, 'csv_file_path' => 'reports/a.csv', 'pdf_file_path' => 'reports/a.pdf']);

    $run->delete();

    Storage::disk('local')->assertMissing(['reports/a.csv', 'reports/a.pdf']);
});
