<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Filament\Clusters;

use Atendwa\Reporting\Filament\Concerns\HasReportingPlacement;
use BackedEnum;
use Filament\Clusters\Cluster;

final class Reporting extends Cluster
{
    use HasReportingPlacement;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-chart-bar';

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) (self::placement('visible') ?? true) && parent::shouldRegisterNavigation();
    }

    protected static function placementKey(): string
    {
        return 'entry';
    }
}
