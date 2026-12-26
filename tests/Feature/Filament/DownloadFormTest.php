<?php

declare(strict_types=1);

use Atendwa\Reporting\Filament\Actions\ReportDownloadAction;
use Atendwa\Reporting\Generator\TestGenerator;
use Atendwa\Reporting\Models\Report;
use Filament\Forms\Components\Field;
use Illuminate\Support\Arr;

beforeEach(fn () => Report::query()->forceDelete());

/**
 * @param  array<string, mixed>  $presets
 *
 * @return list<string>
 */
function downloadFields(string $generator, array $presets = []): array
{
    $fields = Arr::wrap((new ReflectionMethod(ReportDownloadAction::class, 'buildSchema'))->invoke(null, $generator, $presets));

    return array_values(array_map(fn (mixed $field): string => $field instanceof Field ? $field->getName() : '', $fields));
}

it('asks for the filters that are not fixed, and for the format when there are two', function (): void {
    Report::factory()->createOne(['generator_class' => TestGenerator::class, 'generate_pdf' => true, 'generate_csv' => true]);

    expect(downloadFields(TestGenerator::class))->toBe(['date_from', 'date_to', 'category', '_format'])
        ->and(downloadFields(TestGenerator::class, ['category' => 'Alpha', 'date_to' => null]))->toBe(['date_from', '_format']);
});

it('asks nothing without a report, or with a generator that is gone', function (): void {
    expect(downloadFields(TestGenerator::class))->toBe([]);

    Report::factory()->createOne(['generator_class' => 'App\\Gone', 'generate_pdf' => false]);

    expect(downloadFields('App\\Gone'))->toBe([]);
});

it('is a button that opens a form', function (): void {
    $action = ReportDownloadAction::for(TestGenerator::class);

    expect($action->getName())->toBe('download_testgenerator')
        ->and($action->getLabel())->toBe('Download');
});
