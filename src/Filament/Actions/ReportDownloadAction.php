<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Filament\Actions;

use Atendwa\Reporting\Contracts\TenantAwareInterface;
use Atendwa\Reporting\Exceptions\GeneratorNotFoundException;
use Atendwa\Reporting\Filament\Support\ModifierField;
use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Services\GeneratorDiscovery;
use Atendwa\Reporting\Services\ReportExecutor;
use Atendwa\Reporting\Support\Access;
use Atendwa\Reporting\Support\Scalar;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ReflectionException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class ReportDownloadAction
{
    /**
     * @param  class-string  $generatorClass  The fully-qualified generator class name.
     * @param  array<string, mixed>  $presetModifiers  Modifier values to inject without showing form fields.
     */
    public static function for(string $generatorClass, array $presetModifiers = []): Action
    {
        return Action::make('download_' . Str::slug(class_basename($generatorClass)))
            ->label('Download')
            ->icon('heroicon-o-arrow-down-tray')
            ->modalHeading('Download Report')
            ->modalSubmitActionLabel('Download')
            ->schema(fn (): array => self::buildSchema($generatorClass, $presetModifiers))
            ->action(fn (array $data): mixed => self::handleDownload($generatorClass, Scalar::keyed($data), $presetModifiers));
    }

    /**
     * @param  class-string  $generatorClass
     * @param  array<string, mixed>  $presetModifiers
     *
     * @return array<int, DatePicker|Select|TextInput>
     *
     * @throws GeneratorNotFoundException
     * @throws ReflectionException
     */
    private static function buildSchema(string $generatorClass, array $presetModifiers = []): array
    {
        $report = Report::query()->where('generator_class', $generatorClass)->first();

        if (! $report) {
            return [];
        }

        $fields = self::buildModifierFields($report, $presetModifiers);

        if ($report->generate_pdf && $report->generate_csv) {
            $fields[] = Select::make('_format')
                ->label('Format')
                ->options(['pdf' => 'PDF', 'csv' => 'CSV / Excel'])
                ->required()
                ->default('pdf');
        }

        return $fields;
    }

    /**
     * @param  class-string  $generatorClass
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $presetModifiers
     */
    private static function handleDownload(string $generatorClass, array $data, array $presetModifiers = []): mixed
    {
        $report = Report::query()->where('generator_class', $generatorClass)->first();

        if (! $report) {
            return self::warn(
                'Report Not Found',
                sprintf('No report configured for generator "%s".', class_basename($generatorClass)),
                danger: true,
            );
        }

        if (is_a($generatorClass, TenantAwareInterface::class, allow_string: true)) {
            $data = Access::limitToTeams($report, $data);
        }

        $data = array_merge($data, $presetModifiers);
        $format = $data['_format'] ?? ($report->generate_pdf ? 'pdf' : 'csv');
        unset($data['_format']);

        try {
            $history = app(ReportExecutor::class)->execute($report, $data, Scalar::integerOrNull(auth()->id()));
        } catch (Throwable $throwable) {
            return self::warn(
                'Report Generation Failed',
                $throwable->getMessage(),
                danger: true,
            );
        }

        return match (true) {
            $format === 'pdf' && filled($history->pdf_file_path) => self::stream((string) $history->pdf_file_path, 'application/pdf'),
            filled($history->csv_file_path) => self::stream((string) $history->csv_file_path, 'text/csv'),
            default => self::warn('No File Available', 'The report completed but no downloadable file was produced.'),
        };
    }

    private static function stream(string $path, string $contentType): StreamedResponse
    {
        /** @var string $disk */
        $disk = config('reporting.disk', 'local');

        return response()->streamDownload(function () use ($disk, $path): void {
            echo Storage::disk($disk)->get($path);
        }, basename($path), ['Content-Type' => $contentType]);
    }

    private static function warn(string $title, string $body, bool $danger = false): null
    {
        $notification = Notification::make()->title($title)->body(e($body));
        ($danger ? $notification->danger() : $notification->warning())->send();

        return null;
    }

    /**
     * @param  array<string, mixed>  $presetModifiers
     *
     * @return array<int, DatePicker|Select|TextInput>
     *
     * @throws GeneratorNotFoundException
     * @throws ReflectionException
     */
    private static function buildModifierFields(Report $report, array $presetModifiers = []): array
    {
        $generatorDiscovery = new GeneratorDiscovery;

        if (! $generatorDiscovery->isValidGenerator($report->generator_class)) {
            return [];
        }

        $generator = $generatorDiscovery->resolve($report->generator_class);

        return collect($generator->getModifiers())
            ->reject(fn (array $modifier): bool => array_key_exists(Scalar::text($modifier['name']), $presetModifiers))
            ->map(fn (array $modifier): DatePicker|Select|TextInput => ModifierField::make($modifier))
            ->filter()
            ->values()
            ->all();
    }
}
