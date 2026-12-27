<?php

declare(strict_types=1);

use Atendwa\Reporting\Jobs\GenerateReportJob;
use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Models\ReportHistory;
use Atendwa\Reporting\Models\ReportSchedule;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\SentMessage;

beforeEach(function (): void {
    ReportHistory::query()->delete();
    ReportSchedule::query()->delete();
    Report::query()->forceDelete();
});

it('goes on the configured queue, or the default one when none is set', function (?string $queue): void {
    config(['reporting.queue' => $queue]);

    expect((new GenerateReportJob(Report::factory()->createOne()))->queue)->toBe($queue);
})->with(['a queue of its own' => ['reporting'], 'the default' => [null]]);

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
