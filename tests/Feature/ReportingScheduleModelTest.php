<?php

declare(strict_types=1);

use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Models\ReportingSchedule;
use Atendwa\Reporting\Models\ReportSchedule;

it('supports multiple reports per schedule', function (): void {
    $schedule = ReportingSchedule::factory()->create();
    $reports = Report::factory()->count(3)->create();

    $reports->each(fn (Report $report) => ReportSchedule::factory()->create([
        'report_id' => $report->id,
        'reporting_schedule_id' => $schedule->id,
    ]));

    expect($schedule->refresh()->reports)->toHaveCount(3);
});
