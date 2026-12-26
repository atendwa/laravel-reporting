<?php

declare(strict_types=1);

use Atendwa\Reporting\Generator\TestGenerator;
use Atendwa\Reporting\Jobs\GenerateReportJob;
use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Models\ReportHistory;
use Atendwa\Reporting\Models\ReportSchedule;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Symfony\Component\Mailer\SentMessage;

beforeEach(function (): void {
    ReportHistory::query()->delete();
    ReportSchedule::query()->delete();
    Report::query()->forceDelete();
});

it('dispatches with its report and filters', function (): void {
    Queue::fake();

    $report = Report::query()->firstWhere('generator_class', TestGenerator::class);

    if (blank($report)) {
        $report = Report::factory()->create([
            'generator_class' => TestGenerator::class,
        ]);
    }

    GenerateReportJob::dispatch($report, ['category' => 'Alpha']);

    Queue::assertPushed(GenerateReportJob::class, fn (GenerateReportJob $job): bool => $job->report->id === $report->id
        && $job->modifiers === ['category' => 'Alpha']);
});

it('constructs with correct properties', function (): void {
    $report = Report::factory()->create([
        'generator_class' => TestGenerator::class,
    ]);

    $job = new GenerateReportJob($report, ['category' => 'Alpha'], 5);

    expect($job->report->id)->toBe($report->id);
    expect($job->modifiers)->toBe(['category' => 'Alpha']);
    expect($job->userId)->toBe(5);
});

it('goes on the configured queue, or the default one when none is set', function (?string $queue): void {
    config(['reporting.queue' => $queue]);

    expect((new GenerateReportJob(Report::factory()->createOne()))->queue)->toBe($queue);
})->with(['reporting', null]);

it('runs a job that was queued under the old namespace', function (): void {
    $job = serialize(new GenerateReportJob(Report::factory()->createOne(), ['category' => 'Alpha']));
    $old = str_replace(
        ['O:40:"Atendwa\\Reporting\\Jobs\\', 's:31:"Atendwa\\Reporting\\Models\\Report"'],
        ['O:32:"Reporting\\Jobs\\', 's:23:"Reporting\\Models\\Report"'],
        $job,
    );

    expect($old)->not->toContain('Atendwa')
        ->and(unserialize($old))->toBeInstanceOf(GenerateReportJob::class);
});

it('mails the people named when a run nobody started fails for good', function (?string $addresses, ?int $userId, int $mails): void {
    config(['reporting.failure_email' => $addresses, 'mail.default' => 'array']);

    (new GenerateReportJob(Report::factory()->createOne(['name' => 'Weekly sales']), [], $userId))->failed(new RuntimeException('the database is gone'));

    $transport = Mail::mailer('array')->getSymfonyTransport();
    throw_unless($transport instanceof ArrayTransport, RuntimeException::class, 'Mail is not kept in memory.');
    $sent = $transport->messages()->map(fn (mixed $mail): string => $mail instanceof SentMessage ? $mail->toString() : '');

    expect($sent)->toHaveCount($mails)
        ->and($sent->filter(fn (string $mail): bool => str_contains($mail, 'the database is gone') && str_contains($mail, 'Weekly sales')))->toHaveCount($mails);
})->with([
    'nobody named' => [null, null, 0],
    'two people' => ['one@example.test, two@example.test', null, 1],
    'started by a person, who is told in the panel' => ['one@example.test', 5, 0],
]);
