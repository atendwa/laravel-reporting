<?php

declare(strict_types=1);

use Atendwa\Reporting\Providers\ReportingServiceProvider;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Support\Clusters\OfficeCluster;

beforeEach(function (): void {
    $this->folder = sys_get_temp_dir() . '/reporting-config-' . uniqid();
    File::ensureDirectoryExists($this->folder);
    app()->useConfigPath($this->folder);
    app()->register(ReportingServiceProvider::class, force: true);
});

afterEach(fn () => File::deleteDirectory($this->folder));

function install(?string $cluster, string $group): void
{
    $command = test()->artisan('reporting:install')
        ->expectsConfirmation('Nest Reporting resources under one of your own Filament clusters?', $cluster === null ? 'no' : 'yes');

    if ($cluster !== null) {
        $command->expectsQuestion('Cluster class (FQCN)', $cluster);
    }

    $command->expectsQuestion('Navigation group label for the Reporting resources (leave blank to skip)', $group)
        ->assertSuccessful()
        ->run();
}

function installed(string $key): mixed
{
    return Arr::get(Arr::wrap(require config_path('reporting.php')), $key);
}

it('publishes the config with the place that was chosen', function (): void {
    install(OfficeCluster::class, 'Finance');

    expect(installed('navigation'))->toMatchArray(['cluster' => OfficeCluster::class, 'group' => 'Finance', 'visible' => true]);
});

it('leaves a place empty that was not chosen', function (): void {
    install(null, '');

    expect(installed('navigation'))->toMatchArray(['cluster' => null, 'group' => null]);
});

it('keeps an older config valid', function (string $before): void {
    File::put(config_path('reporting.php'), "<?php\n\nreturn [\n    'disk' => 'private',\n{$before}];\n");

    install(OfficeCluster::class, 'Finance');

    expect(installed('navigation'))->toMatchArray(['cluster' => OfficeCluster::class, 'group' => 'Finance'])
        ->and(installed('disk'))->toBe('private');
})->with([
    'without navigation' => [''],
    'with a default in env()' => ["    'navigation' => [\n        'cluster' => env('X', stdClass::class),\n        'group' => env('Y', 'Old'),\n    ],\n"],
]);
