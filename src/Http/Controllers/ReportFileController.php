<?php

declare(strict_types=1);

namespace Atendwa\Reporting\Http\Controllers;

use Atendwa\Reporting\Models\ReportHistory;
use Atendwa\Reporting\Support\Access;
use Atendwa\Reporting\Support\Scalar;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class ReportFileController
{
    /**
     * @throws HttpException
     * @throws RuntimeException
     */
    public function preview(ReportHistory $reportHistory): Response
    {
        return $this->respond($reportHistory, $reportHistory->pdf_file_path, 'application/pdf', 'inline');
    }

    /**
     * @throws HttpException
     * @throws RuntimeException
     */
    public function pdf(ReportHistory $reportHistory): Response
    {
        return $this->respond($reportHistory, $reportHistory->pdf_file_path, 'application/pdf', 'attachment');
    }

    /**
     * @throws HttpException
     * @throws RuntimeException
     */
    public function csv(ReportHistory $reportHistory): Response
    {
        return $this->respond($reportHistory, $reportHistory->csv_file_path, 'text/csv', 'attachment');
    }

    /**
     * @throws HttpException
     * @throws RuntimeException
     */
    private function respond(ReportHistory $reportHistory, ?string $path, string $type, string $disposition): Response
    {
        abort_unless(Access::allowsFiles($reportHistory), 403);

        $disk = Storage::disk(Scalar::text(config('reporting.disk'), 'local'));

        abort_if($path === null || $path === '' || ! $disk->exists($path), 404);

        return new Response($disk->get($path), 200, [
            'Content-Disposition' => $disposition . '; filename="' . basename($path) . '"',
            'Content-Type' => $type,
        ]);
    }
}
