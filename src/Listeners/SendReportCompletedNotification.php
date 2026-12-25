<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Listeners;

use Atendwa\Reporting\Events\ReportGenerated;
use Atendwa\Reporting\Notifications\ReportCompletedNotification;

final class SendReportCompletedNotification
{
    public function handle(ReportGenerated $reportGenerated): void
    {
        ReportCompletedNotification::send(
            $reportGenerated->report,
            $reportGenerated->history,
        );
    }
}
