<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Concerns;

use Atendwa\Reporting\Support\Scalar;
use Illuminate\Support\Carbon;

trait FormatsReportDates
{
    private function formatDate(mixed $value): string
    {
        if (blank($value)) {
            return '—';
        }

        return Carbon::parse(Scalar::text($value))->toFormattedDateString();
    }
}
