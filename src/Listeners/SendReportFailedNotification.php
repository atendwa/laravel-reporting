<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Listeners;

use Atendwa\Reporting\Events\ReportFailed;
use Atendwa\Reporting\Notifications\ReportFailedNotification;

final class SendReportFailedNotification
{
    public function handle(ReportFailed $reportFailed): void
    {
        ReportFailedNotification::send($reportFailed->report, $reportFailed->history);
    }
}
