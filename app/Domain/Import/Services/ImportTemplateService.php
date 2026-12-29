<?php

namespace App\Domain\Import\Services;

use App\Domain\Import\Models\ImportBatch;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ImportTemplateService
{
    public function definitions(): array
    {
        return [
            ImportBatch::TYPE_BUDGET => [
                'type' => ImportBatch::TYPE_BUDGET,
                'label' => 'Template Impor Anggaran (APBD / RKA / DPA)',
                'columns' => ['opd_code', 'account_code', 'program_code', 'activity_code', 'sub_activity_code', 'description', 'amount'],
                'required' => ['opd_code', 'account_code', 'amount'],
                'sample' => [
                    ['1.01.01', '5.1.01.01', '1.01.01', '1.01.01.2.01', '1.01.01.2.01.0001', 'Belanja Gaji dan Tunjangan ASN (SIMULASI)', '1250000000.00'],
                    ['1.01.01', '5.1.02.01', '1.01.02', '1.01.02.2.01', '1.01.02.2.01.0001', 'Belanja Barang Operasional Sekolah (SIMULASI)', '450000000.00'],
                ],
            ],
            ImportBatch::TYPE_REALIZATION => [
                'type' => ImportBatch::TYPE_REALIZATION,
                'label' => 'Template Impor Realisasi Belanja Bulanan',
                'columns' => ['opd_code', 'period_month', 'account_code', 'transaction_ref', 'transaction_date', 'description', 'amount'],
                'required' => ['opd_code', 'period_month', 'account_code', 'transaction_ref', 'amount'],
                'sample' => [
                    ['1.01.01', '3', '5.1.01.01', 'SP2D-2026-001', '2026-03-15', 'Realisasi Belanja Pegawai Maret (SIMULASI)', '320000000.00'],
                    ['1.01.01', '3', '5.1.02.01', 'SP2D-2026-002', '2026-03-20', 'Realisasi Belanja Barang Maret (SIMULASI)', '115000000.00'],
                ],
            ],
            ImportBatch::TYPE_REVENUE => [
                'type' => ImportBatch::TYPE_REVENUE,
                'label' => 'Template Impor Realisasi Pendapatan Daerah',
                'columns' => ['opd_code', 'period_month', 'account_code', 'transaction_ref', 'amount'],
                'required' => ['period_month', 'account_code', 'transaction_ref', 'amount'],
                'sample' => [
                    ['5.02.01', '3', '4.1.01.06', 'STS-2026-101', '850000000.00'],
                    ['5.02.01', '3', '4.2.01.01', 'STS-2026-102', '1250000000.00'],
                ],
            ],
            ImportBatch::TYPE_FINANCING => [
                'type' => ImportBatch::TYPE_FINANCING,
                'label' => 'Template Impor Pembiayaan Daerah',
                'columns' => ['account_code', 'direction', 'period_month', 'budget_amount', 'realization_amount'],
                'required' => ['account_code', 'direction', 'budget_amount', 'realization_amount'],
                'sample' => [
                    ['6.1.01.01', 'RECEIPT', '1', '50000000000.00', '50000000000.00'],
                    ['6.2.02.01', 'EXPENDITURE', '6', '15000000000.00', '10000000000.00'],
                ],
            ],
        ];
    }

    public function downloadTemplate(string $dataType, string $format = 'xlsx'): BinaryFileResponse
    {
        $defs = $this->definitions();
        abort_unless(isset($defs[$dataType]), 404, 'Template tidak ditemukan.');
        $def = $defs[$dataType];

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(substr($dataType, 0, 31));

        foreach ($def['columns'] as $colIdx => $colName) {
            $cell = Coordinate::stringFromColumnIndex($colIdx + 1).'1';
            $sheet->setCellValue($cell, $colName);
        }

        foreach ($def['sample'] as $rowIdx => $row) {
            foreach ($row as $colIdx => $val) {
                $cell = Coordinate::stringFromColumnIndex($colIdx + 1).($rowIdx + 2);
                $sheet->setCellValue($cell, $val);
            }
        }

        $ext = $format === 'csv' ? 'csv' : 'xlsx';
        $tmpPath = storage_path('app/private/tmp_template_'.strtolower($dataType).'_'.uniqid().'.'.$ext);
        @mkdir(dirname($tmpPath), 0775, true);

        $writer = $ext === 'csv' ? new Csv($spreadsheet) : new Xlsx($spreadsheet);
        $writer->save($tmpPath);

        return response()->download($tmpPath, 'template-'.strtolower($dataType).'.'.$ext)->deleteFileAfterSend(true);
    }
}
