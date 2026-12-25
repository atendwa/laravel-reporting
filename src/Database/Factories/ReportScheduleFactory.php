<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Database\Factories;

use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Models\ReportingSchedule;
use Atendwa\Reporting\Models\ReportSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReportSchedule>
 */
final class ReportScheduleFactory extends Factory
{
    protected $model = ReportSchedule::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reporting_schedule_id' => ReportingSchedule::factory(),
            'report_id' => Report::factory(),
            'is_active' => true,
        ];
    }

    public function inactive(): self
    {
        return $this->state(['is_active' => false]);
    }
}
