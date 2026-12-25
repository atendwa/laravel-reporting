<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Consts;

use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Models\ReportHistory;
use Atendwa\Reporting\Models\ReportingSchedule;
use Atendwa\Reporting\Models\ReportSchedule;

final class Reporting
{
    public const string NAME = 'reporting';

    public const string DISPLAY_NAME = 'Reporting';

    public const array MODELS = [
        ReportSchedule::class,
        ReportHistory::class,
        ReportingSchedule::class,
        Report::class,
    ];

    public static function commandName(string $command): string
    {
        return self::NAME . ':' . $command;
    }
}
