<?php

declare(strict_types=1);

use Atendwa\Reporting\Providers\ReportingServiceProvider;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Schedule as ScheduleFacade;

it('keeps its scheduled commands when the routes are cached, as they are in production', function (): void {
    app()->instance('routes.cached', true);
    $schedule = new Schedule;
    ScheduleFacade::swap($schedule);
    app()->register(ReportingServiceProvider::class, force: true);

    expect(app()->routesAreCached())->toBeTrue()
        ->and(collect($schedule->events())->map(fn (Event $event): string => (string) $event->command)->implode(' '))->toContain('reporting:prune');
});
