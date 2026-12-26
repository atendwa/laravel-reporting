<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Filament\Plugins;

use Atendwa\Reporting\Filament\Clusters\Reporting;
use Atendwa\Reporting\Filament\Resources\ReportHistoryResource;
use Atendwa\Reporting\Filament\Resources\ReportingScheduleResource;
use Atendwa\Reporting\Filament\Resources\ReportResource;
use BackedEnum;
use Closure;
use Filament\Clusters\Cluster;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\FilamentManager;
use Filament\Panel;
use Filament\Resources\Resource as FilamentResource;
use UnitEnum;

final class ReportingPlugin implements Plugin
{
    public const string EVERY_PAGE = '*';

    private const string ID = 'reporting-plugin';

    private static ?self $active = null;

    /**
     * @var array<string, array<string, mixed>>
     */
    private array $placements = [];

    public static function make(): self
    {
        return new self;
    }

    public static function get(): Plugin|FilamentManager
    {
        return filament(self::ID);
    }

    public static function current(): ?self
    {
        return self::$active ?? self::on(Filament::getCurrentOrDefaultPanel());
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     *
     * @return TResult
     */
    public static function whileOn(Panel $panel, Closure $callback): mixed
    {
        return self::activate(self::on($panel), $callback);
    }

    /**
     * @param  class-string<Cluster>|false  $cluster
     * @param  class-string<FilamentResource>|null  $for
     */
    public function cluster(string|false $cluster, ?string $for = null): self
    {
        return $this->place('cluster', $cluster, $for);
    }

    /**
     * @param  class-string<FilamentResource|Cluster>|null  $for
     */
    public function navigationGroup(string|UnitEnum|Closure $group, ?string $for = null): self
    {
        return $this->place('group', $group, $for);
    }

    /**
     * @param  class-string<FilamentResource|Cluster>|null  $for
     */
    public function navigationParentItem(string|Closure $item, ?string $for = null): self
    {
        return $this->place('parent_item', $item, $for);
    }

    /**
     * @param  class-string<FilamentResource|Cluster>|null  $for
     */
    public function navigationSort(int|Closure $sort, ?string $for = null): self
    {
        return $this->place('sort', $sort, $for);
    }

    /**
     * @param  class-string<FilamentResource|Cluster>|null  $for
     */
    public function registerNavigation(bool|Closure $condition = true, ?string $for = null): self
    {
        return $this->place('visible', $condition, $for);
    }

    /**
     * @param  class-string<FilamentResource|Cluster>  $for
     */
    public function navigationLabel(string|Closure $label, string $for = Reporting::class): self
    {
        return $this->place('label', $label, $for);
    }

    /**
     * @param  class-string<FilamentResource|Cluster>  $for
     */
    public function navigationIcon(string|BackedEnum|Closure $icon, string $for = Reporting::class): self
    {
        return $this->place('icon', $icon, $for);
    }

    /**
     * @param  class-string<FilamentResource|Cluster>  $for
     */
    public function activeNavigationIcon(string|BackedEnum|Closure $icon, string $for = Reporting::class): self
    {
        return $this->place('active_icon', $icon, $for);
    }

    /**
     * @param  class-string<FilamentResource|Cluster>  $for
     */
    public function slug(string $slug, string $for = Reporting::class): self
    {
        return $this->place('slug', $slug, $for);
    }

    public function placement(string $page, string $key): mixed
    {
        return value($this->placements[$page][$key] ?? null);
    }

    public function getId(): string
    {
        return self::ID;
    }

    public function register(Panel $panel): void
    {
        foreach (self::on($panel)->placements ?? [] as $page => $placement) {
            $this->placements[$page] = [...$this->placements[$page] ?? [], ...$placement];
        }

        self::activate($this, fn (): Panel => $panel
            ->discoverClusters(__DIR__ . '/../Clusters', 'Atendwa\\Reporting\\Filament\\Clusters')
            ->resources([
                ReportResource::class,
                ReportHistoryResource::class,
                ReportingScheduleResource::class,
            ]));
    }

    public function canAccess(): bool
    {
        return true;
    }

    public function boot(Panel $panel): void {}

    private static function on(?Panel $panel): ?self
    {
        $plugin = $panel?->hasPlugin(self::ID) ? $panel->getPlugin(self::ID) : null;

        return $plugin instanceof self ? $plugin : null;
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     *
     * @return TResult
     */
    private static function activate(?self $plugin, Closure $callback): mixed
    {
        $previous = self::$active;
        self::$active = $plugin;

        try {
            return $callback();
        } finally {
            self::$active = $previous;
        }
    }

    private function place(string $key, mixed $value, ?string $for): self
    {
        $this->placements[$for ?? self::EVERY_PAGE][$key] = $value;

        return $this;
    }
}
