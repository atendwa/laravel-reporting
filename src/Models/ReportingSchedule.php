<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Models;

use Atendwa\Reporting\Concerns\HasPluginPrefixedTableName;
use Atendwa\Reporting\Concerns\IsPrunable;
use Atendwa\Reporting\Concerns\ModelFactoryHelpers;
use Atendwa\Reporting\Database\Factories\ReportingScheduleFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property string $cron_expression
 * @property string $timezone
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[UseFactory(factoryClass: ReportingScheduleFactory::class)]
final class ReportingSchedule extends Model
{
    /** @use HasFactory<ReportingScheduleFactory> */
    use HasFactory;

    use HasPluginPrefixedTableName;
    use IsPrunable;
    use ModelFactoryHelpers;
    use SoftDeletes;

    protected $guarded = ['id'];

    /**
     * @return HasMany<ReportSchedule, $this>
     */
    public function reportSchedules(): HasMany
    {
        return $this->hasMany(ReportSchedule::class);
    }

    /**
     * @return BelongsToMany<Report, $this>
     */
    public function reports(): BelongsToMany
    {
        return $this
            ->belongsToMany(Report::class, (new ReportSchedule)->getTable())
            ->withPivot('is_active')
            ->withTimestamps();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
