<?php

declare(strict_types=1);

namespace Support\Generators;

use Atendwa\Reporting\Concerns\FormatsReportDates;
use Atendwa\Reporting\Contracts\TenantAwareInterface;
use Atendwa\Reporting\Generator\Concerns\IsTenantAware;

final class TenantAwareGenerator implements TenantAwareInterface
{
    use FormatsReportDates;
    use IsTenantAware;

    public function displayDate(mixed $value): string
    {
        return $this->formatDate($value);
    }
}
