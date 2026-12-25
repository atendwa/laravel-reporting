<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Filament\Resources\ReportResource\Actions;

use Atendwa\Reporting\Contracts\TenantAwareInterface;
use Atendwa\Reporting\Exceptions\GeneratorNotFoundException;
use Atendwa\Reporting\Filament\Support\ModifierField;
use Atendwa\Reporting\Jobs\GenerateReportJob;
use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Services\GeneratorDiscovery;
use Atendwa\Reporting\Support\Access;
use Atendwa\Reporting\Support\Scalar;
use Atendwa\Reporting\Utilities\CooldownChecker;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Support\Exceptions\Cancel;
use Illuminate\Database\Eloquent\Relations\Relation;
use ReflectionException;

final class GenerateReportAction extends Action
{
    protected function setUp(): void
    {
        parent::setUp();

        $this
            ->action(fn (Report $report, array $data): mixed => $this->handleGeneration($report, Scalar::keyed($data)))
            ->schema(fn (Report $report): array => $this->buildModifierForm($report))
            ->before(fn (Report $report) => $this->checkCooldown($report))
            ->modalSubmitActionLabel('Generate')
            ->modalHeading('Generate Report')
            ->requiresConfirmation(condition: false)
            ->icon('heroicon-o-play')
            ->label('Generate')
            ->color('primary');
    }

    public static function getDefaultName(): string
    {
        return 'generate';
    }

    /**
     * Build form fields from generator modifiers.
     *
     * @return array<int, Component>
     *
     * @throws GeneratorNotFoundException
     * @throws ReflectionException
     */
    private function buildModifierForm(Report $report): array
    {
        $generatorDiscovery = new GeneratorDiscovery;

        if (! $generatorDiscovery->isValidGenerator($report->generator_class)) {
            return [];
        }

        $generator = $generatorDiscovery->resolve($report->generator_class);
        $modifiers = $generator->getModifiers();

        return collect($modifiers)
            ->map(fn (array $modifier): DatePicker|Select|TextInput => ModifierField::make($modifier))
            ->filter()
            ->all();
    }

    /**
     * @throws Cancel
     */
    private function checkCooldown(Report $report): void
    {
        if (! $report->is_heavy) {
            return;
        }

        $cooldownChecker = new CooldownChecker;

        if (! $cooldownChecker->isOnCooldown($report)) {
            return;
        }

        if (auth()->user()?->can('force_generate_report')) {
            return;
        }

        $recentHistory = $cooldownChecker->findRecentHistory($report);
        $completedAt = $recentHistory?->completed_at?->diffForHumans() ?? 'recently';

        Notification::make()
            ->title('Report On Cooldown')
            ->body(sprintf(
                'This report was last generated %s. Please use the cached result or try again later.',
                $completedAt
            ))
            ->warning()
            ->send();

        $this->cancel();
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws GeneratorNotFoundException
     * @throws ReflectionException
     */
    private function handleGeneration(Report $report, array $data): mixed
    {
        $generator = (new GeneratorDiscovery)->resolve($report->generator_class);

        if ($generator instanceof TenantAwareInterface) {
            $data = $this->normalizeTenantModifiers($report, $data);
        }

        GenerateReportJob::dispatch($report, $data, Scalar::integerOrNull(auth()->id()));

        Notification::make()
            ->title('Report Queued')
            ->body(sprintf('Report "%s" has been queued for generation.', $report->name))
            ->success()
            ->send();

        return null;
    }

    /**
     * Resolve empty tenant_ids before dispatch so the queued job always
     * receives an explicit list (or null for unrestricted access).
     *
     *  - User selected specific teams → keep as-is.
     *  - User left blank + has cross-tenant access → null (no whereIn applied).
     *  - User left blank + no cross-tenant access → user's own team IDs.
     *
     * @param  array<string, mixed>  $data
     *
     * @return array<string, mixed>
     */
    private function normalizeTenantModifiers(Report $report, array $data): array
    {
        $selectedTenantIds = $data['tenant_ids'] ?? null;

        if (! empty($selectedTenantIds)) {
            return $data;
        }

        if ($this->userCanAccessAllTenants($report)) {
            $data['tenant_ids'] = null;
        } else {
            $user = auth()->user();
            $teams = $user !== null && method_exists($user, 'teams') ? $user->teams() : null;

            $data['tenant_ids'] = $teams instanceof Relation
                ? $teams->where('is_default', false)->pluck($teams->getRelated()->getQualifiedKeyName())->toArray()
                : [];
        }

        return $data;
    }

    /**
     * Check whether the current user's role grants cross-tenant access
     * (`can_access_all_tenants = true`) for the given report.
     */
    private function userCanAccessAllTenants(Report $report): bool
    {
        if (auth()->user() === null) {
            return false;
        }

        if (Access::isAdministrator()) {
            return true;
        }

        $userRoleIds = Access::roleIds();

        return $report->roles()
            ->whereIn('roles.id', $userRoleIds)
            ->wherePivot('can_access_all_tenants', true)
            ->exists();
    }
}
