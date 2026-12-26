<?php

declare(strict_types=1);

namespace Support\Generators;

use Atendwa\Reporting\Contracts\GeneratorInterface;
use Atendwa\Reporting\Contracts\TenantAwareInterface;
use Atendwa\Reporting\Generator\Concerns\IsTenantAware;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Support\Models\Team;

/**
 * One row per team, so the rows of a run are the teams it could see.
 */
final class TeamListGenerator implements GeneratorInterface, TenantAwareInterface
{
    use IsTenantAware;

    /**
     * @param  array<string, mixed>  $modifiers
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function generate(array $modifiers): Collection
    {
        return collect($this->applyTenantScope(Team::query(), $modifiers)->orderBy('id')->get(['name'])->all())
            ->map(fn (Team $team): array => $team->attributesToArray());
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getModifiers(): array
    {
        return [$this->buildTenantModifier()];
    }

    /**
     * @return Builder<Team>
     */
    public function options(): Builder
    {
        return $this->scopeOptionsToUserTeams(Team::query());
    }

    /**
     * @return array<int, string>
     */
    public function getHeaders(): array
    {
        return ['Name'];
    }

    public function getName(): string
    {
        return 'Teams';
    }

    public function getGroup(): string
    {
        return 'Test';
    }

    public function getDescription(): string
    {
        return 'The teams a run could see.';
    }

    /**
     * @param  array<string, mixed>  $modifiers
     */
    public function validateModifiers(array $modifiers): bool
    {
        return true;
    }

    public function estimateExecutionTime(): int
    {
        return 1;
    }

    public function isHeavy(): bool
    {
        return false;
    }

    /**
     * @return array<string, mixed>
     */
    public function getDefaultParameters(): array
    {
        return ['tenant_ids' => null];
    }

    public function getGroupingConfig(): ?array
    {
        return null;
    }

    protected function getTenantColumn(): string
    {
        return 'id';
    }
}
