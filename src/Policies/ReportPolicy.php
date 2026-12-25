<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Policies;

use Atendwa\Reporting\Concerns\UsesPolicySetup;
use Atendwa\Reporting\Filament\Resources\ReportResource;

class ReportPolicy
{
    use UsesPolicySetup;

    protected string $resource = ReportResource::class;
}
