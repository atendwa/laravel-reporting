<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Jobs;

use Atendwa\Reporting\Consts\ReportSource;
use Atendwa\Reporting\Models\Report;
use Atendwa\Reporting\Services\ReportExecutor;
use Atendwa\Reporting\Support\Scalar;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Mail\Message;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Throwable;

final class GenerateReportJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    /**
     * @var array<int, int>
     */
    public array $backoff = [60, 120, 240];

    /**
     * @param  array<string, mixed>  $modifiers
     */
    public function __construct(
        public readonly Report $report,
        public readonly array $modifiers = [],
        public readonly ?int $userId = null,
        public readonly string $source = ReportSource::SOURCE_MANUAL,
    ) {
        $this->onQueue(Scalar::text(config('reporting.queue')) ?: null);
    }

    /**
     * @throws Throwable
     */
    public function handle(ReportExecutor $reportExecutor): void
    {
        $reportExecutor->execute(
            $this->report,
            $this->modifiers,
            $this->userId,
            $this->source,
        );
    }

    /**
     * Runs once, after the last try. A run somebody started tells that person in the panel; one nobody started is mailed.
     */
    public function failed(?Throwable $throwable): void
    {
        $addresses = array_values(array_filter(array_map(mb_trim(...), explode(',', Scalar::text(config('reporting.failure_email'))))));

        if ($this->userId !== null || $addresses === []) {
            return;
        }

        rescue(fn () => Mail::raw(
            sprintf("The report \"%s\" failed at %s and will not be tried again until its next run.\n\n%s", $this->report->name, now()->toDateTimeString(), $throwable?->getMessage()),
            fn (Message $message): Message => $message->to($addresses)->subject(Scalar::text(config('app.name')) . ': the report "' . $this->report->name . '" failed'),
        ));
    }
}
