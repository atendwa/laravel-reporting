<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Filament\Concerns;

use Atendwa\Reporting\Filament\Plugins\ReportingPlugin;
use BackedEnum;
use Filament\Panel;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

trait HasReportingPlacement
{
    public static function getNavigationGroup(): string|UnitEnum|null
    {
        $group = self::placement('group');

        return $group instanceof UnitEnum || (is_string($group) && filled($group)) ? $group : null;
    }

    public static function getNavigationParentItem(): ?string
    {
        $item = self::placement('parent_item');

        return is_string($item) ? $item : null;
    }

    public static function getNavigationSort(): ?int
    {
        $sort = self::placement('sort');

        return is_int($sort) ? $sort : self::$navigationSort;
    }

    public static function getNavigationLabel(): string|Htmlable
    {
        $label = self::placement('label');

        return is_string($label) ? $label : parent::getNavigationLabel();
    }

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        $icon = self::placement('icon');

        return is_string($icon) || $icon instanceof BackedEnum ? $icon : parent::getNavigationIcon();
    }

    public static function getActiveNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        $icon = self::placement('active_icon');

        return is_string($icon) || $icon instanceof BackedEnum ? $icon : self::getNavigationIcon();
    }

    public static function getSlug(?Panel $panel = null): string
    {
        $slug = $panel instanceof Panel
            ? ReportingPlugin::whileOn($panel, fn (): mixed => self::placement('slug'))
            : self::placement('slug');

        return is_string($slug) ? $slug : parent::getSlug($panel);
    }

    abstract protected static function placementKey(): string;

    protected static function isInMainNavigation(): bool
    {
        return true;
    }

    private static function placement(string $key): mixed
    {
        $isShared = ! in_array($key, ['group', 'parent_item', 'sort'], true) || self::isInMainNavigation();
        $plugin = ReportingPlugin::current();

        return $plugin?->placement(self::class, $key)
            ?? ($isShared ? $plugin?->placement(ReportingPlugin::EVERY_PAGE, $key) : null)
            ?? config('reporting.navigation.' . self::placementKey() . ".{$key}")
            ?? ($isShared ? config("reporting.navigation.{$key}") : null);
    }
}
