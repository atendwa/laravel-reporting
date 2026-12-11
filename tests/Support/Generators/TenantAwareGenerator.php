<?php

declare(strict_types=1);

namespace Support\Generators;

use Reporting\Concerns\FormatsReportDates;
use Reporting\Contracts\TenantAwareInterface;
use Reporting\Generator\Concerns\IsTenantAware;

final class TenantAwareGenerator implements TenantAwareInterface
{
    use FormatsReportDates;
    use IsTenantAware;

    public function displayDate(mixed $value): string
    {
        return $this->formatDate($value);
    }
}
