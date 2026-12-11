<?php

declare(strict_types=1);

namespace Reporting\Providers;

use Illuminate\Console\Events\CommandStarting;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Reporting\Commands\CleanupReportsCommand;
use Reporting\Commands\ClearGeneratorCacheCommand;
use Reporting\Commands\InstallCommand;
use Reporting\Commands\MakeGeneratorCommand;
use Reporting\Commands\MakeReportFromGeneratorCommand;
use Reporting\Commands\ResetTablesCommand;
use Reporting\Commands\RunReportCommand;
use Reporting\Commands\RunTestsCommand;
use Reporting\Commands\SetupCommand;
use Reporting\Consts\CacheKeys;
use Reporting\Consts\CacheTtl;
use Reporting\Consts\Reporting;
use Reporting\Contracts\PdfGeneratorContract;
use Reporting\Events\ReportFailed;
use Reporting\Events\ReportGenerated;
use Reporting\Events\ReportScheduleUpdated;
use Reporting\Listeners\SendReportCompletedNotification;
use Reporting\Listeners\SendReportFailedNotification;
use Reporting\Models\Report;
use Reporting\Models\ReportHistory;
use Reporting\Models\ReportingSchedule;
use Reporting\Models\ReportSchedule;
use Reporting\Observers\ReportHistoryObserver;
use Reporting\Policies\ReportHistoryPolicy;
use Reporting\Policies\ReportingSchedulePolicy;
use Reporting\Policies\ReportPolicy;
use Reporting\Services\DompdfPdfGenerator;
use Reporting\Services\GeneratorDiscovery;
use Reporting\Services\MpdfPdfGenerator;
use Reporting\Support\Scalar;
use Reporting\Utilities\CooldownChecker;
use RuntimeException;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;
use Throwable;

final class ReportingServiceProvider extends PackageServiceProvider
{
    private bool $reportsScheduled = false;

    public function configurePackage(Package $package): void
    {
        $package
            ->name(Reporting::NAME)
            ->hasConfigFile()
            ->hasViews()
            ->discoversMigrations()
            ->runsMigrations()
            ->hasRoutes(['console', 'web'])
            ->hasCommands([
                MakeReportFromGeneratorCommand::class,
                ClearGeneratorCacheCommand::class,
                CleanupReportsCommand::class,
                InstallCommand::class,
                MakeGeneratorCommand::class,
                ResetTablesCommand::class,
                RunReportCommand::class,
                RunTestsCommand::class,
                SetupCommand::class,
            ]);
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(GeneratorDiscovery::class);
        $this->app->singleton(CooldownChecker::class);

        $this->app->bind(PdfGeneratorContract::class, function (Application $app): PdfGeneratorContract {
            $engine = config('reporting.pdf_engine', 'dompdf');

            return match ($engine) {
                default => $app->make(DompdfPdfGenerator::class),
                'mpdf' => $app->make(MpdfPdfGenerator::class),
            };
        });
    }

    /**
     * @throws RuntimeException
     */
    public function packageBooted(): void
    {
        $this->registerEventListeners();
        $this->registerModelObservers();
        $this->registerScheduledTasks();

        Gate::policy(ReportingSchedule::class, ReportingSchedulePolicy::class);
        Gate::policy(ReportHistory::class, ReportHistoryPolicy::class);
        Gate::policy(Report::class, ReportPolicy::class);
    }

    private function registerEventListeners(): void
    {
        Event::listen(ReportGenerated::class, SendReportCompletedNotification::class);
        Event::listen(ReportFailed::class, SendReportFailedNotification::class);
    }

    /**
     * @throws RuntimeException
     */
    private function registerModelObservers(): void
    {
        $clearCache = function (): void {
            Cache::forget(CacheKeys::SCHEDULED_REPORTS);
            event(new ReportScheduleUpdated);
        };

        Report::saved($clearCache);
        Report::deleted($clearCache);

        ReportSchedule::saved($clearCache);
        ReportSchedule::deleted($clearCache);

        ReportHistory::observe(ReportHistoryObserver::class);
    }

    /**
     * Report schedules live in the database, so they are only loaded when a schedule command starts. Loading them
     * whenever the Schedule resolved ran a query on every boot (web requests and tests included), since the package's
     * own console routes resolve it.
     */
    private function registerScheduledTasks(): void
    {
        Event::listen(CommandStarting::class, function (CommandStarting $event): void {
            if ($this->reportsScheduled || ! str_starts_with($event->command, 'schedule:')) {
                return;
            }

            $this->reportsScheduled = true;
            $this->scheduleReports($this->app->make(Schedule::class));
        });
    }

    private function scheduleReports(Schedule $schedule): void
    {
        try {
            /** @var array<int, array{report_id: int, cron: string, timezone: string, name: string}> $scheduled */
            $scheduled = Cache::remember(
                CacheKeys::SCHEDULED_REPORTS,
                CacheTtl::FIVE_MINUTES,
                fn (): array => $this->loadScheduledReports()
            );
        } catch (Throwable $throwable) {
            Log::error(
                'Failed to load scheduled reports for scheduling',
                ['exception' => $throwable],
            );

            return;
        }

        collect($scheduled)->each(function (array $item) use ($schedule): void {
            $schedule
                ->command(Reporting::NAME . ':run', [(string) $item['report_id']])
                ->timezone($item['timezone'])
                ->name($item['name'])
                ->withoutOverlapping()
                ->cron($item['cron'])
                ->onOneServer();
        });
    }

    /**
     * @return array<int, array{report_id: int, cron: string, timezone: string, name: string}>
     */
    private function loadScheduledReports(): array
    {
        return ReportSchedule::query()
            ->whereHas('schedule', fn ($q) => $q->where('is_active', operator: true))
            ->whereHas('report', fn ($q) => $q->where('is_active', operator: true))
            ->where('is_active', operator: true)
            ->with('schedule')->get()
            ->map(fn (ReportSchedule $reportSchedule): array => [
                'cron' => Scalar::text($reportSchedule->schedule?->cron_expression),
                'timezone' => Scalar::text($reportSchedule->schedule?->timezone),
                'report_id' => $reportSchedule->report_id,
                'name' => Scalar::text($reportSchedule->schedule?->name),
            ])->values()->all();
    }
}
