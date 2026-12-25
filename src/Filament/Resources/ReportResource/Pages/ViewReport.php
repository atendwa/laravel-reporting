<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Filament\Resources\ReportResource\Pages;

use Atendwa\Reporting\Filament\Resources\ReportResource;
use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Support\Access;
use Filament\Resources\Pages\ViewRecord;
use RuntimeException;

final class ViewReport extends ViewRecord
{
    protected static string $resource = ReportResource::class;

    /**
     * @throws RuntimeException
     */
    public static function canAccess(array $parameters = []): bool
    {
        return Access::allows('viewAny', Report::class);
    }
}
