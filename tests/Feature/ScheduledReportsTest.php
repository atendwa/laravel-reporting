<?php

declare(strict_types=1);

use Atendwa\Reporting\Models\ReportSchedule;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

/**
 * @return list<string>
 */
function scheduledReportCommands(): array
{
    return array_values(collect(app(Schedule::class)->events())
        ->map(fn (ScheduledEvent $event): string => (string) $event->command)
        ->filter(fn (string $command): bool => str_contains($command, 'reporting:run'))
        ->values()
        ->all());
}

function startCommand(string $name): void
{
    event(new CommandStarting($name, new ArrayInput([]), new NullOutput));
}

it('does not query report schedules until a schedule command starts', function (): void {
    ReportSchedule::factory()->create();
    DB::enableQueryLog();

    app()->forgetInstance(Schedule::class);
    app(Schedule::class);
    startCommand('migrate');

    expect(scheduledReportCommands())->toBeEmpty()
        ->and(collect(DB::getQueryLog())->pluck('query')->implode("\n"))->not->toContain('r_report_schedules');
});

it('schedules active reports when a schedule command starts, once', function (): void {
    $active = ReportSchedule::factory()->create();
    ReportSchedule::factory()->inactive()->create();

    startCommand('schedule:run');
    startCommand('schedule:list');

    expect(scheduledReportCommands())->toHaveCount(1)
        ->and(scheduledReportCommands()[0])->toContain("reporting:run {$active->report_id} --scheduled")
        ->and(collect(app(Schedule::class)->events())->sole(fn (ScheduledEvent $event): bool => str_contains((string) $event->command, 'reporting:run')))
        ->expiresAt->toBe(10)
        ->withoutOverlapping->toBeTrue()
        ->and(Artisan::all())->toHaveKey('reporting:run');
});

it('lets the other scheduled commands run when the report schedules cannot be read', function (): void {
    $log = Log::spy();
    Schema::drop((new ReportSchedule)->getTable());

    startCommand('schedule:run');

    expect(scheduledReportCommands())->toBeEmpty();
    $log->shouldHaveReceived('error')->once()->withArgs(fn (string $message, array $context): bool => $message === 'Failed to load scheduled reports for scheduling' && $context['exception'] instanceof QueryException);
});
