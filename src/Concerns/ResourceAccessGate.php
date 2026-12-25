<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Concerns;

use RuntimeException;

trait ResourceAccessGate
{
    /**
     * @throws RuntimeException
     */
    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }
}
