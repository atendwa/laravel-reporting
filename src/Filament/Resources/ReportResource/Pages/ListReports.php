<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Filament\Resources\ReportResource\Pages;

use Atendwa\Reporting\Filament\Resources\ReportResource;
use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Support\Access;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use RuntimeException;

final class ListReports extends ListRecords
{
    protected static string $resource = ReportResource::class;

    /**
     * @throws RuntimeException
     */
    public static function canAccess(array $parameters = []): bool
    {
        return Access::allows('viewAny', Report::class);
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->button()
                ->action(fn () => $this->redirect(ReportResource::getUrl('index'))),
        ];
    }
}
