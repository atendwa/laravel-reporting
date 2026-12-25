<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Reporting\Tests\TestCase;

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
