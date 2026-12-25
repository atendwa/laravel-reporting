<?php

declare(strict_types=1);

use Atendwa\Reporting\Events\ReportFailed;
use Atendwa\Reporting\Events\ReportGenerated;
use Atendwa\Reporting\Filament\Actions\ReportDownloadAction;
use Atendwa\Reporting\Filament\Resources\ReportResource\Actions\GenerateReportAction;
use Atendwa\Reporting\Models\Report;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Support\Generators\TeamListGenerator;
use Support\Models\Team;
use Support\Models\User;
use Symfony\Component\HttpFoundation\StreamedResponse;

beforeEach(function (): void {
    Schema::create('teams', function (Blueprint $table): void {
        $table->id();
        $table->string('name');
        $table->boolean('is_default')->default(false);
    });
    Schema::create('team_user', function (Blueprint $table): void {
        $table->foreignId('team_id');
        $table->foreignId('user_id');
    });

    Event::fake([ReportGenerated::class, ReportFailed::class]);
    Storage::fake('local');
    config(['reporting.disk' => 'local', 'reporting.team_model' => Team::class, 'queue.default' => 'sync']);
    Report::query()->forceDelete();

    foreach (['Everyone' => true, 'North' => false, 'South' => false] as $name => $default) {
        Team::query()->create(['name' => $name, 'is_default' => $default]);
    }

    Report::factory()->createOne(['generator_class' => TeamListGenerator::class, 'is_heavy' => false, 'generate_pdf' => false, 'generate_csv' => true])
        ->roles()->attach([
            (int) Role::findOrCreate('clerk')->id => ['can_access_all_tenants' => false],
            (int) Role::findOrCreate('auditor')->id => ['can_access_all_tenants' => true],
        ]);
});

/**
 * Signs in someone with this role, in the default team and the teams named.
 *
 * @param  array<int, string>  $teams
 */
function signInAs(string $role, array $teams = []): void
{
    $user = User::query()->create(['name' => 'Someone', 'email' => 'someone@example.test', 'password' => 'secret']);
    $user->assignRole(Role::findOrCreate($role));
    $user->teams()->attach(Team::query()->whereIn('name', ['Everyone', ...$teams])->pluck('id'));
    test()->actingAs($user);
}

/**
 * @param  array<int, string>|null  $chosen
 * @param  array<string, mixed>  $presets
 *
 * @return array<int, string>
 */
function teamsSeen(string $way, ?array $chosen = [], array $presets = []): array
{
    $data = ['tenant_ids' => $chosen === null ? null : Team::query()->whereIn('name', $chosen)->pluck('id')->all()];

    if ($way === 'download') {
        $response = (new ReflectionMethod(ReportDownloadAction::class, 'handleDownload'))->invoke(null, TeamListGenerator::class, $data, $presets);
        throw_unless($response instanceof StreamedResponse, RuntimeException::class, 'Nothing was downloaded.');
    } else {
        (new ReflectionMethod(GenerateReportAction::class, 'handleGeneration'))->invoke(GenerateReportAction::make(), Report::query()->sole(), $data);
    }

    $csv = (string) Storage::disk('local')->get((string) Report::query()->sole()->histories()->sole()->csv_file_path);

    return array_values(array_filter(['Everyone', 'North', 'South'], fn (string $team): bool => str_contains($csv, $team)));
}

$ways = ['queued run' => 'generate', 'direct download' => 'download'];

it('gives someone without a team no rows', function (string $way): void {
    signInAs('clerk');

    expect(teamsSeen($way))->toBe([]);
})->with($ways);

it('gives someone who leaves the teams blank their own', function (string $way, bool $empty): void {
    signInAs('clerk', ['North']);

    expect(teamsSeen($way, $empty ? [] : null))->toBe(['North']);
})->with($ways)->with(['empty list' => true, 'nothing' => false]);

it('drops a team someone asks for but is not in', function (string $way): void {
    signInAs('clerk', ['North']);

    expect(teamsSeen($way, ['North', 'South']))->toBe(['North']);
})->with($ways);

it('gives no rows when none of the teams asked for is theirs', function (string $way): void {
    signInAs('clerk', ['North']);

    expect(teamsSeen($way, ['South']))->toBe([]);
})->with($ways);

it('lets a role with every team, and an administrator, see all or choose', function (string $way, string $role): void {
    signInAs($role);

    expect(teamsSeen($way))->toBe(['Everyone', 'North', 'South']);
})->with($ways)->with(['auditor', 'super_admin']);

it('gives a role with every team only the ones it chooses', function (string $way): void {
    signInAs('auditor');

    expect(teamsSeen($way, ['South']))->toBe(['South']);
})->with($ways);

it('keeps teams that the application itself fixed on a download', function (): void {
    signInAs('clerk', ['North']);

    expect(teamsSeen('download', [], ['tenant_ids' => Team::query()->where('name', 'South')->pluck('id')->all()]))->toBe(['South']);
});

it('offers someone without a team no choices in other filters', function (): void {
    signInAs('clerk');

    expect((new TeamListGenerator)->options()->count())->toBe(0);
});

it('offers every choice to a role with every team, and to a queue worker', function (): void {
    expect((new TeamListGenerator)->options()->count())->toBe(3);

    signInAs('auditor');

    expect((new TeamListGenerator)->options()->count())->toBe(3);
});
