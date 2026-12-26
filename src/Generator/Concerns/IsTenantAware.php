<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Generator\Concerns;

use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Support\Access;
use Atendwa\Reporting\Support\Scalar;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;
use RuntimeException;

trait IsTenantAware
{
    public function isTenantAware(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function buildTenantModifier(): array
    {
        return [
            'name' => 'tenant_ids',
            'label' => 'Teams',
            'type' => 'multiselect',
            'required' => false,
            'default' => null,
            'validation' => 'nullable|array',
            'options' => $this->buildTenantOptions(),
        ];
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $builder
     * @param  array<string, mixed>  $modifiers
     *
     * @return Builder<TModel>
     */
    public function applyTenantScope(Builder $builder, array $modifiers): Builder
    {
        $tenantIds = $modifiers['tenant_ids'] ?? null;

        if ($tenantIds === null) {
            return $builder;
        }

        return $builder->whereIn($this->getTenantColumn(), (array) $tenantIds);
    }

    protected function getTenantColumn(): string
    {
        return 'team_id';
    }

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $builder
     *
     * @return Builder<TModel>
     */
    protected function scopeOptionsToUserTeams(Builder $builder): Builder
    {
        $teamIds = Access::teamIds();

        if ($teamIds === [] && (! auth()->check() || $this->currentUserCanAccessAllTenants())) {
            return $builder;
        }

        return $builder->whereIn($this->getTenantColumn(), $teamIds);
    }

    /**
     * @return array<int|string, string>
     */
    private function buildTenantOptions(): array
    {
        if ($this->currentUserCanAccessAllTenants()) {
            $teamModel = $this->teamModelClass();

            return $teamModel::query()
                ->where('is_default', false)
                ->orderBy('name')
                ->pluck('name', 'id')
                ->map(fn (mixed $name): string => Scalar::text($name))
                ->all();
        }

        return $this->resolveUserTeams()
            ->sortBy('name')
            ->pluck('name', 'id')
            ->map(fn (mixed $name): string => Scalar::text($name))
            ->all();
    }

    private function currentUserCanAccessAllTenants(): bool
    {
        $report = Report::query()
            ->where('generator_class', static::class)
            ->first();

        return $report === null ? Access::isAdministrator() : Access::allowsAllTeams($report);
    }

    /**
     * @return Collection<int, Model>
     */
    private function resolveUserTeams(): Collection
    {
        $user = auth()->user();
        $teams = $user !== null && method_exists($user, 'teams') ? $user->teams() : null;

        if (! $teams instanceof Relation) {
            return new Collection;
        }

        /** @var Collection<int, Model> $found */
        $found = Collection::wrap($teams->where('is_default', false)->get())->values();

        return $found;
    }

    /**
     * @return class-string<Model>
     */
    private function teamModelClass(): string
    {
        $teamModel = config('reporting.team_model');

        if (! is_string($teamModel) || ! is_a($teamModel, Model::class, true)) {
            throw new RuntimeException(
                'The "reporting.team_model" config value must be set to use IsTenantAware.'
            );
        }

        return $teamModel;
    }
}
