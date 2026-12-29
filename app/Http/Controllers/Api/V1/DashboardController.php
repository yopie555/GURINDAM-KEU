<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Analytics\Services\AnalyticsService;
use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly AnalyticsService $analyticsService) {}

    public function overview(Request $request): JsonResponse
    {
        $year = $request->integer('fiscal_year', 2026);
        $opdId = $request->filled('opd_id') ? $request->string('opd_id')->toString() : null;
        $month = $request->filled('period_month') ? $request->integer('period_month') : null;

        $data = $this->analyticsService->getOverview($year, $request->user()->allowedOpdIds(), $opdId, $month);

        return ApiResponse::success($data, 'Ringkasan dashboard berhasil diambil');
    }

    public function revenue(Request $request): JsonResponse
    {
        $year = $request->integer('fiscal_year', 2026);
        $opdId = $request->filled('opd_id') ? $request->string('opd_id')->toString() : null;

        return ApiResponse::success(
            $this->analyticsService->getRevenueBreakdown($year, $request->user()->allowedOpdIds(), $opdId),
            'Data grafik pendapatan berhasil diambil'
        );
    }

    public function expenditure(Request $request): JsonResponse
    {
        $year = $request->integer('fiscal_year', 2026);
        $opdId = $request->filled('opd_id') ? $request->string('opd_id')->toString() : null;

        return ApiResponse::success(
            $this->analyticsService->getExpenditureBreakdown($year, $request->user()->allowedOpdIds(), $opdId),
            'Data grafik belanja berhasil diambil'
        );
    }

    public function realizationTrend(Request $request): JsonResponse
    {
        $year = $request->integer('fiscal_year', 2026);
        $opdId = $request->filled('opd_id') ? $request->string('opd_id')->toString() : null;

        return ApiResponse::success(
            $this->analyticsService->getMonthlyTrend($year, $request->user()->allowedOpdIds(), $opdId),
            'Data tren realisasi berhasil diambil'
        );
    }

    public function opdPerformance(Request $request): JsonResponse
    {
        $year = $request->integer('fiscal_year', 2026);
        $opdId = $request->filled('opd_id') ? $request->string('opd_id')->toString() : null;

        return ApiResponse::success(
            $this->analyticsService->getOpdPerformance($year, $request->user()->allowedOpdIds(), $opdId),
            'Data kinerja OPD berhasil diambil'
        );
    }

    public function comparison(Request $request): JsonResponse
    {
        return ApiResponse::success(
            $this->analyticsService->getMultiYearComparison($request->user()->allowedOpdIds()),
            'Data perbandingan tahun anggaran berhasil diambil'
        );
    }

    public function refresh(): JsonResponse
    {
        $timestamp = $this->analyticsService->refreshMaterializedViews();

        return ApiResponse::success(['refreshed_at' => $timestamp], 'Materialized view dan cache analitik berhasil diperbarui');
    }
}
