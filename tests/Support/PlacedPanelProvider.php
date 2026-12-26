<?php

declare(strict_types=1);

namespace Support;

use Atendwa\Reporting\Filament\Plugins\ReportingPlugin;
use Atendwa\Reporting\Filament\Resources\ReportHistoryResource;
use Atendwa\Reporting\Filament\Resources\ReportingScheduleResource;
use Atendwa\Reporting\Filament\Resources\ReportResource;
use Filament\Panel;
use Filament\PanelProvider;
use Support\Clusters\OfficeCluster;

class PlacedPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('placed')
            ->path('placed')
            ->discoverClusters(__DIR__ . '/Clusters', 'Support\\Clusters')
            ->plugin(ReportingPlugin::make()
                ->cluster(OfficeCluster::class)
                ->cluster(false, for: ReportHistoryResource::class)
                ->navigationGroup('Finance')
                ->navigationSort(7)
                ->navigationSort(3, for: ReportHistoryResource::class)
                ->navigationParentItem('Accounts', for: ReportHistoryResource::class)
                ->navigationLabel('Exports', for: ReportResource::class)
                ->navigationIcon('heroicon-o-folder', for: ReportResource::class)
                ->activeNavigationIcon('heroicon-s-folder', for: ReportResource::class)
                ->slug('exports', for: ReportResource::class)
                ->registerNavigation(false, for: ReportingScheduleResource::class))
            ->plugin(ReportingPlugin::make()->slug('files', for: ReportResource::class));
    }
}
