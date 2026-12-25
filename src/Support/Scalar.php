<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Support;

use Stringable;

final class Scalar
{
    public static function text(mixed $value, string $default = ''): string
    {
        return match (true) {
            $value === null => $default,
            is_scalar($value), $value instanceof Stringable => (string) $value,
            default => $default,
        };
    }

    public static function integer(mixed $value, int $default = 0): int
    {
        return is_numeric($value) ? (int) $value : $default;
    }

    public static function float(mixed $value, float $default = 0.0): float
    {
        return is_numeric($value) ? (float) $value : $default;
    }

    public static function integerOrNull(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }

    /**
     * @param  array<mixed>  $data
     *
     * @return array<string, mixed>
     */
    public static function keyed(array $data): array
    {
        return collect($data)->mapWithKeys(fn (mixed $value, int|string $key): array => [(string) $key => $value])->all();
    }
}
