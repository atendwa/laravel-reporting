<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Commands;

use Atendwa\Reporting\Consts\Reporting;
use Atendwa\Reporting\Contracts\TenantAwareInterface;
use Atendwa\Reporting\Exceptions\GeneratorNotFoundException;
use Atendwa\Reporting\Filament\Resources\ReportHistoryResource;
use Atendwa\Reporting\Filament\Resources\ReportingScheduleResource;
use Atendwa\Reporting\Filament\Resources\ReportResource;
use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Models\ReportingSchedule;
use Atendwa\Reporting\Services\GeneratorDiscovery;
use Filament\Facades\Filament;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use InvalidArgumentException;
use ReflectionException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\Console\Exception\CommandNotFoundException;

final class SetupCommand extends Command
{
    private const array ABILITIES = [
        'ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny', 'Restore', 'RestoreAny', 'ForceDelete', 'ForceDeleteAny',
        'Replicate',
    ];

    protected $signature = Reporting::NAME . ':setup
        {--panel= : The panel Shield generates the permissions for}';

    protected $description = 'Set up the Reporting plugin: create permissions, seed schedules, '
        . 'and register generators';

    /**
     * @throws GeneratorNotFoundException
     * @throws InvalidArgumentException
     * @throws ReflectionException
     */
    public function handle(GeneratorDiscovery $generatorDiscovery): int
    {
        $this->createPermissions();
        $this->seedSchedules();
        $this->registerGenerators($generatorDiscovery);

        $this->components->info('Reporting setup complete.');

        return self::SUCCESS;
    }

    /**
     * @throws InvalidArgumentException
     * @throws CommandNotFoundException
     */
    private function createPermissions(): void
    {
        $resources = [
            ReportResource::class,
            ReportHistoryResource::class,
            ReportingScheduleResource::class,
        ];

        if (! array_key_exists('shield:generate', Artisan::all())) {
            $this->createPermissionsDirectly($resources);

            return;
        }

        $this->components->info('Generating Shield permissions...');

        foreach ($resources as $resource) {
            $resourceName = class_basename($resource);

            Artisan::call('shield:generate', [
                '--ignore-existing-policies' => true,
                '--resource' => $resourceName,
                '--no-interaction' => true,
                '--panel' => $this->panel(),
            ]);

            $this->components->info(sprintf('  Permissions generated for %s.', $resourceName));
        }
    }

    /**
     * Without Filament Shield, the permissions the policies check are created through spatie/laravel-permission and given
     * to the super admin role.
     *
     * @param  list<class-string>  $resources
     */
    private function createPermissionsDirectly(array $resources): void
    {
        $this->components->info('Creating permissions...');

        $administrators = Role::findOrCreate(config()->string('reporting.super_admin_role', 'super_admin'));
        $separator = config()->string('filament-shield.permissions.separator', ':');

        foreach ($resources as $resource) {
            foreach (self::ABILITIES as $ability) {
                $administrators->givePermissionTo(
                    Permission::findOrCreate($ability . $separator . str_replace('Resource', '', class_basename($resource))),
                );
            }
        }
    }

    private function panel(): string
    {
        $panel = $this->option('panel');

        if (is_string($panel) && $panel !== '') {
            return $panel;
        }

        return array_key_exists('app', Filament::getPanels()) ? 'app' : Filament::getDefaultPanel()->getId();
    }

    /**
     * @throws InvalidArgumentException
     */
    private function seedSchedules(): void
    {
        $this->components->info('Seeding default schedules...');

        /** @var array<int, array{name: string, cron_expression: string, description: string}> $schedules */
        $schedules = [
            [
                'name' => 'Daily',
                'cron_expression' => '0 8 * * *',
                'description' => 'Runs daily at 8:00 AM',
            ],
            [
                'name' => 'Weekly',
                'cron_expression' => '0 8 * * 1',
                'description' => 'Runs every Monday at 8:00 AM',
            ],
            [
                'name' => 'Monthly',
                'cron_expression' => '0 8 1 * *',
                'description' => 'Runs on the 1st of every month at 8:00 AM',
            ],
            [
                'name' => 'Quarterly',
                'cron_expression' => '0 8 1 1,4,7,10 *',
                'description' => 'Runs on the 1st of Jan, Apr, Jul, Oct at 8:00 AM',
            ],
        ];

        foreach ($schedules as $schedule) {
            ReportingSchedule::query()->firstOrCreate(
                ['name' => $schedule['name']],
                [
                    'cron_expression' => $schedule['cron_expression'],
                    'description' => $schedule['description'],
                    'timezone' => config('app.timezone', 'UTC'),
                    'is_active' => true,
                    'created_by' => auth()->id(),
                    'updated_by' => auth()->id(),
                ],
            );
        }

        $this->components->info('  Default schedules seeded.');
    }

    /**
     * @throws GeneratorNotFoundException
     * @throws InvalidArgumentException
     * @throws ReflectionException
     */
    private function registerGenerators(GeneratorDiscovery $generatorDiscovery): void
    {
        $this->components->info('Auto-registering discovered generators...');

        $generatorDiscovery->clearCache();
        $options = $generatorDiscovery->generatorOptions();

        if (blank($options)) {
            $this->components->warn('  No generators found. Check your generator paths in config/reporting.php.');

            return;
        }

        $registered = 0;

        foreach ($options as $class => $name) {
            if (Report::query()->where('generator_class', $class)->exists()) {
                continue;
            }

            $generator = $generatorDiscovery->resolve($class);

            $groupingConfig = $generator->getGroupingConfig();

            Report::query()->create([
                'parameters' => $generator->getDefaultParameters(),
                'description' => $generator->getDescription(),
                'generator_class' => $class,
                'is_heavy' => $generator->isHeavy(),
                'name' => $generator->getName(),
                'is_active' => true,
                'group' => null,
                'group_rows_by' => $groupingConfig['group_rows_by'] ?? null,
                'group_columns_by' => $groupingConfig['group_columns_by'] ?? null,
                'group_value_column' => $groupingConfig['group_value_column'] ?? null,
            ]);

            ++$registered;

            $tenantLabel = $generator instanceof TenantAwareInterface ? ' [tenant-aware]' : '';
            $this->components->info(sprintf('  Registered: %s%s', $name, $tenantLabel));
        }

        if ($registered === 0) {
            $this->components->info('  All generators already registered.');
        } else {
            $this->components->info(sprintf('  %d generator(s) registered.', $registered));
        }
    }
}
