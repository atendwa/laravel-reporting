<?php

declare(strict_types=1);

use Atendwa\Reporting\Consts\ReportStatus;
use Atendwa\Reporting\Contracts\GeneratorInterface;
use Atendwa\Reporting\Generator\TestGenerator;
use Atendwa\Reporting\Jobs\GenerateReportJob;
use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Models\ReportHistory;
use Atendwa\Reporting\Models\ReportingSchedule;
use Atendwa\Reporting\Tests\TestCase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

it('sets up permissions, schedules and reports without Filament Shield', function (): void {
    config(['reporting.generator_paths' => [__DIR__ . '/../../src/Generator']]);

    $this->artisan('reporting:setup')->assertSuccessful();
    $this->artisan('reporting:setup')->assertSuccessful();

    expect(Permission::query()->where('name', 'ViewAny:Report')->count())->toBe(1)
        ->and(Permission::query()->where('name', 'ViewAny:ReportHistory')->exists())->toBeTrue()
        ->and(Permission::query()->where('name', 'Update:ReportingSchedule')->exists())->toBeTrue()
        ->and(Role::query()->where('name', 'super_admin')->sole()->permissions()->where('name', 'Create:ReportingSchedule')->exists())->toBeTrue()
        ->and(ReportingSchedule::query()->pluck('name')->all())->toBe(['Daily', 'Weekly', 'Monthly', 'Quarterly'])
        ->and(Report::query()->where('generator_class', TestGenerator::class)->count())->toBe(1);
});

it('scaffolds generators PHP can load', function (string $name, array $options): void {
    $path = app_path('Reports/Generators/' . $name . '.php');

    try {
        expect(Artisan::call('reporting:make:generator', ['name' => $name, '--no-interaction' => true, ...$options]))->toBe(0);

        require $path;

        $class = 'App\\Reports\\Generators\\' . $name;

        expect(new $class)->toBeInstanceOf(GeneratorInterface::class);
    } finally {
        File::delete($path);
    }
})->with([
    'plain' => ['LoadablePlain', []],
    'model' => ['LoadableModel', ['--model' => 'User']],
    'tenant' => ['LoadableTenant', ['--tenant' => true]],
]);

it('prunes runs older than the configured days, with their files', function (): void {
    $this->freezeSecond();
    Storage::fake('local');
    Storage::disk('local')->put('reports/old.csv', 'old');
    Storage::disk('local')->put('reports/old.pdf', 'old');
    Storage::disk('local')->put('reports/recent.pdf', 'recent');
    config(['reporting.cleanup_days' => 10]);
    $old = ReportHistory::factory()->createOne(['csv_file_path' => 'reports/old.csv', 'pdf_file_path' => 'reports/old.pdf', 'created_at' => now()->subDays(11)]);
    $recent = ReportHistory::factory()->createOne(['created_at' => now()->subDays(9)]);

    $this->artisan('reporting:prune')->assertSuccessful();

    expect(ReportHistory::query()->pluck('id')->all())->toBe([$recent->id])
        ->and($old->fresh())->toBeNull();
    Storage::disk('local')->assertMissing(['reports/old.csv', 'reports/old.pdf'])->assertExists('reports/recent.pdf');

    $this->artisan('reporting:prune', ['--days' => 8])->assertSuccessful();

    expect(ReportHistory::query()->count())->toBe(0);
});

it('falls back to 90 days when the days are not a number', function (): void {
    $this->freezeSecond();
    ReportHistory::factory()->createOne(['created_at' => now()->subDays(91)]);
    $kept = ReportHistory::factory()->createOne(['created_at' => now()->subDays(89)]);

    $this->artisan('reporting:prune', ['--days' => 'all'])->assertSuccessful();

    expect(ReportHistory::query()->pluck('id')->all())->toBe([$kept->id]);
});

it('queues a report with its filters from the command line', function (): void {
    Queue::fake([GenerateReportJob::class]);
    $report = Report::factory()->createOne(['is_active' => true, 'is_heavy' => false]);

    $this->artisan('reporting:run', ['report' => $report->id, '--modifiers' => '{"category":"Alpha"}'])->assertSuccessful();

    Queue::assertPushed(GenerateReportJob::class, fn (GenerateReportJob $job): bool => $job->report->is($report) && $job->modifiers === ['category' => 'Alpha']);
});

it('does not queue an unknown, inactive or recently run heavy report', function (): void {
    Queue::fake([GenerateReportJob::class]);
    $inactive = Report::factory()->createOne(['is_active' => false]);
    $heavy = Report::factory()->createOne(['is_active' => true, 'is_heavy' => true, 'cooldown_minutes' => 30]);
    ReportHistory::factory()->createOne(['report_id' => $heavy->id, 'status' => ReportStatus::STATUS_COMPLETED, 'completed_at' => now()]);

    $this->artisan('reporting:run', ['report' => 0])->assertFailed();
    $this->artisan('reporting:run', ['report' => $inactive->id])->assertFailed();
    $this->artisan('reporting:run', ['report' => $heavy->id])->assertFailed();
    Queue::assertNothingPushed();

    $this->artisan('reporting:run', ['report' => $heavy->id, '--force' => true])->assertSuccessful();
    Queue::assertPushed(GenerateReportJob::class);
});

it('empties the reporting tables only once confirmed', function (): void {
    Report::factory()->createOne();

    $this->artisan('reporting:plugin:reset')
        ->expectsConfirmation('This will permanently delete all data from Reporting tables. Continue?')
        ->assertSuccessful();
    expect(Report::query()->count())->toBe(1);

    $this->artisan('reporting:plugin:reset', ['--force' => true])->assertSuccessful();
    expect(Report::query()->count())->toBe(0);
});

it('says which table could not be emptied, and fails', function (): void {
    Report::factory()->createOne();
    Schema::drop((new ReportHistory)->getTable());

    $this->artisan('reporting:plugin:reset', ['--force' => true])
        ->expectsOutputToContain('Failed: ' . (new ReportHistory)->getTable())
        ->doesntExpectOutputToContain('tables have been reset')
        ->assertFailed();

    expect(Report::query()->count())->toBe(0);
});

/**
 * @return Collection<(int|string), mixed>
 */
function fakeShield(): Collection
{
    $calls = collect();
    $shield = Artisan::command('shield:generate {--resource=} {--panel=} {--ignore-existing-policies}', function () use ($calls): void {
        $calls->push([$this->option('resource'), $this->option('panel'), $this->option('ignore-existing-policies')]);
    });
    Artisan::registerCommand($shield);

    return $calls;
}

it('leaves the permissions to Filament Shield when it is installed', function (array $options, string $panel): void {
    $calls = fakeShield();

    $this->artisan('reporting:setup', $options)->assertSuccessful();

    expect($calls->all())->toBe([
        ['ReportResource', $panel, true],
        ['ReportHistoryResource', $panel, true],
        ['ReportingScheduleResource', $panel, true],
    ])->and(Permission::query()->count())->toBe(0);
})->with([
    'the chosen panel' => [['--panel' => 'office'], 'office'],
    'the default panel' => [[], TestCase::PANEL_ID],
]);

it('registers a generator written after the list of generators was cached', function (): void {
    config(['reporting.generator_paths' => []]);
    $this->artisan('reporting:setup')->assertSuccessful();
    expect(Report::query()->count())->toBe(0);

    config(['reporting.generator_paths' => [__DIR__ . '/../../src/Generator']]);
    $this->artisan('reporting:make:report-from-generator', ['--all' => true])->assertSuccessful();

    expect(Report::query()->sole()->generator_class)->toBe(TestGenerator::class);
});

it('runs with the filters saved on the report, unless others are given', function (): void {
    Queue::fake([GenerateReportJob::class]);
    $report = Report::factory()->createOne(['generator_class' => TestGenerator::class, 'is_heavy' => false, 'parameters' => ['category' => 'Beta', 'date_from' => null]]);

    $this->artisan('reporting:run', ['report' => $report->id, '--scheduled' => true])->assertSuccessful();
    $this->artisan('reporting:run', ['report' => $report->id, '--modifiers' => '{"category":"Alpha"}'])->assertSuccessful();

    Queue::assertPushed(GenerateReportJob::class, fn (GenerateReportJob $job): bool => $job->modifiers === ['category' => 'Beta'] && $job->source === 'scheduled');
    Queue::assertPushed(GenerateReportJob::class, fn (GenerateReportJob $job): bool => $job->modifiers === ['category' => 'Alpha'] && $job->source === 'manual');
});
