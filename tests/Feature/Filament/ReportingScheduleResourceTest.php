<?php

use Atendwa\Reporting\Database\Factories\ReportingScheduleFactory;
use Atendwa\Reporting\Filament\Resources\ReportingScheduleResource;
use Atendwa\Reporting\Tests\TestCase;
use Filament\Facades\Filament;
use function Support\Helpers\testFilamentResource;
use Support\Testing\FilamentResourceTester;
use Support\Testing\FilamentTestHelpers;

testFilamentResource();

beforeEach(function (): void {
    FilamentTestHelpers::actingAsAuthorisedUser();
    Filament::setCurrentPanel(Filament::getPanel(TestCase::PANEL_ID));

    $this->tester = new FilamentResourceTester(
        resourceClass: ReportingScheduleResource::class,
        factoryClass: ReportingScheduleFactory::class,
        searchAttribute: 'name',
    );
});
