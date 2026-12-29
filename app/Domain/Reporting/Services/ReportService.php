<?php

namespace App\Domain\Reporting\Services;

use App\Domain\Analytics\Services\AnalyticsService;
use App\Domain\Audit\Services\AuditLogger;
use App\Models\User;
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

        return match ($reportType) {
            'apbd' => [
                'title' => "Laporan Ringkasan APBD Tahun Anggaran {$year}",
                'columns' => ['Kode Rekening', 'Nama Rekening', 'Anggaran (Rp)', 'Realisasi (Rp)', 'Sisa (Rp)', 'Serapan (%)'],
                'rows' => collect($this->analyticsService->getExpenditureBreakdown($year, $allowedOpdIds, $opdId))
                    ->map(fn ($r) => [$r['code'], $r['name'], $r['budget_amount'], $r['realization_amount'], $r['remaining_amount'], $r['percentage']])
                    ->values()->all(),
            ],
            'realization' => [
                'title' => "Laporan Tren Realisasi Bulanan Tahun Anggaran {$year}",
                'columns' => ['Bulan', 'Realisasi Belanja (Rp)', 'Realisasi Pendapatan (Rp)', 'Kumulatif Belanja (Rp)', 'Kumulatif Pendapatan (Rp)'],
                'rows' => collect($this->analyticsService->getMonthlyTrend($year, $allowedOpdIds, $opdId))
                    ->map(fn ($r) => [$r['label'], $r['expenditure'], $r['revenue'], $r['cumulative_expenditure'], $r['cumulative_revenue']])
                    ->values()->all(),
            ],
            'opd' => [
                'title' => "Laporan Kinerja Penyerapan Anggaran per OPD Tahun {$year}",
                'columns' => ['Kode OPD', 'Nama OPD', 'Anggaran (Rp)', 'Realisasi (Rp)', 'Sisa Anggaran (Rp)', 'Serapan (%)'],
                'rows' => collect($this->analyticsService->getOpdPerformance($year, $allowedOpdIds, $opdId))
                    ->map(fn ($r) => [$r['opd_code'], $r['opd_name'], $r['budget_total'], $r['realization_total'], $r['remaining_budget'], $r['realization_percentage']])
                    ->values()->all(),
            ],
            'revenue' => [
                'title' => "Laporan Target dan Realisasi Pendapatan Daerah Tahun {$year}",
                'columns' => ['Kode Rekening', 'Uraian Pendapatan', 'Target (Rp)', 'Realisasi (Rp)', 'Capaian (%)'],
                'rows' => collect($this->analyticsService->getRevenueBreakdown($year, $allowedOpdIds, $opdId))
                    ->map(fn ($r) => [$r['code'], $r['name'], $r['target_amount'], $r['realization_amount'], $r['percentage']])
                    ->values()->all(),
            ],
            default => [
                'title' => "Laporan Keuangan Tahun {$year}",
                'columns' => [],
                'rows' => [],
            ],
        };
    }

    public function export(string $reportType, int $year, string $format, User $actor, ?string $opdId = null): BinaryFileResponse
    {
        $report = $this->buildReportData($reportType, $year, $actor, $opdId);
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', $report['title']);
        $sheet->setCellValue('A2', (bool) env('APP_SIMULATION_MODE', true) ? 'STATUS: DATA SIMULASI' : 'STATUS: DATA RESMI');
        $sheet->fromArray($report['columns'], null, 'A4');

        $rowNum = 5;
        foreach ($report['rows'] as $row) {
            $sheet->fromArray($row, null, "A{$rowNum}");
            $rowNum++;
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
}
