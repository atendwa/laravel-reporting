<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Filament\Concerns;

use Atendwa\Reporting\Filament\Clusters\Reporting;
use Atendwa\Reporting\Filament\Plugins\ReportingPlugin;
use Closure;
use Filament\Clusters\Cluster;
use Filament\Panel;
use Filament\Resources\ResourceConfiguration;

trait HasReportingNavigation
{
    use HasReportingPlacement;

    /**
     * @return class-string<Cluster>|null
     */
    public static function getCluster(): ?string
    {
        $cluster = self::placement('cluster');

        return match (true) {
            is_string($cluster) && is_subclass_of($cluster, Cluster::class) => $cluster,
            $cluster === false => null,
            default => Reporting::class,
        };
    }

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) (self::placement('visible') ?? true) && static::canAccess();
    }

    public static function getRouteBaseName(?Panel $panel = null): string
    {
        return $panel instanceof Panel
            ? ReportingPlugin::whileOn($panel, fn (): string => parent::getRouteBaseName($panel))
            : parent::getRouteBaseName();
    }

    public static function registerRoutes(
        Panel $panel,
        ?Closure $registerPageRoutes = null,
        ?ResourceConfiguration $configuration = null,
    ): void {
        ReportingPlugin::whileOn($panel, function () use ($panel, $registerPageRoutes, $configuration): void {
            parent::registerRoutes($panel, $registerPageRoutes, $configuration);
        });
    }

    protected static function isInMainNavigation(): bool
    {
        return self::getCluster() === null;
    }
}
