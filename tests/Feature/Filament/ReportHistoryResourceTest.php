<?php

use Atendwa\Reporting\Database\Factories\ReportHistoryFactory;
use Atendwa\Reporting\Filament\Resources\ReportHistoryResource;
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
        ReportHistoryResource::class,
        ReportHistoryFactory::class,
        'name',
        true,
    );
});
