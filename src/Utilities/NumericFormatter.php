<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Utilities;

use Atendwa\Reporting\Support\Scalar;

final readonly class NumericFormatter
{
    /**
     * Format a value for PDF display.
     *
     * Integers get thousands separators, floats get 2 decimal places,
     * non-numeric values pass through unchanged.
     */
    public function format(mixed $value): string
    {
        if (! $this->isNumeric($value)) {
            return Scalar::text($value);
        }

        $numeric = Scalar::float($value);

        if ((float) (int) $numeric === $numeric && ! str_contains(Scalar::text($value), '.')) {
            return number_format((int) $numeric);
        }

        return number_format($numeric, 2);
    }

    public function isNumeric(mixed $value): bool
    {
        return is_int($value) || is_float($value) || (is_string($value) && is_numeric($value));
    }
}
