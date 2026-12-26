<?php

declare(strict_types=1);

use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Policies\ReportPolicy;
use Spatie\Permission\Models\Permission;
use Support\Models\User;

it('asks for the permission of the same name', function (string $method, string $permission, bool $needsReport): void {
    $user = User::query()->create(['name' => 'Ann', 'email' => 'ann@example.test', 'password' => 'secret']);
    $models = $needsReport ? [Report::factory()->createOne()] : [];

    expect((new ReportPolicy)->{$method}($user, ...$models))->toBeFalse();

    $user->givePermissionTo(Permission::findOrCreate("{$permission}:Report"));

    expect((new ReportPolicy)->{$method}($user->fresh(), ...$models))->toBeTrue();
})->with([
    ['viewAny', 'ViewAny', false],
    ['view', 'View', true],
    ['create', 'Create', false],
    ['update', 'Update', true],
    ['delete', 'Delete', true],
    ['deleteAny', 'DeleteAny', false],
    ['restore', 'Restore', true],
    ['restoreAny', 'RestoreAny', false],
    ['forceDelete', 'ForceDelete', true],
    ['forceDeleteAny', 'ForceDeleteAny', false],
    ['replicate', 'Replicate', true],
]);

it('asks for a permission of its own for any other ability', function (): void {
    $user = User::query()->create(['name' => 'Ann', 'email' => 'ann@example.test', 'password' => 'secret']);
    $user->givePermissionTo(Permission::findOrCreate('Publish:Report'));

    expect((new ReportPolicy)->custom($user, 'Publish'))->toBeTrue()
        ->and((new ReportPolicy)->custom($user, 'Archive'))->toBeFalse();
});
