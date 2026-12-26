<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Utilities;

use Atendwa\Reporting\Consts\ReportStatus;
use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Models\ReportHistory;
use Atendwa\Reporting\Support\Scalar;

final class CooldownChecker
{
    public function getCooldownMinutes(Report $report): int
    {
        return $report->cooldown_minutes ?? Scalar::integer(config('reporting.default_cooldown_minutes', 30), 30);
    }

    public function isOnCooldown(Report $report): bool
    {
        return $this->findRecentHistory($report) instanceof ReportHistory;
    }

    public function findRecentHistory(Report $report): ?ReportHistory
    {
        $cooldownMinutes = $this->getCooldownMinutes($report);

        /** @var ReportHistory|null */
        return $report->histories()
            ->where('completed_at', '>=', now()->subMinutes($cooldownMinutes))
            ->where('status', ReportStatus::STATUS_COMPLETED)
            ->latest('completed_at')
            ->first();
    }
}
