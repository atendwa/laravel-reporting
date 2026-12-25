<?php

declare(strict_types=1);

namespace Support;

use Atendwa\Reporting\Filament\Plugins\ReportingPlugin;
use Atendwa\Reporting\Tests\TestCase;
use Filament\Panel;
use Filament\PanelProvider;

class TestPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id(TestCase::PANEL_ID)
            ->path(TestCase::PANEL_ID)
            ->default()
            ->plugin(ReportingPlugin::make());
    }
}
