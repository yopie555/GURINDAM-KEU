<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Reporting\Services\ReportService;
use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reportService) {}

    public function show(Request $request, string $type): JsonResponse
    {
        $year = $request->integer('fiscal_year', 2026);
        $opdId = $request->filled('opd_id') ? $request->string('opd_id')->toString() : null;

        return ApiResponse::success(
            $this->reportService->buildReportData($type, $year, $request->user(), $opdId),
            'Data laporan berhasil diambil'
        );
    }

    public function export(Request $request, string $type): BinaryFileResponse
    {
        $year = $request->integer('fiscal_year', 2026);
        $format = $request->string('format', 'xlsx')->toString();
        $opdId = $request->filled('opd_id') ? $request->string('opd_id')->toString() : null;

        return $this->reportService->export($type, $year, $format, $request->user(), $opdId);
    }
}
