<?php

declare(strict_types=1);

namespace Reporting\Filament\Resources\ReportResource\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Reporting\Filament\Resources\ReportResource;
use Reporting\Models\Report;
use Reporting\Support\Access;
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
