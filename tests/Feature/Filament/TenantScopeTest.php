<?php

use Atendwa\Reporting\Filament\Resources\ReportHistoryResource;
use Atendwa\Reporting\Filament\Resources\ReportingScheduleResource;
use Atendwa\Reporting\Filament\Resources\ReportResource;
use Filament\Resources\Resource;

it('keeps its resources out of a tenanted panel\'s scope', function (string $resource): void {
    throw_unless(is_a($resource, Resource::class, true), RuntimeException::class, $resource . ' is not a resource.');

    expect($resource::isScopedToTenant())->toBeFalse();
})->with([ReportResource::class, ReportHistoryResource::class, ReportingScheduleResource::class]);
