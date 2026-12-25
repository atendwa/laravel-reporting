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
     * Whether the signed-in user may open the files of a run: the person who started it, an administrator, or anyone
     * who can see the run on the Histories page.
     *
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

    public static function hasReports(): bool
    {
        $roles = self::roleIds();

        return $roles !== [] && Report::query()
            ->withoutGlobalScopes()
            ->whereHas('roles', fn (Builder $query) => $query->whereIn('roles.id', $roles))
            ->exists();
    }
}
