<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Concerns;

use Atendwa\Reporting\Support\Scalar;

trait HasPluginPrefixedTableName
{
    public function getTable(): string
    {
        return Scalar::text(config('reporting.table_prefix'), 'r_')
            . str(class_basename($this))->snake()->plural()->toString();
    }
}
