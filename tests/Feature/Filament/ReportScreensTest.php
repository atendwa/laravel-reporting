<?php

declare(strict_types=1);

use Atendwa\Reporting\Consts\ReportStatus;
use Atendwa\Reporting\Filament\Resources\ReportHistoryResource\Pages\ListReportHistories;
use Atendwa\Reporting\Filament\Resources\ReportingScheduleResource\Pages\CreateReportingSchedule;
use Atendwa\Reporting\Filament\Resources\ReportingScheduleResource\Pages\EditReportingSchedule;
use Atendwa\Reporting\Filament\Resources\ReportResource\Pages\ListReports;
use Atendwa\Reporting\Filament\Resources\ReportResource\Pages\ViewReport;
use Atendwa\Reporting\Filament\Resources\ReportResource\RelationManagers\RolesRelationManager;
use Atendwa\Reporting\Filament\Resources\ReportResource\RelationManagers\SchedulesRelationManager;
use Atendwa\Reporting\Generator\TestGenerator;
use Atendwa\Reporting\Jobs\GenerateReportJob;
use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Models\ReportHistory;
use Atendwa\Reporting\Models\ReportingSchedule;
use Atendwa\Reporting\Notifications\ReportFailedNotification;
use Atendwa\Reporting\Tests\TestCase;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Support\Models\User;

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel(TestCase::PANEL_ID));
    Queue::fake();
    $this->admin = User::query()->create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret']);
    $this->admin->assignRole(Role::findOrCreate('super_admin'));
    $this->actingAs($this->admin);
});

it('queues a report with the filters chosen in the form', function (): void {
    $report = Report::factory()->createOne(['generator_class' => TestGenerator::class, 'is_heavy' => false]);

    Livewire::test(ListReports::class)
        ->callTableAction('generate', $report, ['category' => 'Alpha'])
        ->assertHasNoTableActionErrors();

    Queue::assertPushed(
        GenerateReportJob::class,
        fn (GenerateReportJob $job): bool => $job->report->is($report) && $job->userId === $this->admin->id && $job->modifiers['category'] === 'Alpha',
    );
    Notification::assertNotified('Report Queued');
});

it('does not queue a heavy report again during its cooldown', function (): void {
    $report = Report::factory()->createOne(['generator_class' => TestGenerator::class, 'is_heavy' => true, 'cooldown_minutes' => 30]);
    ReportHistory::factory()->createOne(['report_id' => $report->id, 'status' => ReportStatus::STATUS_COMPLETED, 'completed_at' => now()]);

    Livewire::test(ListReports::class)->callTableAction('generate', $report);

    Queue::assertNothingPushed();
    Notification::assertNotified('Report On Cooldown');
});

it('retries a failed run', function (): void {
    $run = ReportHistory::factory()->createOne(['report_id' => Report::factory()->createOne()->id, 'status' => ReportStatus::STATUS_FAILED]);

    Livewire::test(ListReportHistories::class)->callTableAction('retry', $run);

    Queue::assertPushed(GenerateReportJob::class, 1);
});

it('attaches roles to a report and switches their access to every team', function (): void {
    $report = Report::factory()->createOne();
    $role = Role::findOrCreate('Accountant');

    $manager = Livewire::test(RolesRelationManager::class, ['ownerRecord' => $report, 'pageClass' => ViewReport::class])
        ->callTableAction('attach', data: ['roles' => [$role->id], 'can_access_all_tenants' => false])
        ->assertHasNoTableActionErrors();

    expect($report->roles()->pluck('name')->all())->toBe(['Accountant']);

    $manager->callTableAction('toggleCrossTenantAccess', $role);

    expect($report->roles()->wherePivot('can_access_all_tenants', true)->count())->toBe(1);
});

it('creates and edits a schedule and lists it on a report', function (): void {
    foreach (['Create', 'Update', 'ViewAny', 'View'] as $ability) {
        $this->admin->givePermissionTo(Permission::findOrCreate($ability . ':ReportingSchedule'));
    }

    Livewire::test(CreateReportingSchedule::class)
        ->fillForm(['name' => 'Nightly', 'cron_expression' => '0 2 * * *', 'timezone' => 'UTC', 'is_active' => true])
        ->call('create')
        ->assertHasNoFormErrors();

    $schedule = ReportingSchedule::query()->where('name', 'Nightly')->sole();

    Livewire::test(EditReportingSchedule::class, ['record' => $schedule->getRouteKey()])
        ->fillForm(['name' => 'Every night'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($schedule->refresh()->name)->toBe('Every night');

    $report = Report::factory()->createOne();
    $report->schedules()->attach($schedule);

    Livewire::test(SchedulesRelationManager::class, ['ownerRecord' => $report, 'pageClass' => ViewReport::class])->assertSee('Every night');
});

it('tells the person who started a run that it failed', function (): void {
    $report = Report::factory()->createOne(['name' => 'Sales']);
    $run = ReportHistory::factory()->createOne(['report_id' => $report->id, 'triggered_by_user_id' => $this->admin->id, 'error_message' => 'No rows']);

    ReportFailedNotification::send($report, $run);

    Queue::assertPushed(SendQueuedNotifications::class);
});
