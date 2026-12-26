<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Support;

use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Models\ReportHistory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use RuntimeException;

final class Access
{
    public static function isAdministrator(): bool
    {
        $user = auth()->user();

        if ($user === null) {
            return false;
        }

        return method_exists($user, 'hasRole') && (bool) $user->hasRole(Scalar::text(config('reporting.super_admin_role'), 'super_admin'));
    }

    /**
     * @param  class-string  $model
     *
     * @throws RuntimeException
     */
    public static function allows(string $ability, string $model): bool
    {
        return self::isAdministrator() || (auth()->check() && Gate::allows($ability, $model) && self::hasReports());
    }

    /**
     * @throws RuntimeException
     */
    public static function allowsFiles(ReportHistory $reportHistory): bool
    {
        $userId = auth()->id();

        if ($userId !== null && (string) $reportHistory->triggered_by_user_id === (string) $userId) {
            return true;
        }

        return self::isAdministrator() || (
            Gate::allows('viewAny', ReportHistory::class)
            && $reportHistory->report()->whereHas(
                'roles',
                fn (Builder $query) => $query->whereIn('roles.id', self::roleIds()),
            )->exists()
        );
    }

    /**
     * @return array<int, int|string>
     */
    public static function roleIds(): array
    {
        $user = auth()->user();
        $relation = $user !== null && method_exists($user, 'roles') ? $user->roles() : null;

        return $relation instanceof Relation
            ? $relation->pluck('roles.id')->filter(fn (mixed $id): bool => is_int($id) || is_string($id))->values()->all()
            : [];
    }

    public static function allowsAllTeams(Report $report): bool
    {
        return self::isAdministrator() || $report->roles()
            ->whereIn('roles.id', self::roleIds())
            ->wherePivot('can_access_all_tenants', true)
            ->exists();
    }

    /**
     * @return array<int, int|string>
     */
    public static function teamIds(): array
    {
        $user = auth()->user();
        $teams = $user !== null && method_exists($user, 'teams') ? $user->teams() : null;

        return $teams instanceof Relation
            ? $teams->where('is_default', false)->pluck($teams->getRelated()->getQualifiedKeyName())
                ->filter(fn (mixed $id): bool => is_int($id) || is_string($id))->values()->all()
            : [];
    }

    /**
     * @param  array<string, mixed>  $modifiers
     *
     * @return array<string, mixed>
     */
    public static function limitToTeams(Report $report, array $modifiers): array
    {
        $chosen = array_filter((array) ($modifiers['tenant_ids'] ?? []), fn (mixed $id): bool => is_int($id) || (is_string($id) && $id !== ''));

        if (self::allowsAllTeams($report)) {
            return ['tenant_ids' => $chosen === [] ? null : array_values($chosen)] + $modifiers;
        }

        $own = self::teamIds();

        return ['tenant_ids' => $chosen === [] ? $own : array_values(array_intersect($own, $chosen))] + $modifiers;
    }

    public static function hasReports(): bool
    {
        $roles = self::roleIds();

        return $roles !== [] && Report::query()
            ->withoutGlobalScopes()
            ->whereHas('roles', fn (Builder $query) => $query->whereIn('roles.id', $roles))
            ->exists();
    }
}
