<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

/**
 * @mixin Model
 */
trait IsPrunable
{
    use Prunable;

    /**
     * @return Builder<covariant self>
     */
    public function prunable(): Builder
    {
        return $this->newQuery()->whereRaw('1 = 0');
    }
}
