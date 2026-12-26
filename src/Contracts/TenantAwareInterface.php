<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Contracts;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

interface TenantAwareInterface
{
    public function isTenantAware(): bool;

    /**
     * @return array<string, mixed>
     */
    public function buildTenantModifier(): array;

    /**
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $builder
     * @param  array<string, mixed>  $modifiers
     *
     * @return Builder<TModel>
     */
    public function applyTenantScope(Builder $builder, array $modifiers): Builder;
}
