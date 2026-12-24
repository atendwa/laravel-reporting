<?php

declare(strict_types=1);

use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Models\ReportHistory;
use Atendwa\Reporting\Models\ReportingSchedule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var array<class-string<Model>>
     */
    private array $models = [Report::class, ReportingSchedule::class, ReportHistory::class];

    /**
     * created_by/updated_by were originally created NOT NULL with no default, but nothing in the
     * package (commands, Filament create pages, seeders) ever populates them - every insert failed
     * under strict SQL mode. Drop and re-add as nullable rather than ->change() to avoid a
     * doctrine/dbal dependency; every existing row already failed to be created with these columns
     * set to anything meaningful, so there is nothing worth preserving.
     */
    public function up(): void
    {
        foreach ($this->models as $model) {
            $table = (new $model)->getTable();

            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach (['created_by', 'updated_by'] as $column) {
                if (! Schema::hasColumn($table, $column)) {
                    continue;
                }

                Schema::table($table, function (Blueprint $blueprint) use ($column): void {
                    $blueprint->dropIndex([$column]);
                    $blueprint->dropColumn($column);
                });
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->unsignedBigInteger($column)->nullable()->index());
            }
        }
    }
};
