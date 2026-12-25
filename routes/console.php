<?php

declare(strict_types=1);

use Atendwa\Reporting\Commands\CleanupReportsCommand;
use Illuminate\Support\Facades\Schedule;

Schedule::command(CleanupReportsCommand::class)->daily();
