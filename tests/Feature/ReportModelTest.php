<?php

declare(strict_types=1);

use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Models\ReportHistory;
use Atendwa\Reporting\Models\ReportingSchedule;
use Atendwa\Reporting\Models\ReportSchedule;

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
