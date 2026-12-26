<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Commands;

use Atendwa\Reporting\Consts\Reporting;
use Atendwa\Reporting\Consts\ReportSource;
use Atendwa\Reporting\Jobs\GenerateReportJob;
use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Support\Scalar;
use Atendwa\Reporting\Utilities\CooldownChecker;
use Illuminate\Console\Command;
use function Laravel\Prompts\error;
use function Laravel\Prompts\info;

final class RunReportCommand extends Command
{
    protected $signature = Reporting::NAME . ':run
        {report : The report ID}
        {--user= : User ID who triggered the report}
        {--force : Skip lock check}
        {--scheduled : Record the run as scheduled}
        {--modifiers= : JSON string of modifiers, instead of the ones saved on the report}';

    protected $description = 'Run a report generation job';

    public function handle(CooldownChecker $cooldownChecker): int
    {
        $report = $this->findReport();

        if (! $report instanceof Report) {
            error('Report not found.');

            return self::FAILURE;
        }

        if (! $report->is_active) {
            error('Report is not active.');

            return self::FAILURE;
        }

        $modifiers = $this->parseModifiers($report);

        if ($this->shouldCheckCooldown($report, $cooldownChecker)) {
            error('Report is currently on cooldown from a recent run.');

            return self::FAILURE;
        }

        $this->dispatchJob($report, $modifiers);

        info('Report ' . $report->name . ' has been queued for generation.');

        return self::SUCCESS;
    }

    private function findReport(): ?Report
    {
        return Report::query()->whereKey($this->argument('report'))->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function parseModifiers(Report $report): array
    {
        $raw = $this->option('modifiers');

        if (blank($raw)) {
            return array_filter($report->parameters ?? [], fn (mixed $value): bool => $value !== null);
        }

        $decoded = json_decode(Scalar::text($raw), associative: true);

        return is_array($decoded)
            ? collect($decoded)->mapWithKeys(fn (mixed $value, int|string $key): array => [(string) $key => $value])->all()
            : [];
    }

    private function shouldCheckCooldown(Report $report, CooldownChecker $cooldownChecker): bool
    {
        if ($this->option('force')) {
            return false;
        }

        return $report->is_heavy && $cooldownChecker->isOnCooldown($report);
    }

    /**
     * @param  array<string, mixed>  $modifiers
     */
    private function dispatchJob(Report $report, array $modifiers): void
    {
        $userId = $this->option('user') ? (int) $this->option('user') : null;

        GenerateReportJob::dispatch(
            $report,
            $modifiers,
            $userId,
            $this->option('scheduled') ? ReportSource::SOURCE_SCHEDULED : ReportSource::SOURCE_MANUAL,
        );
    }
}
