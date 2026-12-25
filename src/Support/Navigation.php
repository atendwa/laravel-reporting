<?php

declare(strict_types=1);

namespace Reporting\Support;

use Filament\Clusters\Cluster;
use Reporting\Filament\Clusters\Reporting as ReportingCluster;

final class Navigation
{
    /**
     * @return class-string<Cluster>
     */
    public static function cluster(): string
    {
        $cluster = config('reporting.navigation.cluster');

        return is_string($cluster) && is_a($cluster, Cluster::class, true) ? $cluster : ReportingCluster::class;
    }

    public static function group(): ?string
    {
        $group = config('reporting.navigation.group');

        return is_string($group) && $group !== '' ? $group : null;
    }
}
