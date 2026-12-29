<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Providers;

use Atendwa\Reporting\Commands\CleanupReportsCommand;
use Atendwa\Reporting\Commands\ClearGeneratorCacheCommand;
use Atendwa\Reporting\Commands\InstallCommand;
use Atendwa\Reporting\Commands\MakeGeneratorCommand;
use Atendwa\Reporting\Commands\MakeReportFromGeneratorCommand;
use Atendwa\Reporting\Commands\ResetTablesCommand;
use Atendwa\Reporting\Commands\RunReportCommand;
use Atendwa\Reporting\Commands\SetupCommand;
use Atendwa\Reporting\Consts\CacheKeys;
use Atendwa\Reporting\Consts\CacheTtl;
use Atendwa\Reporting\Consts\Reporting;
use Atendwa\Reporting\Contracts\PdfGeneratorContract;
use Atendwa\Reporting\Events\ReportFailed;
use Atendwa\Reporting\Events\ReportGenerated;
use Atendwa\Reporting\Events\ReportScheduleUpdated;
use Atendwa\Reporting\Listeners\SendReportCompletedNotification;
use Atendwa\Reporting\Listeners\SendReportFailedNotification;
use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Models\ReportHistory;
use Atendwa\Reporting\Models\ReportingSchedule;
use Atendwa\Reporting\Models\ReportSchedule;
use Atendwa\Reporting\Observers\ReportHistoryObserver;
use Atendwa\Reporting\Policies\ReportHistoryPolicy;
use Atendwa\Reporting\Policies\ReportingSchedulePolicy;
use Atendwa\Reporting\Policies\ReportPolicy;
use Atendwa\Reporting\Services\DompdfPdfGenerator;
use Atendwa\Reporting\Services\GeneratorDiscovery;
use Atendwa\Reporting\Services\MpdfPdfGenerator;
use Atendwa\Reporting\Support\Scalar;
use Atendwa\Reporting\Utilities\CooldownChecker;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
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
            ->hasRoutes(['web'])
            ->hasCommands([
                MakeReportFromGeneratorCommand::class,
                ClearGeneratorCacheCommand::class,
                CleanupReportsCommand::class,
                InstallCommand::class,
                MakeGeneratorCommand::class,
                ResetTablesCommand::class,
                RunReportCommand::class,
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

        // Not with loadRoutesFrom: that does nothing once the routes are cached, as they are in production.
        if ($this->app->runningInConsole()) {
            require __DIR__ . '/../../routes/console.php';
        }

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

        ReportingSchedule::saved($clearCache);
        ReportingSchedule::deleted($clearCache);

        ReportSchedule::saved($clearCache);
        ReportSchedule::deleted($clearCache);

        ReportHistory::observe(ReportHistoryObserver::class);
    }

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
                ->command(Reporting::NAME . ':run', [(string) $item['report_id'], '--scheduled'])
                ->timezone($item['timezone'])
                ->name($item['name'])
                ->withoutOverlapping(10)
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
