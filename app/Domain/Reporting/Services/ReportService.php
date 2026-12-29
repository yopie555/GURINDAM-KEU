<?php

namespace App\Domain\Reporting\Services;

use App\Domain\Analytics\Services\AnalyticsService;
use App\Domain\Audit\Services\AuditLogger;
use App\Models\User;
use App\Support\Money;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportService
{
    public function __construct(private readonly AnalyticsService $analyticsService) {}

    public function buildReportData(string $reportType, int $year, User $actor, ?string $opdId = null): array
    {
        $allowedOpdIds = $actor->allowedOpdIds();
        $generatedAt = now('Asia/Jakarta')->toIso8601String();

        $payload = match ($reportType) {
            'apbd' => $this->buildApbdReport($year, $allowedOpdIds, $opdId),
            'realization' => $this->buildRealizationReport($year, $allowedOpdIds, $opdId),
            'opd' => $this->buildOpdReport($year, $allowedOpdIds, $opdId),
            'revenue' => $this->buildRevenueReport($year, $allowedOpdIds, $opdId),
            default => [
                'title' => "Laporan Keuangan Tahun {$year}",
                'columns' => [],
                'rows' => [],
                'totals' => null,
            ],
        };

        $payload['generated_at'] = $generatedAt;

        return $payload;
    }

    public function export(string $reportType, int $year, string $format, User $actor, ?string $opdId = null): BinaryFileResponse
    {
        $report = $this->buildReportData($reportType, $year, $actor, $opdId);
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'GURINDAM-KEU — Pemerintah Kota Tanjungpinang');
        $sheet->setCellValue('A2', $report['title']);
        $sheet->setCellValue('A3', 'Dibuat: '.now('Asia/Jakarta')->format('d M Y H:i').' WIB | '.((bool) env('APP_SIMULATION_MODE', true) ? 'STATUS: DATA SIMULASI' : 'STATUS: DATA RESMI'));
        $sheet->fromArray($report['columns'], null, 'A5');

        $rowNum = 6;
        foreach ($report['rows'] as $row) {
            $sheet->fromArray($row, null, "A{$rowNum}");
            $rowNum++;
        }

        if (! empty($report['totals'])) {
            $sheet->fromArray($report['totals'], null, "A{$rowNum}");
        }

        $ext = $format === 'csv' ? 'csv' : 'xlsx';
        $tmpPath = storage_path("app/private/report_{$reportType}_{$year}_".uniqid().".{$ext}");
        $writer = $ext === 'csv' ? new Csv($spreadsheet) : new Xlsx($spreadsheet);
        $writer->save($tmpPath);

        AuditLogger::log('REPORT_EXPORTED', 'Report', null, null, [
            'report_type' => $reportType,
            'fiscal_year' => $year,
            'format' => $ext,
            'opd_id' => $opdId,
        ], null, $actor);

        return response()->download($tmpPath, "gurindam-keu-{$reportType}-{$year}.{$ext}")->deleteFileAfterSend(true);
    }

    private function buildApbdReport(int $year, ?array $allowedOpdIds, ?string $opdId): array
    {
        $items = $this->analyticsService->getExpenditureBreakdown($year, $allowedOpdIds, $opdId);
        $sumBudget = '0.00';
        $sumReal = '0.00';

        $rows = [];
        foreach ($items as $r) {
            $sumBudget = Money::add($sumBudget, $r['budget_amount']);
            $sumReal = Money::add($sumReal, $r['realization_amount']);
            $rows[] = [
                $r['code'],
                $r['name'],
                Money::formatIdr($r['budget_amount']),
                Money::formatIdr($r['realization_amount']),
                Money::formatIdr($r['remaining_amount']),
                number_format((float) $r['percentage'], 2, ',', '.').'%',
            ];
        }

        return [
            'title' => "Laporan Ringkasan APBD Tahun Anggaran {$year}",
            'columns' => ['Kode Rekening', 'Nama Rekening', 'Anggaran', 'Realisasi', 'Sisa Anggaran', 'Serapan'],
            'rows' => $rows,
            'totals' => [
                'TOTAL',
                'Seluruh Rekening Belanja',
                Money::formatIdr($sumBudget),
                Money::formatIdr($sumReal),
                Money::formatIdr(Money::sub($sumBudget, $sumReal)),
                number_format(Money::percentage($sumReal, $sumBudget), 2, ',', '.').'%',
            ],
        ];
    }

    private function buildRealizationReport(int $year, ?array $allowedOpdIds, ?string $opdId): array
    {
        $items = $this->analyticsService->getMonthlyTrend($year, $allowedOpdIds, $opdId);
        $sumExp = '0.00';
        $sumRev = '0.00';

        $rows = [];
        foreach ($items as $r) {
            $sumExp = Money::add($sumExp, $r['expenditure']);
            $sumRev = Money::add($sumRev, $r['revenue']);
            $rows[] = [
                $r['label'],
                Money::formatIdr($r['expenditure']),
                Money::formatIdr($r['revenue']),
                Money::formatIdr($r['cumulative_expenditure']),
                Money::formatIdr($r['cumulative_revenue']),
            ];
        }

        return [
            'title' => "Laporan Tren Realisasi Bulanan Tahun Anggaran {$year}",
            'columns' => ['Bulan', 'Realisasi Belanja', 'Realisasi Pendapatan', 'Kumulatif Belanja', 'Kumulatif Pendapatan'],
            'rows' => $rows,
            'totals' => [
                'TOTAL',
                Money::formatIdr($sumExp),
                Money::formatIdr($sumRev),
                Money::formatIdr($sumExp),
                Money::formatIdr($sumRev),
            ],
        ];
    }

    private function buildOpdReport(int $year, ?array $allowedOpdIds, ?string $opdId): array
    {
        $items = $this->analyticsService->getOpdPerformance($year, $allowedOpdIds, $opdId);
        $sumBudget = '0.00';
        $sumReal = '0.00';

        $rows = [];
        foreach ($items as $r) {
            $sumBudget = Money::add($sumBudget, $r['budget_total']);
            $sumReal = Money::add($sumReal, $r['realization_total']);
            $rows[] = [
                $r['opd_code'],
                $r['opd_name'],
                Money::formatIdr($r['budget_total']),
                Money::formatIdr($r['realization_total']),
                Money::formatIdr($r['remaining_budget']),
                number_format((float) $r['realization_percentage'], 2, ',', '.').'%',
            ];
        }

        return [
            'title' => "Laporan Kinerja Penyerapan Anggaran per OPD Tahun {$year}",
            'columns' => ['Kode OPD', 'Nama OPD', 'Anggaran', 'Realisasi', 'Sisa Anggaran', 'Serapan'],
            'rows' => $rows,
            'totals' => [
                'TOTAL',
                count($rows).' OPD',
                Money::formatIdr($sumBudget),
                Money::formatIdr($sumReal),
                Money::formatIdr(Money::sub($sumBudget, $sumReal)),
                number_format(Money::percentage($sumReal, $sumBudget), 2, ',', '.').'%',
            ],
        ];
    }

    private function buildRevenueReport(int $year, ?array $allowedOpdIds, ?string $opdId): array
    {
        $items = $this->analyticsService->getRevenueBreakdown($year, $allowedOpdIds, $opdId);
        $sumTarget = '0.00';
        $sumReal = '0.00';

        $rows = [];
        foreach ($items as $r) {
            $sumTarget = Money::add($sumTarget, $r['target_amount']);
            $sumReal = Money::add($sumReal, $r['realization_amount']);
            $rows[] = [
                $r['code'],
                $r['name'],
                Money::formatIdr($r['target_amount']),
                Money::formatIdr($r['realization_amount']),
                number_format((float) $r['percentage'], 2, ',', '.').'%',
            ];
        }

        return [
            'title' => "Laporan Target dan Realisasi Pendapatan Daerah Tahun {$year}",
            'columns' => ['Kode Rekening', 'Uraian Pendapatan', 'Target', 'Realisasi', 'Capaian'],
            'rows' => $rows,
            'totals' => [
                'TOTAL',
                'Seluruh Rekening Pendapatan',
                Money::formatIdr($sumTarget),
                Money::formatIdr($sumReal),
                number_format(Money::percentage($sumReal, $sumTarget), 2, ',', '.').'%',
            ],
        ];
    }
}
