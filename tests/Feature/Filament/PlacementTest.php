<?php

declare(strict_types=1);

use Atendwa\Reporting\Filament\Clusters\Reporting;
use Atendwa\Reporting\Filament\Plugins\ReportingPlugin;
use Atendwa\Reporting\Filament\Resources\ReportHistoryResource;
use Atendwa\Reporting\Filament\Resources\ReportingScheduleResource;
use Atendwa\Reporting\Filament\Resources\ReportResource;
use Atendwa\Reporting\Tests\TestCase;
use Filament\Facades\Filament;
use Spatie\Permission\Models\Role;
use Support\Clusters\OfficeCluster;
use Support\Models\User;

beforeEach(function (): void {
    Filament::setCurrentPanel(TestCase::PANEL_ID);
    $admin = User::query()->create(['name' => 'Admin', 'email' => 'admin@example.test', 'password' => 'secret']);
    $admin->assignRole(Role::findOrCreate('super_admin'));
    $this->actingAs($admin);
});

it('has its own cluster and order without any setting', function (): void {
    foreach ([ReportResource::class => 1, ReportHistoryResource::class => 2, ReportingScheduleResource::class => 3] as $page => $sort) {
        expect($page::getCluster())->toBe(Reporting::class)
            ->and($page::getNavigationSort())->toBe($sort)
            ->and($page::getNavigationGroup())->toBeNull()
            ->and($page::getNavigationParentItem())->toBeNull()
            ->and($page::shouldRegisterNavigation())->toBeTrue();
    }

    expect(ReportResource::getNavigationIcon())->toBe('heroicon-o-document-text')
        ->and(ReportResource::getActiveNavigationIcon())->toBe('heroicon-o-document-text')
        ->and(Reporting::getNavigationIcon())->toBe('heroicon-o-document-chart-bar')
        ->and(ReportHistoryResource::getNavigationLabel())->toBe('Histories')
        ->and(Reporting::getNavigationLabel())->toBe('Reporting')
        ->and(Reporting::shouldRegisterNavigation())->toBeTrue()
        ->and(ReportResource::getUrl())->toEndWith('/reporting-test/reporting/reports');
});

it('puts the shared place on its own cluster, not on the pages inside it', function (): void {
    config()->set('reporting.navigation', ['group' => 'Finance', 'sort' => 40, 'parent_item' => 'Accounts', 'entry' => ['label' => 'Exports']]);

    expect(Reporting::getNavigationGroup())->toBe('Finance')
        ->and(Reporting::getNavigationSort())->toBe(40)
        ->and(Reporting::getNavigationParentItem())->toBe('Accounts')
        ->and(Reporting::getNavigationLabel())->toBe('Exports')
        ->and(ReportResource::getNavigationGroup())->toBeNull()
        ->and(ReportResource::getNavigationParentItem())->toBeNull()
        ->and(ReportResource::getNavigationSort())->toBe(1);
});

it('puts the shared place on the pages when they are in no cluster', function (): void {
    config()->set('reporting.navigation', ['cluster' => false, 'group' => 'Finance', 'sort' => 40, 'histories' => ['group' => 'Archive', 'sort' => 41]]);

    expect(ReportResource::getCluster())->toBeNull()
        ->and(ReportResource::getNavigationGroup())->toBe('Finance')
        ->and(ReportResource::getNavigationSort())->toBe(40)
        ->and(ReportHistoryResource::getNavigationGroup())->toBe('Archive')
        ->and(ReportHistoryResource::getNavigationSort())->toBe(41);
});

it('reads an older published config, and one that names no cluster', function (?string $cluster, string $expected): void {
    config()->set('reporting.navigation', ['cluster' => $cluster, 'group' => null]);

    expect(ReportResource::getCluster())->toBe($expected)
        ->and(ReportResource::shouldRegisterNavigation())->toBeTrue();
})->with([
    'its own' => [OfficeCluster::class, OfficeCluster::class],
    'none' => [null, Reporting::class],
    'one that does not exist' => ['Not\A\Cluster', Reporting::class],
]);

it('can be left out of the navigation', function (): void {
    config()->set('reporting.navigation.visible', false);

    expect(ReportResource::shouldRegisterNavigation())->toBeFalse()
        ->and(Reporting::shouldRegisterNavigation())->toBeFalse();
});

it('takes its place from the plugin before the config', function (): void {
    config()->set('reporting.navigation.histories', ['group' => 'Config', 'sort' => 99]);
    Filament::setCurrentPanel('placed');

    expect(ReportResource::getCluster())->toBe(OfficeCluster::class)
        ->and(ReportResource::getNavigationGroup())->toBeNull()
        ->and(ReportResource::getNavigationLabel())->toBe('Exports')
        ->and(ReportResource::getNavigationIcon())->toBe('heroicon-o-folder')
        ->and(ReportResource::getActiveNavigationIcon())->toBe('heroicon-s-folder')
        ->and(ReportHistoryResource::getCluster())->toBeNull()
        ->and(ReportHistoryResource::getNavigationGroup())->toBe('Finance')
        ->and(ReportHistoryResource::getNavigationSort())->toBe(3)
        ->and(ReportHistoryResource::getNavigationParentItem())->toBe('Accounts')
        ->and(ReportingScheduleResource::shouldRegisterNavigation())->toBeFalse();
});

it('keeps two panels apart, and what was set first when the plugin is there twice', function (): void {
    foreach ([TestCase::PANEL_ID, 'placed'] as $current) {
        Filament::setCurrentPanel($current);

        expect(ReportResource::getUrl(panel: TestCase::PANEL_ID))->toEndWith('/reporting-test/reporting/reports')
            ->and(ReportResource::getUrl(panel: 'placed'))->toEndWith('/placed/office/exports')
            ->and(ReportHistoryResource::getUrl(panel: 'placed'))->toEndWith('/placed/report-histories');
    }
});

it('opens the pages where they were placed', function (): void {
    $this->get('/placed/office/exports')->assertOk();
    $this->get('/placed/report-histories')->assertOk();
    $this->get('/placed/reporting/reports')->assertNotFound();
    $this->get('/reporting-test/reporting/reports')->assertOk();
});

it('offers the plugin of the current panel', function (): void {
    $plugin = ReportingPlugin::get();

    expect($plugin)->toBeInstanceOf(ReportingPlugin::class)
        ->and(ReportingPlugin::make()->canAccess())->toBeTrue();
});
