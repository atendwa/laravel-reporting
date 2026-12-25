<?php

declare(strict_types=1);

namespace Reporting\Filament\Resources\ReportHistoryResource\Pages;

use Filament\Resources\Pages\ViewRecord;
use Reporting\Filament\Resources\ReportHistoryResource;
use Reporting\Models\ReportHistory;
use Reporting\Support\Access;
use RuntimeException;

final class ViewReportHistory extends ViewRecord
{
    protected static string $resource = ReportHistoryResource::class;

    /**
     * @throws RuntimeException
     */
    public static function canAccess(array $parameters = []): bool
    {
        return Access::allows('viewAny', ReportHistory::class);
    }
}
