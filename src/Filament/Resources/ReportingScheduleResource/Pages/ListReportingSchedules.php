<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Filament\Resources\ReportingScheduleResource\Pages;

use Atendwa\Reporting\Filament\Resources\ReportingScheduleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

final class ListReportingSchedules extends ListRecords
{
    protected static string $resource = ReportingScheduleResource::class;

    /**
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
