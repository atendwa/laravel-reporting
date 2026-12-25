<?php

declare(strict_types=1);

use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Models\ReportHistory;
use Atendwa\Reporting\Models\ReportingSchedule;
use Atendwa\Reporting\Models\ReportSchedule;

it('creates a report via factory', function (): void {
    $report = Report::factory()->create();

    expect($report->exists)->toBeTrue()
        ->and($report->name)->not->toBeNull()
        ->and($report->generator_class)->not->toBeNull()
        ->and($report->is_active)->toBeTrue();
});

it('creates a heavy report', function (): void {
    $report = Report::factory()->heavy()->create();

    expect($report->is_heavy)->toBeTrue();
});

it('creates an inactive report', function (): void {
    $report = Report::factory()->inactive()->create();

    expect($report->is_active)->toBeFalse();
});

// it('has histories relationship', function (): void {
//    $report = Report::factory()->create();
//    ReportHistory::factory()->count(3)->for($report)->create();
//
//    expect($report->histories()->get())->toHaveCount(3);
// });

it('has schedules relationship via pivot', function (): void {
    $report = Report::factory()->create();
    $schedule = ReportingSchedule::factory()->create();

    ReportSchedule::factory()->create([
        'report_id' => $report->id,
        'reporting_schedule_id' => $schedule->id,
    ]);

    expect($report->schedules)->toHaveCount(1);
    expect($report->reportSchedules)->toHaveCount(1);
});

it('puts the configured prefix in front of its tables', function (): void {
    expect((new Report)->getTable())->toBe('r_reports')
        ->and((new ReportHistory)->getTable())->toBe('r_report_histories')
        ->and((new ReportSchedule)->getTable())->toBe('r_report_schedules')
        ->and((new ReportingSchedule)->getTable())->toBe('r_reporting_schedules');

    config(['reporting.table_prefix' => 'acme_']);

    expect((new Report)->getTable())->toBe('acme_reports');
});
