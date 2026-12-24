<?php

declare(strict_types=1);

use Atendwa\Reporting\Consts\ReportStatus;
use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Models\ReportHistory;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Support\Models\User;

function fileUser(string ...$permissions): User
{
    $user = User::query()->create(['name' => 'Reader', 'email' => uniqid() . '@example.test', 'password' => 'secret']);
    collect($permissions)->each(fn (string $name) => $user->givePermissionTo(Permission::findOrCreate($name)));

    return $user;
}

function reportRun(?int $userId = null): ReportHistory
{
    Storage::disk('local')->put('reports/run.pdf', '%PDF-run');
    Storage::disk('local')->put('reports/run.csv', 'id,name');

    return ReportHistory::factory()->createOne([
        'report_id' => Report::factory()->createOne()->id,
        'status' => ReportStatus::STATUS_COMPLETED,
        'triggered_by_user_id' => $userId,
        'pdf_file_path' => 'reports/run.pdf',
        'csv_file_path' => 'reports/run.csv',
    ]);
}

beforeEach(function (): void {
    Storage::fake('local');
});

dataset('routes', ['reporting.preview', 'reporting.download.pdf', 'reporting.download.csv']);

it('refuses the files of a run to a signed-in user with no access to it', function (string $route): void {
    $this->actingAs(fileUser())->get(route($route, reportRun(userId: 999)))->assertForbidden();
})->with('routes');

it('refuses someone who may see histories but holds no role on the report', function (string $route): void {
    $user = fileUser('ViewAny:ReportHistory');
    $user->assignRole(Role::findOrCreate('Accountant'));

    $this->actingAs($user)->get(route($route, reportRun()))->assertForbidden();
})->with('routes');

it('refuses someone whose role is on the report but who may not see histories', function (): void {
    $role = Role::findOrCreate('Accountant');
    $user = fileUser();
    $user->assignRole($role);
    $run = reportRun();
    $run->report?->roles()->attach($role);

    $this->actingAs($user)->get(route('reporting.preview', $run))->assertForbidden();
});

it('opens a run to the person who started it', function (string $route): void {
    $user = fileUser();

    $this->actingAs($user)->get(route($route, reportRun($user->id)))->assertOk();
})->with('routes');

it('opens a run to someone who can see it on the Histories page', function (): void {
    $role = Role::findOrCreate('Accountant');
    $user = fileUser('ViewAny:ReportHistory');
    $user->assignRole($role);
    $run = reportRun();
    $run->report?->roles()->attach($role);

    $this->actingAs($user);

    $this->get(route('reporting.preview', $run))->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'inline; filename="run.pdf"');
    $this->get(route('reporting.download.csv', $run))->assertOk()
        ->assertHeader('Content-Disposition', 'attachment; filename="run.csv"')
        ->assertContent('id,name');
});

it('opens every run to the configured super admin role', function (): void {
    config(['reporting.super_admin_role' => 'Owner']);
    $owner = fileUser();
    $owner->assignRole(Role::findOrCreate('Owner'));
    $former = fileUser();
    $former->assignRole(Role::findOrCreate('super_admin'));
    $run = reportRun();

    $this->actingAs($owner)->get(route('reporting.preview', $run))->assertOk();
    $this->actingAs($former)->get(route('reporting.preview', $run))->assertForbidden();
});

it('answers not found when the file is gone', function (): void {
    $user = fileUser();
    $run = reportRun($user->id);
    Storage::disk('local')->delete('reports/run.pdf');

    $this->actingAs($user)->get(route('reporting.preview', $run))->assertNotFound();
});
