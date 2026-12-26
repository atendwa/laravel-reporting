<?php

declare(strict_types=1);

use Atendwa\Reporting\Models\Report;
use Support\Generators\TenantAwareGenerator;

it('formats report dates, showing a dash for a missing one', function (): void {
    $generator = new TenantAwareGenerator;

    expect($generator->displayDate('2026-01-05'))->toBe('Jan 5, 2026')
        ->and($generator->displayDate(null))->toBe('—');
});

it('offers a team selector and scopes a query only when teams are picked', function (): void {
    $generator = new TenantAwareGenerator;
    $modifier = $generator->buildTenantModifier();

    expect($generator->isTenantAware())->toBeTrue()
        ->and($modifier['name'])->toBe('tenant_ids')
        ->and($modifier['options'])->toBe([])
        ->and($generator->applyTenantScope(Report::query(), ['tenant_ids' => null])->toSql())->not->toContain('team_id')
        ->and($generator->applyTenantScope(Report::query(), ['tenant_ids' => []])->toSql())->toContain('0 = 1')
        ->and($generator->applyTenantScope(Report::query(), ['tenant_ids' => [3]])->toSql())->toContain('"team_id" in');
});
