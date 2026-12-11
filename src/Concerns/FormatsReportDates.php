<?php

declare(strict_types=1);

namespace Reporting\Concerns;

use Illuminate\Support\Carbon;
use Reporting\Support\Scalar;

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
