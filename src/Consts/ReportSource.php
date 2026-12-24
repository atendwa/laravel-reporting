<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Consts;

final class ReportSource
{
    public const string SOURCE_SCHEDULED = 'scheduled';

    public const string SOURCE_MANUAL = 'manual';

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return [
            self::SOURCE_SCHEDULED => 'Scheduled',
            self::SOURCE_MANUAL => 'Manual',
        ];
    }
}
