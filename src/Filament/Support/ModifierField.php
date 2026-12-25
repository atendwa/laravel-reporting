<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Filament\Support;

use Atendwa\Reporting\Support\Scalar;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;

final class ModifierField
{
    /**
     * @param  array<string, mixed>  $modifier
     */
    public static function make(array $modifier): DatePicker|Select|TextInput
    {
        $name = Scalar::text($modifier['name']);
        $options = self::options($modifier['options'] ?? []);

        $field = match ($modifier['type'] ?? 'text') {
            'date_range', 'date' => DatePicker::make($name),
            'select' => Select::make($name)->options($options),
            'multiselect' => Select::make($name)->options($options)->multiple(),
            'number' => TextInput::make($name)->numeric(),
            default => TextInput::make($name),
        };

        return $field->label(Scalar::text($modifier['label'] ?? $name, $name))
            ->required((bool) ($modifier['required'] ?? false))
            ->default($modifier['default'] ?? null);
    }

    /**
     * @return array<array-key, string|array<array-key, string>>
     */
    private static function options(mixed $options): array
    {
        return collect(is_array($options) ? $options : [])
            ->map(fn (mixed $option): string|array => is_array($option) ? array_map(fn (mixed $value): string => Scalar::text($value), $option) : Scalar::text($option))
            ->all();
    }
}
