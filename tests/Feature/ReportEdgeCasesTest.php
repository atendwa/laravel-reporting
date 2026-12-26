<?php

declare(strict_types=1);

use Atendwa\Reporting\Exceptions\InvalidModifiersException;
use Atendwa\Reporting\Generator\TestGenerator;
use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Models\ReportHistory;
use Atendwa\Reporting\Models\ReportingSchedule;
use Atendwa\Reporting\Models\ReportSchedule;
use Atendwa\Reporting\Services\FileGenerator;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Support\Generators\TeamListGenerator;
use Support\Models\Team;
use Support\Models\User;

it('names the filters that were refused', function (): void {
    expect(InvalidModifiersException::forModifiers(['from' => 1, 'to' => 2])->getMessage())
        ->toBe('Invalid modifiers provided: [from, to].');
});

it('gives the first record, or makes one', function (): void {
    $made = Report::firstOrFactory();

    expect(Report::firstOrFactory()->getKey())->toBe($made->getKey())
        ->and(ReportHistory::firstOrFactory())->toBeInstanceOf(ReportHistory::class)
        ->and(ReportSchedule::firstOrFactory())->toBeInstanceOf(ReportSchedule::class)
        ->and(ReportingSchedule::firstOrFactory())->toBeInstanceOf(ReportingSchedule::class);
});

it('has a schedule for each interval in its factory', function (): void {
    expect(ReportingSchedule::factory()->monthly()->make()->cron_expression)->toBe('0 8 1 * *')
        ->and(ReportingSchedule::factory()->minutely()->make()->cron_expression)->toBe('* * * * *');
});

it('writes a grouped PDF in a font of its own', function (): void {
    Storage::fake('local');
    config([
        'reporting.disk' => 'local',
        'reporting.pdf_font' => ['name' => 'dejavu', 'path' => dirname(__DIR__, 2) . '/vendor/mpdf/mpdf/ttfonts/DejaVuSans.ttf'],
    ]);
    $generator = new TestGenerator;
    $report = Report::factory()->createOne([
        'generator_class' => TestGenerator::class,
        'group_rows_by' => 'category',
        'group_columns_by' => 'date',
        'group_value_column' => 'amount',
        'generate_pdf' => true,
        'generate_csv' => false,
        'is_heavy' => false,
    ]);

    $files = app(FileGenerator::class)->generate($generator, $generator->generate([]), [], $report);

    expect(Storage::disk('local')->get((string) $files['pdf_path']))->toStartWith('%PDF');
});

it('offers the teams someone may choose from', function (): void {
    Schema::create('teams', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->boolean('is_default')->default(false);
    });
    Schema::create('team_user', function (Blueprint $table): void {
        $table->foreignId('team_id');
        $table->foreignId('user_id');
    });
    config(['reporting.team_model' => Team::class]);
    $teams = collect(['South', 'North', 'West'])->map(fn (string $name): Team => Team::query()->create(['name' => $name]));
    $user = User::query()->create(['name' => 'Ann', 'email' => 'ann@example.test', 'password' => 'secret']);
    $user->teams()->attach($teams->take(2)->pluck('id'));
    $this->actingAs($user);

    $names = fn (): array => array_values((array) (new TeamListGenerator)->buildTenantModifier()['options']);

    expect($names())->toBe(['North', 'South']);

    $user->assignRole(Role::findOrCreate('super_admin'));

    expect($names())->toBe(['North', 'South', 'West']);

    config(['reporting.team_model' => null]);

    expect($names)->toThrow(RuntimeException::class, 'reporting.team_model');
});
