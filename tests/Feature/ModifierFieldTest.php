<?php

declare(strict_types=1);

use Atendwa\Reporting\Filament\Support\ModifierField;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

it('builds the field for each modifier type', function (string $type, string $class, bool $multiple): void {
    $field = ModifierField::make([
        'name' => 'region',
        'label' => 'Region',
        'type' => $type,
        'required' => true,
        'default' => 'north',
        'options' => ['north' => 'North'],
    ]);

    expect($field::class)->toBe($class)
        ->and($field->getName())->toBe('region')
        ->and($field->getLabel())->toBe('Region')
        ->and($field->isRequired())->toBeTrue()
        ->and($field->getDefaultState())->toBe('north');

    if ($field instanceof Select) {
        expect($field->isMultiple())
            ->toBe($multiple)
            ->and($field->getOptions())
            ->toBe(['north' => 'North']);
    }
})->with([
    'date' => ['date', DatePicker::class, false],
    'date_range' => ['date_range', DatePicker::class, false],
    'select' => ['select', Select::class, false],
    'multiselect' => ['multiselect', Select::class, true],
    'number' => ['number', TextInput::class, false],
    'text' => ['text', TextInput::class, false],
]);

it('falls back to a text field named after the modifier', function (): void {
    $field = ModifierField::make(['name' => 'reference']);

    expect($field::class)->toBe(TextInput::class)
        ->and($field->getLabel())->toBe('reference')
        ->and($field->isRequired())->toBeFalse();
});
