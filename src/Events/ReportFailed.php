<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Events;

use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Models\ReportHistory;
use Illuminate\Foundation\Events\Dispatchable;
use Throwable;

final readonly class ReportFailed
{
    use Dispatchable;

    public function __construct(
        public Report $report,
        public ReportHistory $history,
        public Throwable $exception,
    ) {}
}
