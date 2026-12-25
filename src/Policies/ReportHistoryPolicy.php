<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Policies;

use Atendwa\Reporting\Concerns\UsesPolicySetup;
use Atendwa\Reporting\Filament\Resources\ReportHistoryResource;

class ReportHistoryPolicy
{
    use UsesPolicySetup;

    protected string $resource = ReportHistoryResource::class;
}
