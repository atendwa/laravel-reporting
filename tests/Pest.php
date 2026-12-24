<?php

declare(strict_types=1);

use Atendwa\Reporting\Tests\TestCase;
use Illuminate\Support\Collection;

pest()->extend(TestCase::class)->in('Feature');

/**
 * @param  array<int, array<string, mixed>>  $rows
 *
 * @return Collection<int, array<string, mixed>>
 */
function reportRows(array $rows = []): Collection
{
    return collect(array_values($rows));
}
