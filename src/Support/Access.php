<?php

declare(strict_types=1);

namespace Reporting\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Reporting\Models\Report;
use RuntimeException;

final class Access
{
    public static function isAdministrator(): bool
    {
        $user = auth()->user();

        if ($user === null) {
            return false;
        }

        return method_exists($user, 'hasRole') && (bool) $user->hasRole('super_admin');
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
