<?php

namespace App\Domain\Import\Services;

use App\Domain\Analytics\Services\AnalyticsService;
use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Budget\Models\Budget;
use App\Domain\Budget\Models\BudgetDetail;
use App\Domain\Budget\Models\BudgetVersion;
use App\Domain\Budget\Services\BudgetService;
use App\Domain\Financing\Models\FinancingDetail;
use App\Domain\Import\Models\ImportApproval;
use App\Domain\Import\Models\ImportBatch;
use App\Domain\Import\Models\ImportRow;
use App\Domain\Master\Models\AccountCode;
use App\Domain\Organization\Models\Activity;
use App\Domain\Organization\Models\Opd;
use App\Domain\Organization\Models\Program;
use App\Domain\Organization\Models\SubActivity;
use App\Domain\Realization\Models\Realization;
use App\Domain\Realization\Models\RealizationDetail;
use App\Domain\Realization\Services\RealizationService;
use App\Domain\Revenue\Models\RevenueRealization;
use App\Models\User;
use App\Support\Money;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv;

class ImportService
{
    public function __construct(
        private readonly ImportTemplateService $templateService,
        private readonly BudgetService $budgetService,
        private readonly RealizationService $realizationService,
        private readonly AnalyticsService $analyticsService,
    ) {}

    public function upload(UploadedFile $file, array $meta, User $actor): ImportBatch
    {
        $path = $file->store('imports', 'local');
        $fullPath = Storage::disk('local')->path($path);
        $fileHash = hash_file('sha256', $fullPath);

        $existingPosted = ImportBatch::where('file_hash', $fileHash)
            ->where('fiscal_year_id', $meta['fiscal_year_id'])
            ->where('data_type', $meta['data_type'])
            ->where('source_id', $meta['source_id'])
            ->whereIn('status', [ImportBatch::STATUS_SUBMITTED, ImportBatch::STATUS_APPROVED, ImportBatch::STATUS_POSTED])
            ->exists();

        $batch = ImportBatch::create([
            'source_id' => $meta['source_id'],
            'fiscal_year_id' => $meta['fiscal_year_id'],
            'opd_id' => $meta['opd_id'] ?? null,
            'budget_version_id' => $meta['budget_version_id'] ?? null,
            'data_type' => $meta['data_type'],
            'original_filename' => $file->getClientOriginalName(),
            'file_path' => $path,
            'file_hash' => $fileHash,
            'file_size' => $file->getSize() ?: 0,
            'status' => ImportBatch::STATUS_UPLOADED,
            'uploaded_by' => $actor->id,
            'error_summary' => $existingPosted ? 'Peringatan: file dengan hash identik sudah pernah diajukan/diposting sebelumnya.' : null,
        ]);

        AuditLogger::log('IMPORT_UPLOADED', 'ImportBatch', $batch->id, null, [
            'filename' => $batch->original_filename,
            'data_type' => $batch->data_type,
            'file_hash' => $batch->file_hash,
        ], null, $actor);

        $this->parseToStaging($batch);

        return $batch->fresh();
    }

    public function parseToStaging(ImportBatch $batch): ImportBatch
    {
        $fullPath = Storage::disk('local')->path($batch->file_path);

        try {
            $spreadsheet = IOFactory::load($fullPath);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, false);
        } catch (\Throwable $e) {
            $batch->update([
                'status' => ImportBatch::STATUS_VALIDATION_FAILED,
                'error_summary' => 'File tidak dapat dibaca atau rusak: '.$e->getMessage(),
            ]);

            return $batch->fresh();
        }

        if (count($rows) < 2) {
            $batch->update([
                'status' => ImportBatch::STATUS_VALIDATION_FAILED,
                'total_rows' => 0,
                'error_summary' => 'File tidak memiliki baris data (minimal 1 baris header dan 1 baris data).',
            ]);

            return $batch->fresh();
        }

        $headers = array_map(fn ($h) => strtolower(trim((string) $h)), $rows[0]);
        $defaultMapping = $batch->column_mapping ?? $this->buildDefaultMapping($batch->data_type, $headers);

        DB::transaction(function () use ($batch, $rows, $headers, $defaultMapping) {
            ImportRow::where('import_batch_id', $batch->id)->delete();

            $insertRows = [];
            $now = now('Asia/Jakarta');

            for ($i = 1; $i < count($rows); $i++) {
                $rawRow = $rows[$i];
                // Skip completely empty lines
                if (count(array_filter($rawRow, fn ($v) => $v !== null && trim((string) $v) !== '')) === 0) {
                    continue;
                }

                $assoc = [];
                foreach ($headers as $colIdx => $headerName) {
                    if ($headerName !== '') {
                        $assoc[$headerName] = isset($rawRow[$colIdx]) ? trim((string) $rawRow[$colIdx]) : null;
                    }
                }

                $insertRows[] = [
                    'id' => (string) Str::uuid(),
                    'import_batch_id' => $batch->id,
                    'row_number' => $i + 1,
                    'row_hash' => hash('sha256', json_encode($assoc)),
                    'raw_data' => json_encode($assoc),
                    'validation_status' => ImportRow::STATUS_PENDING,
                    'is_duplicate' => false,
                    'created_at' => $now,
                ];
            }

            foreach (array_chunk($insertRows, 500) as $chunk) {
                DB::table('staging.import_rows')->insert($chunk);
            }

            $batch->update([
                'column_mapping' => $defaultMapping,
                'status' => ImportBatch::STATUS_PARSED,
                'total_rows' => count($insertRows),
                'valid_rows' => 0,
                'warning_rows' => 0,
                'error_rows' => 0,
            ]);
        });

        return $batch->fresh();
    }

    public function saveMapping(ImportBatch $batch, array $mapping, User $actor): ImportBatch
    {
        if (in_array($batch->status, [ImportBatch::STATUS_APPROVED, ImportBatch::STATUS_POSTED], true)) {
            throw ValidationException::withMessages([
                'status' => ['Mapping tidak dapat diubah setelah batch disetujui atau diposting.'],
            ]);
        }

        $batch->update(['column_mapping' => $mapping]);
        AuditLogger::log('IMPORT_MAPPING_UPDATED', 'ImportBatch', $batch->id, null, ['mapping' => $mapping], null, $actor);

        return $batch->fresh();
    }

    public function validateBatch(ImportBatch $batch, User $actor): ImportBatch
    {
        $batch->load('fiscalYear');
        $fiscalYear = $batch->fiscalYear;
        $mapping = $batch->column_mapping ?? [];
        $defs = $this->templateService->definitions();
        $requiredFields = $defs[$batch->data_type]['required'] ?? [];

        $opdsByCode = Opd::whereNull('deleted_at')->get()->keyBy('code');
        $accountsByCode = AccountCode::whereNull('deleted_at')->get()->groupBy('code');
        $programsByCode = Program::where('fiscal_year_id', $fiscalYear->id)->get()->keyBy('code');
        $allowedOpdIds = $actor->allowedOpdIds();

        // Preload existing transaction_refs to detect DB duplicates
        $existingRealRefs = [];
        if ($batch->data_type === ImportBatch::TYPE_REALIZATION) {
            $existingRealRefs = DB::table('realization_details as rd')
                ->join('realizations as r', 'r.id', '=', 'rd.realization_id')
                ->where('r.fiscal_year_id', $fiscalYear->id)
                ->pluck('rd.transaction_ref')
                ->flip()
                ->all();
        } elseif ($batch->data_type === ImportBatch::TYPE_REVENUE) {
            $existingRealRefs = RevenueRealization::where('fiscal_year_id', $fiscalYear->id)
                ->pluck('transaction_ref')
                ->flip()
                ->all();
        }

        $seenKeys = [];
        $validCount = 0;
        $warningCount = 0;
        $errorCount = 0;

        $rows = ImportRow::where('import_batch_id', $batch->id)->orderBy('row_number')->get();

        foreach ($rows as $row) {
            $raw = $row->raw_data ?? [];
            $normalized = [];
            foreach ($mapping as $targetField => $sourceColumn) {
                $normalized[$targetField] = ($sourceColumn !== null && $sourceColumn !== '') ? ($raw[$sourceColumn] ?? null) : null;
            }

            $errors = [];
            $warnings = [];
            $isDuplicate = false;

            foreach ($requiredFields as $req) {
                if (! isset($normalized[$req]) || trim((string) $normalized[$req]) === '') {
                    $errors[] = "Kolom wajib '{$req}' kosong.";
                }
            }

            // OPD validation
            if (! empty($normalized['opd_code'])) {
                $opd = $opdsByCode->get($normalized['opd_code']);
                if (! $opd) {
                    $errors[] = "Kode OPD '{$normalized['opd_code']}' tidak ditemukan.";
                } else {
                    $normalized['opd_id'] = $opd->id;
                    if ($allowedOpdIds !== null && ! in_array($opd->id, $allowedOpdIds, true)) {
                        $errors[] = "Anda tidak memiliki akses ke OPD '{$normalized['opd_code']}'.";
                    }
                    if ($batch->opd_id && $batch->opd_id !== $opd->id) {
                        $errors[] = "Kode OPD baris ({$normalized['opd_code']}) berbeda dengan OPD batch.";
                    }
                }
            } elseif ($batch->opd_id) {
                $normalized['opd_id'] = $batch->opd_id;
            }

            // Account code validation
            if (! empty($normalized['account_code'])) {
                $candidates = $accountsByCode->get($normalized['account_code']);
                $account = $candidates?->first(fn (AccountCode $ac) => $ac->isValidForYear($fiscalYear->year));
                if (! $account) {
                    $errors[] = "Kode rekening '{$normalized['account_code']}' tidak ditemukan atau tidak berlaku untuk tahun {$fiscalYear->year}.";
                } else {
                    $normalized['account_code_id'] = $account->id;
                }
            }

            // Program / Activity / SubActivity optional lookup
            if (! empty($normalized['program_code'])) {
                $prog = $programsByCode->get($normalized['program_code']);
                if ($prog) {
                    $normalized['program_id'] = $prog->id;
                    if (! empty($normalized['activity_code'])) {
                        $act = Activity::where('program_id', $prog->id)->where('code', $normalized['activity_code'])->first();
                        if ($act) {
                            $normalized['activity_id'] = $act->id;
                            if (! empty($normalized['sub_activity_code'])) {
                                $sub = SubActivity::where('activity_id', $act->id)->where('code', $normalized['sub_activity_code'])->first();
                                if ($sub) {
                                    $normalized['sub_activity_id'] = $sub->id;
                                }
                            }
                        }
                    }
                } else {
                    $warnings[] = "Kode program '{$normalized['program_code']}' tidak ditemukan di master; referensi program dikosongkan.";
                }
            }

            // Period month validation
            if (isset($normalized['period_month']) && $normalized['period_month'] !== '') {
                $month = (int) $normalized['period_month'];
                if ($month < 1 || $month > 12) {
                    $errors[] = "Bulan periode '{$normalized['period_month']}' harus antara 1 dan 12.";
                } else {
                    $normalized['period_month'] = $month;
                }
            }

            // Monetary amount validation
            foreach (['amount', 'budget_amount', 'realization_amount'] as $amtField) {
                if (array_key_exists($amtField, $normalized) && $normalized[$amtField] !== null && $normalized[$amtField] !== '') {
                    $parsedAmt = $this->parseDecimalString((string) $normalized[$amtField]);
                    if ($parsedAmt === null) {
                        $errors[] = "Format nilai angka '{$amtField}' tidak valid: {$normalized[$amtField]}.";
                    } elseif (bccomp($parsedAmt, '0', 2) < 0) {
                        $errors[] = "Nilai '{$amtField}' tidak boleh negatif ({$parsedAmt}).";
                    } else {
                        $normalized[$amtField] = $parsedAmt;
                    }
                }
            }

            // Duplicate check
            $bizKey = $this->buildBusinessKey($batch->data_type, $normalized);
            if ($bizKey !== null) {
                if (isset($seenKeys[$bizKey])) {
                    $isDuplicate = true;
                    $errors[] = "Duplikasi baris di dalam file untuk kunci '{$bizKey}'.";
                }
                $seenKeys[$bizKey] = true;

                if (! empty($normalized['transaction_ref']) && isset($existingRealRefs[$normalized['transaction_ref']])) {
                    $isDuplicate = true;
                    $errors[] = "Nomor referensi transaksi '{$normalized['transaction_ref']}' sudah terdaftar di database.";
                }
            }

            $status = ImportRow::STATUS_VALID;
            if ($errors !== []) {
                $status = ImportRow::STATUS_ERROR;
                $errorCount++;
            } elseif ($warnings !== []) {
                $status = ImportRow::STATUS_WARNING;
                $warningCount++;
            } else {
                $validCount++;
            }

            $row->update([
                'normalized_data' => $normalized,
                'validation_status' => $status,
                'errors' => $errors ?: null,
                'warnings' => $warnings ?: null,
                'is_duplicate' => $isDuplicate,
            ]);
        }

        $batchStatus = $errorCount > 0 ? ImportBatch::STATUS_VALIDATION_FAILED : ImportBatch::STATUS_VALIDATED;

        $batch->update([
            'status' => $batchStatus,
            'valid_rows' => $validCount,
            'warning_rows' => $warningCount,
            'error_rows' => $errorCount,
            'validated_at' => now('Asia/Jakarta'),
        ]);

        AuditLogger::log('IMPORT_VALIDATED', 'ImportBatch', $batch->id, null, [
            'status' => $batchStatus,
            'valid_rows' => $validCount,
            'warning_rows' => $warningCount,
            'error_rows' => $errorCount,
        ], null, $actor);

        return $batch->fresh();
    }

    public function submit(ImportBatch $batch, User $actor): ImportBatch
    {
        if ($batch->status !== ImportBatch::STATUS_VALIDATED || $batch->error_rows > 0 || $batch->total_rows === 0) {
            throw ValidationException::withMessages([
                'status' => ['Batch dengan error validasi atau kosong tidak dapat diajukan untuk persetujuan.'],
            ]);
        }

        $batch->update(['status' => ImportBatch::STATUS_SUBMITTED]);
        AuditLogger::log('IMPORT_SUBMITTED', 'ImportBatch', $batch->id, null, ['status' => ImportBatch::STATUS_SUBMITTED], null, $actor);

        return $batch->fresh();
    }

    public function approveAndPost(ImportBatch $batch, User $reviewer, ?string $notes = null): ImportBatch
    {
        // Idempotent guard & atomic DB transaction
        $result = DB::transaction(function () use ($batch, $reviewer, $notes) {
            $locked = ImportBatch::lockForUpdate()->with('fiscalYear')->findOrFail($batch->id);

            if ($locked->status === ImportBatch::STATUS_POSTED) {
                return $locked;
            }

            if ($locked->status !== ImportBatch::STATUS_SUBMITTED) {
                throw ValidationException::withMessages([
                    'status' => ['Hanya batch berstatus SUBMITTED yang dapat disetujui dan diposting.'],
                ]);
            }

            if ($locked->error_rows > 0) {
                throw ValidationException::withMessages([
                    'error_rows' => ['Batch yang memiliki baris error kritis tidak dapat diposting.'],
                ]);
            }

            ImportApproval::create([
                'import_batch_id' => $locked->id,
                'reviewer_id' => $reviewer->id,
                'decision' => 'APPROVED',
                'notes' => $notes,
                'decided_at' => now('Asia/Jakarta'),
            ]);

            $this->postRowsIntoOperationalTables($locked, $reviewer);

            $locked->update([
                'status' => ImportBatch::STATUS_POSTED,
                'posted_at' => now('Asia/Jakarta'),
            ]);

            AuditLogger::log('IMPORT_POSTED', 'ImportBatch', $locked->id, ['status' => ImportBatch::STATUS_SUBMITTED], [
                'status' => ImportBatch::STATUS_POSTED,
                'posted_rows' => $locked->valid_rows + $locked->warning_rows,
            ], $notes, $reviewer);

            return $locked->fresh();
        });

        $this->analyticsService->refreshMaterializedViews();

        return $result;
    }

    public function reject(ImportBatch $batch, User $reviewer, string $notes): ImportBatch
    {
        return DB::transaction(function () use ($batch, $reviewer, $notes) {
            $locked = ImportBatch::lockForUpdate()->findOrFail($batch->id);
            if ($locked->status !== ImportBatch::STATUS_SUBMITTED) {
                throw ValidationException::withMessages([
                    'status' => ['Hanya batch berstatus SUBMITTED yang dapat ditolak.'],
                ]);
            }

            ImportApproval::create([
                'import_batch_id' => $locked->id,
                'reviewer_id' => $reviewer->id,
                'decision' => 'REJECTED',
                'notes' => $notes,
                'decided_at' => now('Asia/Jakarta'),
            ]);

            $locked->update([
                'status' => ImportBatch::STATUS_REJECTED,
                'error_summary' => $notes,
            ]);

            AuditLogger::log('IMPORT_REJECTED', 'ImportBatch', $locked->id, ['status' => ImportBatch::STATUS_SUBMITTED], [
                'status' => ImportBatch::STATUS_REJECTED,
            ], $notes, $reviewer);

            return $locked->fresh();
        });
    }

    public function exportErrorsCsv(ImportBatch $batch): string
    {
        $rows = ImportRow::where('import_batch_id', $batch->id)
            ->whereIn('validation_status', [ImportRow::STATUS_ERROR, ImportRow::STATUS_WARNING])
            ->orderBy('row_number')
            ->get();

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['row_number', 'validation_status', 'is_duplicate', 'errors', 'warnings', 'raw_data'], null, 'A1');

        $r = 2;
        foreach ($rows as $row) {
            $sheet->setCellValue("A{$r}", $row->row_number);
            $sheet->setCellValue("B{$r}", $row->validation_status);
            $sheet->setCellValue("C{$r}", $row->is_duplicate ? 'YES' : 'NO');
            $sheet->setCellValue("D{$r}", implode('; ', $row->errors ?? []));
            $sheet->setCellValue("E{$r}", implode('; ', $row->warnings ?? []));
            $sheet->setCellValue("F{$r}", json_encode($row->raw_data));
            $r++;
        }

        $tmpPath = storage_path('app/private/import_errors_'.$batch->id.'.csv');
        (new Csv($spreadsheet))->save($tmpPath);

        return $tmpPath;
    }

    private function postRowsIntoOperationalTables(ImportBatch $batch, User $reviewer): void
    {
        $rows = ImportRow::where('import_batch_id', $batch->id)
            ->whereIn('validation_status', [ImportRow::STATUS_VALID, ImportRow::STATUS_WARNING])
            ->orderBy('row_number')
            ->get();

        if ($batch->data_type === ImportBatch::TYPE_BUDGET) {
            $versionId = $batch->budget_version_id
                ?? BudgetVersion::where('fiscal_year_id', $batch->fiscal_year_id)->where('is_current', true)->value('id');

            if (! $versionId) {
                throw new \RuntimeException('Versi anggaran aktif untuk tahun anggaran terkait tidak ditemukan.');
            }

            $groupedByOpd = $rows->groupBy(fn ($r) => $r->normalized_data['opd_id']);
            foreach ($groupedByOpd as $opdId => $opdRows) {
                $budget = Budget::firstOrCreate(
                    ['budget_version_id' => $versionId, 'opd_id' => $opdId],
                    [
                        'status' => Budget::STATUS_APPROVED,
                        'submitted_by' => $batch->uploaded_by,
                        'submitted_at' => now('Asia/Jakarta'),
                        'approved_by' => $reviewer->id,
                        'approved_at' => now('Asia/Jakarta'),
                        'total_amount' => '0.00',
                    ]
                );

                foreach ($opdRows as $row) {
                    $d = $row->normalized_data;
                    BudgetDetail::create([
                        'budget_id' => $budget->id,
                        'account_code_id' => $d['account_code_id'],
                        'program_id' => $d['program_id'] ?? null,
                        'activity_id' => $d['activity_id'] ?? null,
                        'sub_activity_id' => $d['sub_activity_id'] ?? null,
                        'description' => $d['description'] ?? null,
                        'amount' => Money::normalize($d['amount']),
                        'source_batch_id' => $batch->id,
                    ]);
                }

                $budget->update(['status' => Budget::STATUS_APPROVED, 'approved_by' => $reviewer->id, 'approved_at' => now('Asia/Jakarta')]);
                $this->budgetService->recalculateTotal($budget);
            }
        } elseif ($batch->data_type === ImportBatch::TYPE_REALIZATION) {
            $grouped = $rows->groupBy(fn ($r) => $r->normalized_data['opd_id'].'|'.$r->normalized_data['period_month']);
            foreach ($grouped as $key => $groupRows) {
                [$opdId, $month] = explode('|', $key);
                $realization = Realization::firstOrCreate(
                    [
                        'fiscal_year_id' => $batch->fiscal_year_id,
                        'opd_id' => $opdId,
                        'period_year' => $batch->fiscalYear->year,
                        'period_month' => (int) $month,
                        'source_id' => $batch->source_id,
                    ],
                    [
                        'source_batch_id' => $batch->id,
                        'status' => Realization::STATUS_VERIFIED,
                        'total_amount' => '0.00',
                        'created_by' => $batch->uploaded_by,
                    ]
                );

                foreach ($groupRows as $row) {
                    $d = $row->normalized_data;
                    RealizationDetail::create([
                        'realization_id' => $realization->id,
                        'account_code_id' => $d['account_code_id'],
                        'amount' => Money::normalize($d['amount']),
                        'transaction_ref' => $d['transaction_ref'],
                        'transaction_date' => ! empty($d['transaction_date']) ? $d['transaction_date'] : null,
                        'description' => $d['description'] ?? null,
                    ]);
                }

                $this->realizationService->recalculateTotal($realization);
            }
        } elseif ($batch->data_type === ImportBatch::TYPE_REVENUE) {
            foreach ($rows as $row) {
                $d = $row->normalized_data;
                RevenueRealization::create([
                    'fiscal_year_id' => $batch->fiscal_year_id,
                    'opd_id' => $d['opd_id'] ?? null,
                    'period_year' => $batch->fiscalYear->year,
                    'period_month' => (int) $d['period_month'],
                    'account_code_id' => $d['account_code_id'],
                    'amount' => Money::normalize($d['amount']),
                    'transaction_ref' => $d['transaction_ref'],
                    'source_id' => $batch->source_id,
                    'source_batch_id' => $batch->id,
                ]);
            }
        } elseif ($batch->data_type === ImportBatch::TYPE_FINANCING) {
            foreach ($rows as $row) {
                $d = $row->normalized_data;
                FinancingDetail::create([
                    'fiscal_year_id' => $batch->fiscal_year_id,
                    'budget_version_id' => $batch->budget_version_id,
                    'account_code_id' => $d['account_code_id'],
                    'direction' => strtoupper((string) $d['direction']),
                    'budget_amount' => Money::normalize($d['budget_amount']),
                    'realization_amount' => Money::normalize($d['realization_amount']),
                    'period_month' => isset($d['period_month']) ? (int) $d['period_month'] : null,
                    'source_id' => $batch->source_id,
                    'source_batch_id' => $batch->id,
                ]);
            }
        }
    }

    private function buildDefaultMapping(string $dataType, array $headers): array
    {
        $defs = $this->templateService->definitions();
        $columns = $defs[$dataType]['columns'] ?? [];
        $mapping = [];
        foreach ($columns as $col) {
            $mapping[$col] = in_array($col, $headers, true) ? $col : null;
        }

        return $mapping;
    }

    private function parseDecimalString(string $raw): ?string
    {
        $s = trim(str_replace(['Rp', 'IDR', ' '], '', $raw));
        if ($s === '') {
            return null;
        }

        // Handle Indonesian format 1.250.000,50 vs standard 1250000.50
        if (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d+)?$/', $s)) {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        } elseif (preg_match('/^-?\d+(,\d{1,2})$/', $s)) {
            $s = str_replace(',', '.', $s);
        } else {
            $s = str_replace(',', '', $s);
        }

        if (! preg_match('/^-?\d+(\.\d+)?$/', $s)) {
            return null;
        }

        return bcadd($s, '0', 2);
    }

    private function buildBusinessKey(string $dataType, array $normalized): ?string
    {
        return match ($dataType) {
            ImportBatch::TYPE_REALIZATION, ImportBatch::TYPE_REVENUE => ! empty($normalized['transaction_ref'])
                ? $dataType.'|'.$normalized['transaction_ref']
                : null,
            ImportBatch::TYPE_BUDGET => ! empty($normalized['opd_code']) && ! empty($normalized['account_code'])
                ? implode('|', [
                    $normalized['opd_code'],
                    $normalized['account_code'],
                    $normalized['program_code'] ?? '',
                    $normalized['activity_code'] ?? '',
                    $normalized['sub_activity_code'] ?? '',
                ])
                : null,
            default => null,
        };
    }
}
