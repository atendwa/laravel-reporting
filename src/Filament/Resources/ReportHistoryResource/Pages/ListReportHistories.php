<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Filament\Resources\ReportHistoryResource\Pages;

use Atendwa\Reporting\Filament\Resources\ReportHistoryResource;
use Atendwa\Reporting\Models\ReportHistory;
use Atendwa\Reporting\Support\Access;
use Filament\Resources\Pages\ListRecords;
use RuntimeException;

final class ListReportHistories extends ListRecords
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
