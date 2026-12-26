<?php

declare(strict_types=1);

use Atendwa\Reporting\Consts\CacheKeys;
use Atendwa\Reporting\Generator\TestGenerator;
use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Models\ReportHistory;
use Atendwa\Reporting\Models\ReportingSchedule;
use Illuminate\Support\Facades\Cache;
use Support\Generators\TeamListGenerator;
use Support\Generators\TenantAwareGenerator;

const COMMAND = 'reporting:make:report-from-generator';

beforeEach(fn () => config(['reporting.generator_paths' => [__DIR__ . '/../../src/Generator']]));

it('registers the generators that are chosen, and then has none left', function (): void {
    $this->artisan(COMMAND)
        ->expectsQuestion('Select generators to register (1 available):', [TestGenerator::class])
        ->assertSuccessful();
    $this->artisan(COMMAND)->assertSuccessful();

    expect(Report::query()->sole())
        ->generator_class->toBe(TestGenerator::class)
        ->group->toBe('Test Group');
});

it('says so when there is no generator', function (): void {
    config(['reporting.generator_paths' => []]);

    $this->artisan(COMMAND)->assertFailed();
});

it('drops the reports and their runs, and registers every generator again', function (): void {
    $old = Report::factory()->createOne(['generator_class' => TeamListGenerator::class]);
    ReportHistory::factory()->createOne(['report_id' => $old->id]);

    $this->artisan(COMMAND, ['--regenerate' => true])->assertSuccessful();

    expect(Report::query()->sole()->generator_class)->toBe(TestGenerator::class)
        ->and(ReportHistory::query()->count())->toBe(0);
});

it('points out a generator that is limited to teams', function (): void {
    config(['reporting.generator_paths' => [__DIR__ . '/../Support/Generators'], 'reporting.generator_namespaces' => ['Support\\Generators']]);

    $this->artisan(COMMAND, ['--all' => true])->assertSuccessful();
    Report::query()->forceDelete();
    $this->artisan('reporting:setup')->assertSuccessful();

    expect(Report::query()->pluck('generator_class')->all())->toContain(TeamListGenerator::class)
        ->not->toContain(TenantAwareGenerator::class);
});

it('keeps the group of a report that setup registers', function (): void {
    $this->artisan('reporting:setup')->assertSuccessful();

    expect(Report::query()->sole()->group)->toBe('Test Group');
});

it('forgets the list of generators', function (): void {
    $this->artisan('reporting:cache:clear')->assertSuccessful();
});

it('forgets the scheduled reports when the time of a schedule changes', function (): void {
    $schedule = ReportingSchedule::factory()->createOne();
    Cache::put(CacheKeys::SCHEDULED_REPORTS, ['old']);

    $schedule->update(['cron_expression' => '0 9 * * *']);

    expect(Cache::has(CacheKeys::SCHEDULED_REPORTS))->toBeFalse();
});
