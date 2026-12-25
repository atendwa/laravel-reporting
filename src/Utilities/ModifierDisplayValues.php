<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Utilities;

use Atendwa\Reporting\Contracts\GeneratorInterface;
use Atendwa\Reporting\Support\Scalar;

final class ModifierDisplayValues
{
    /**
     * @param  array<string, mixed>  $modifiers
     *
     * @return array<string, string>
     */
    public function resolve(GeneratorInterface $generator, array $modifiers): array
    {
        $definitions = collect($generator->getModifiers())->keyBy('name');

        return collect($modifiers)->mapWithKeys(function (mixed $value, string|int $key) use ($definitions): array {
            $definition = $definitions->get($key);
            $label = Scalar::text(data_get($definition, 'label'), ucfirst(str_replace('_', ' ', (string) $key)));

            return [
                $label => $this->display($value, (array) data_get($definition, 'options', [])),
            ];
        })->all();
    }

    /**
     * @param  array<array-key, mixed>  $options
     */
    private function display(mixed $value, array $options): string
    {
        return collect(is_array($value) ? $value : [$value])
            ->map(fn (mixed $item): string => Scalar::text(is_int($item) || is_string($item) ? ($options[$item] ?? $item) : $item))
            ->implode(', ');
    }
}
