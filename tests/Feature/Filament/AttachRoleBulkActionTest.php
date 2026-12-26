<?php

declare(strict_types=1);

use Atendwa\Reporting\Database\Factories\ReportFactory;
use Atendwa\Reporting\Filament\Resources\ReportResource\Pages\ListReports;
use Atendwa\Reporting\Tests\TestCase;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Support\Models\User;
use Support\Testing\FilamentTestHelpers;

beforeEach(function (): void {
    Filament::setCurrentPanel(Filament::getPanel(TestCase::PANEL_ID));
});

it('attaches a role to every selected report, keeping the roles they already have', function (): void {
    FilamentTestHelpers::actingAsAuthorisedUser();
    $kept = Role::findOrCreate('Manager');
    $accountant = Role::findOrCreate('Accountant');
    $reports = ReportFactory::new()->createMany(3);
    $reports->firstOrFail()->roles()->attach($kept);

    Livewire::test(ListReports::class)
        ->selectTableRecords($reports)
        ->callAction(TestAction::make('attach_role')->table()->bulk(), ['role_id' => $accountant->id, 'can_access_all_tenants' => true])
        ->assertHasNoFormErrors();

    foreach ($reports as $report) {
        expect($report->refresh()->roles->pluck('name'))->toContain('Accountant');
    }

    $first = $reports->firstOrFail()->refresh();

    expect($first->roles->pluck('name'))->toContain('Manager')
        ->and((bool) data_get($first->roles->firstWhere('name', 'Accountant'), 'pivot.can_access_all_tenants'))->toBeTrue();
});

it('shows the action to super admins only', function (): void {
    $role = Role::findOrCreate('Reader');
    $user = User::query()->create([
        'name' => 'Reader',
        'email' => 'reader@example.test',
        'password' => 'secret',
    ]);
    $user->givePermissionTo(Permission::findOrCreate('ViewAny:Report'));
    $user->assignRole($role);
    ReportFactory::new()->createOne()->roles()->attach($role);
    $this->actingAs($user);

    Livewire::test(ListReports::class)->assertActionHidden(TestAction::make('attach_role')->table()->bulk());
});
