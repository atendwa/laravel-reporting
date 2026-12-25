<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Filament\Resources\ReportingScheduleResource\Pages;

use Atendwa\Reporting\Filament\Resources\ReportingScheduleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

final class EditReportingSchedule extends EditRecord
{
    protected static string $resource = ReportingScheduleResource::class;

    /**
     * @return array<int, DeleteAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['updated_by'] = auth()->id();

        return $data;
    }
}
