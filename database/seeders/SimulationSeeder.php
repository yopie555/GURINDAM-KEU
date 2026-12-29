<?php

namespace Database\Seeders;

use App\Domain\Analytics\Services\AnalyticsService;
use App\Domain\Budget\Models\Budget;
use App\Domain\Budget\Models\BudgetVersion;
use App\Domain\Financing\Models\FinancingDetail;
use App\Domain\Identity\Models\Role;
use App\Domain\Import\Models\DataSource;
use App\Domain\Import\Models\ImportApproval;
use App\Domain\Import\Models\ImportBatch;
use App\Domain\Import\Models\ImportRow;
use App\Domain\Master\Models\AccountCode;
use App\Domain\Master\Models\FiscalYear;
use App\Domain\Master\Models\Region;
use App\Domain\Organization\Models\Activity;
use App\Domain\Organization\Models\Opd;
use App\Domain\Organization\Models\Program;
use App\Domain\Organization\Models\SubActivity;
use App\Domain\Publication\Models\Publication;
use App\Domain\Publication\Models\PublicDocument;
use App\Domain\Publication\Services\PublicationService;
use App\Domain\Realization\Models\Realization;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SimulationSeeder extends Seeder
{
    public function run(): void
    {
        $now = now('Asia/Jakarta');

        // 1. Region (1 Pemda — Kota Tanjungpinang)
        $oldRegion = Region::where('code', '21.00')->first();
        if ($oldRegion) {
            $oldRegion->update([
                'code' => '21.72',
                'name' => 'Pemerintah Kota Tanjungpinang (DATA SIMULASI)',
                'province_name' => 'Kepulauan Riau',
                'address' => 'Jl. Daeng Marewa, Senggarang, Kota Tanjungpinang, Kepulauan Riau',
                'website' => 'https://tanjungpinangkota.go.id',
            ]);
            $region = $oldRegion->fresh();
        } else {
            $region = Region::updateOrCreate(
                ['code' => '21.72'],
                [
                    'name' => 'Pemerintah Kota Tanjungpinang (DATA SIMULASI)',
                    'province_name' => 'Kepulauan Riau',
                    'address' => 'Jl. Daeng Marewa, Senggarang, Kota Tanjungpinang, Kepulauan Riau',
                    'website' => 'https://tanjungpinangkota.go.id',
                ]
            );
        }

        // 2. Fiscal Years (3 years)
        $yearsData = [
            ['year' => 2024, 'name' => 'Tahun Anggaran 2024 (Simulasi)', 'start_date' => '2024-01-01', 'end_date' => '2024-12-31', 'status' => 'CLOSED'],
            ['year' => 2025, 'name' => 'Tahun Anggaran 2025 (Simulasi)', 'start_date' => '2025-01-01', 'end_date' => '2025-12-31', 'status' => 'CLOSED'],
            ['year' => 2026, 'name' => 'Tahun Anggaran 2026 (Simulasi)', 'start_date' => '2026-01-01', 'end_date' => '2026-12-31', 'status' => 'ACTIVE'],
        ];
        $fiscalYears = [];
        foreach ($yearsData as $yd) {
            $fiscalYears[$yd['year']] = FiscalYear::updateOrCreate(['year' => $yd['year']], $yd);
        }

        // 3. Data Sources
        $sources = [];
        foreach ([
            ['name' => 'SIPD RI Ekspor Excel (Simulasi)', 'source_type' => 'EXCEL', 'description' => 'Impor lembar kerja Excel hasil unduhan SIPD RI'],
            ['name' => 'Rekonsiliasi Kasda CSV (Simulasi)', 'source_type' => 'CSV', 'description' => 'Impor CSV realisasi SP2D dan STS'],
            ['name' => 'Input Manual BPKAD (Simulasi)', 'source_type' => 'MANUAL', 'description' => 'Pencatatan langsung melalui aplikasi internal'],
        ] as $src) {
            $sources[] = DataSource::updateOrCreate(['name' => $src['name']], $src);
        }
        $primarySource = $sources[0];

        // 4. OPDs (30 OPDs Kota Tanjungpinang)
        $opdNames = [
            ['1.01.01', 'Dinas Pendidikan', 'Disdik'],
            ['1.02.01', 'Dinas Kesehatan, Pengendalian Penduduk dan KB', 'Dinkes P2KB'],
            ['1.03.01', 'Dinas Pekerjaan Umum dan Penataan Ruang', 'DPUPR'],
            ['1.04.01', 'Dinas Perumahan Rakyat, Kawasan Permukiman dan Pertamanan', 'Perkim'],
            ['1.05.01', 'Satuan Polisi Pamong Praja dan Penanggulangan Kebakaran', 'Satpol PP'],
            ['1.06.01', 'Dinas Sosial', 'Dinsos'],
            ['2.07.01', 'Dinas Tenaga Kerja, Koperasi dan Usaha Mikro', 'Disnakerkop'],
            ['2.08.01', 'Dinas Pemberdayaan Perempuan, Perlindungan Anak dan Pemberdayaan Masyarakat', 'DP3APM'],
            ['2.09.01', 'Dinas Pertanian, Pangan dan Perikanan', 'DPPP'],
            ['2.11.01', 'Dinas Lingkungan Hidup', 'DLH'],
            ['2.12.01', 'Dinas Kependudukan dan Pencatatan Sipil', 'Disdukcapil'],
            ['2.15.01', 'Dinas Perhubungan', 'Dishub'],
            ['2.16.01', 'Dinas Komunikasi dan Informatika', 'Diskominfo'],
            ['2.18.01', 'Dinas Penanaman Modal dan PTSP', 'DPMPTSP'],
            ['2.19.01', 'Dinas Kepemudaan dan Olahraga', 'Dispora'],
            ['2.22.01', 'Dinas Kebudayaan dan Pariwisata', 'Disbudpar'],
            ['2.23.01', 'Dinas Perpustakaan dan Kearsipan', 'Dispusip'],
            ['3.30.01', 'Dinas Perdagangan dan Perindustrian', 'Disperdagin'],
            ['4.01.01', 'Sekretariat Daerah', 'Setda'],
            ['4.02.01', 'Sekretariat DPRD', 'Setwan'],
            ['5.01.01', 'Badan Perencanaan Pembangunan, Riset dan Inovasi Daerah', 'Bapperida'],
            ['5.02.01', 'Badan Pengelola Keuangan dan Aset Daerah', 'BPKAD'],
            ['5.02.02', 'Badan Pengelolaan Pajak dan Retribusi Daerah', 'BPPRD'],
            ['5.03.01', 'Badan Kepegawaian dan Pengembangan SDM', 'BKPSDM'],
            ['6.01.01', 'Inspektorat Daerah', 'Inspektorat'],
            ['7.01.01', 'Badan Penanggulangan Bencana Daerah', 'BPBD'],
            ['8.01.01', 'Kecamatan Tanjungpinang Kota', 'Kec. Tpi Kota'],
            ['8.01.02', 'Kecamatan Tanjungpinang Barat', 'Kec. Tpi Barat'],
            ['8.01.03', 'Kecamatan Tanjungpinang Timur', 'Kec. Tpi Timur'],
            ['8.01.04', 'Kecamatan Bukit Bestari', 'Kec. Bukit Bestari'],
        ];

        $opds = [];
        foreach ($opdNames as [$code, $name, $short]) {
            $opds[] = Opd::updateOrCreate(
                ['code' => $code],
                [
                    'region_id' => $region->id,
                    'name' => $name.' (Simulasi)',
                    'short_name' => $short,
                    'is_active' => true,
                ]
            );
        }

        // 5. Account Codes (300 total)
        $revenueAccounts = [];
        $expenditureAccounts = [];
        $financingReceiptAccounts = [];
        $financingExpAccounts = [];

        $revPrefixes = ['4.1.01', '4.1.02', '4.1.03', '4.1.04', '4.2.01', '4.2.02', '4.3.01', '4.3.03'];
        $revLabels = ['Pajak Daerah', 'Retribusi Daerah', 'Hasil Pengelolaan Kekayaan Daerah', 'Lain-lain PAD Sah', 'Dana Perimbangan Pusat', 'Transfer Antar Daerah', 'Pendapatan Hibah', 'Lain-lain Pendapatan Daerah'];
        for ($i = 0; $i < 40; $i++) {
            $grp = $i % count($revPrefixes);
            $code = sprintf('%s.%02d.%03d', $revPrefixes[$grp], intdiv($i, 8) + 1, $i + 1);
            $revenueAccounts[] = AccountCode::updateOrCreate(
                ['code' => $code, 'valid_from' => '2024-01-01'],
                [
                    'name' => $revLabels[$grp].' — Sub '.($i + 1),
                    'level' => 5,
                    'category' => AccountCode::CATEGORY_REVENUE,
                    'is_active' => true,
                ]
            );
        }

        $expPrefixes = ['5.1.01', '5.1.02', '5.1.05', '5.1.06', '5.2.01', '5.2.02', '5.2.03', '5.2.04', '5.3.01', '5.4.01'];
        $expLabels = [
            'Belanja Pegawai', 'Belanja Barang dan Jasa', 'Belanja Hibah', 'Belanja Bantuan Sosial',
            'Belanja Modal Tanah', 'Belanja Modal Peralatan dan Mesin', 'Belanja Modal Gedung dan Bangunan',
            'Belanja Modal Jalan, Jaringan, dan Irigasi', 'Belanja Tidak Terduga', 'Belanja Bantuan Keuangan',
        ];
        for ($i = 0; $i < 240; $i++) {
            $grp = $i % count($expPrefixes);
            $code = sprintf('%s.%02d.%03d', $expPrefixes[$grp], intdiv($i, 10) + 1, $i + 1);
            $expenditureAccounts[] = AccountCode::updateOrCreate(
                ['code' => $code, 'valid_from' => '2024-01-01'],
                [
                    'name' => $expLabels[$grp].' — Rincian '.($i + 1),
                    'level' => 5,
                    'category' => AccountCode::CATEGORY_EXPENDITURE,
                    'is_active' => true,
                ]
            );
        }

        for ($i = 0; $i < 10; $i++) {
            $code = sprintf('6.1.01.%02d', $i + 1);
            $financingReceiptAccounts[] = AccountCode::updateOrCreate(
                ['code' => $code, 'valid_from' => '2024-01-01'],
                [
                    'name' => 'Penerimaan Pembiayaan SiLPA / Pencairan Dana — '.($i + 1),
                    'level' => 4,
                    'category' => AccountCode::CATEGORY_FINANCING_RECEIPT,
                    'is_active' => true,
                ]
            );
        }

        for ($i = 0; $i < 10; $i++) {
            $code = sprintf('6.2.01.%02d', $i + 1);
            $financingExpAccounts[] = AccountCode::updateOrCreate(
                ['code' => $code, 'valid_from' => '2024-01-01'],
                [
                    'name' => 'Pengeluaran Pembiayaan Penyertaan Modal / Pokok Utang — '.($i + 1),
                    'level' => 4,
                    'category' => AccountCode::CATEGORY_FINANCING_EXPENDITURE,
                    'is_active' => true,
                ]
            );
        }

        // 6. Programs (60), Activities (120), Sub-Activities (240)
        $fy2026 = $fiscalYears[2026];
        $subActivitiesByOpd = [];
        for ($p = 0; $p < 60; $p++) {
            $opd = $opds[$p % 30];
            $progCode = sprintf('PROG-%03d', $p + 1);
            $program = Program::updateOrCreate(
                ['fiscal_year_id' => $fy2026->id, 'code' => $progCode],
                [
                    'opd_id' => $opd->id,
                    'name' => "Program Peningkatan Layanan {$opd->short_name} #".($p + 1),
                    'is_active' => true,
                ]
            );

            for ($a = 0; $a < 2; $a++) {
                $actIdx = ($p * 2) + $a + 1;
                $actCode = sprintf('ACT-%03d', $actIdx);
                $activity = Activity::updateOrCreate(
                    ['program_id' => $program->id, 'code' => $actCode],
                    [
                        'name' => "Kegiatan Pelaksanaan Operasional #{$actIdx}",
                        'is_active' => true,
                    ]
                );

                for ($s = 0; $s < 2; $s++) {
                    $subIdx = (($actIdx - 1) * 2) + $s + 1;
                    $subCode = sprintf('SUB-%03d', $subIdx);
                    $sub = SubActivity::updateOrCreate(
                        ['activity_id' => $activity->id, 'code' => $subCode],
                        [
                            'name' => "Subkegiatan Penyediaan Layanan #{$subIdx}",
                            'is_active' => true,
                        ]
                    );

                    $subActivitiesByOpd[$opd->id][] = [
                        'program_id' => $program->id,
                        'activity_id' => $activity->id,
                        'sub_activity_id' => $sub->id,
                    ];
                }
            }
        }

        // 7. Budget Versions (6 versions: 2 per year)
        $budgetVersions = [];
        foreach ($fiscalYears as $yr => $fy) {
            $v1 = BudgetVersion::updateOrCreate(
                ['fiscal_year_id' => $fy->id, 'version_code' => "APBD-{$yr}-MURNI"],
                [
                    'name' => "APBD Murni TA {$yr} (Simulasi)",
                    'status' => 'ARCHIVED',
                    'effective_date' => "{$yr}-01-01",
                    'is_current' => false,
                ]
            );
            $v2 = BudgetVersion::updateOrCreate(
                ['fiscal_year_id' => $fy->id, 'version_code' => "APBD-{$yr}-PERUBAHAN"],
                [
                    'name' => "APBD Perubahan TA {$yr} (Simulasi)",
                    'status' => 'ACTIVE',
                    'effective_date' => "{$yr}-08-15",
                    'is_current' => true,
                ]
            );
            $budgetVersions[$yr] = ['murni' => $v1, 'perubahan' => $v2];
        }

        // 8. Users (20 users across all 8 roles)
        $roles = Role::all()->keyBy('name');
        $demoUsers = [
            ['Super Admin Gurindam', 'superadmin@gurindam.go.id', Role::SUPER_ADMIN, []],
            ['Admin BPKAD Tanjungpinang', 'admin.bpkad@gurindam.go.id', Role::ADMIN_BPKAD, []],
            ['Operator BPKAD 1', 'operator.bpkad1@gurindam.go.id', Role::OPERATOR_BPKAD, []],
            ['Operator BPKAD 2', 'operator.bpkad2@gurindam.go.id', Role::OPERATOR_BPKAD, []],
            ['Verifikator Anggaran 1', 'verifikator1@gurindam.go.id', Role::VERIFIKATOR, []],
            ['Verifikator Realisasi 2', 'verifikator2@gurindam.go.id', Role::VERIFIKATOR, []],
            ['Pimpinan Kepala Daerah', 'pimpinan1@gurindam.go.id', Role::PIMPINAN, []],
            ['Pimpinan Kepala BPKAD', 'pimpinan2@gurindam.go.id', Role::PIMPINAN, []],
            ['Auditor Inspektorat 1', 'auditor1@gurindam.go.id', Role::AUDITOR, []],
            ['Auditor Inspektorat 2', 'auditor2@gurindam.go.id', Role::AUDITOR, []],
        ];
        for ($i = 0; $i < 9; $i++) {
            $opd = $opds[$i];
            $demoUsers[] = [
                "Operator {$opd->short_name}",
                'operator.opd'.($i + 1).'@gurindam.go.id',
                Role::OPERATOR_OPD,
                [$opd->id],
            ];
        }
        $demoUsers[] = ['Akun Tamu Publik', 'publik@gurindam.go.id', Role::PUBLIK, []];

        $seededUsers = [];
        $passwordHash = Hash::make('Password123!');
        foreach ($demoUsers as [$name, $email, $roleName, $opdIds]) {
            $u = User::updateOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => $passwordHash,
                    'is_active' => true,
                    'email_verified_at' => $now,
                ]
            );
            $u->roles()->sync([$roles[$roleName]->id]);
            $u->opds()->sync($opdIds);
            $seededUsers[$email] = $u;
        }

        $verifikator = $seededUsers['verifikator1@gurindam.go.id'];
        $opBpkad = $seededUsers['operator.bpkad1@gurindam.go.id'];

        // Detect if we already seeded balanced v2 scale (Rp 1.2T+ expenditure & ~Rp 1.2T revenue)
        $alreadyBalanced = DB::table('budget_details')->count() >= 3000
            && DB::table('realization_details')->count() >= 10000
            && SystemSetting::getValue('simulation_seed_version') === ['version' => 2];

        if ($alreadyBalanced) {
            return;
        }

        // Clean existing simulation finance & publication rows before inserting balanced Kota APBD scale
        DB::table('public_documents')->delete();
        DB::table('publication_items')->delete();
        DB::table('publications')->delete();
        DB::table('realization_corrections')->delete();
        DB::table('realization_details')->delete();
        DB::table('realizations')->delete();
        DB::table('budget_revisions')->delete();
        DB::table('budget_details')->delete();
        DB::table('budgets')->delete();
        DB::table('revenue_realizations')->delete();
        DB::table('revenue_targets')->delete();
        DB::table('financing_details')->delete();

        // 9. Budgets & 3,000 Budget Details across 6 versions x 30 OPDs = 180 headers
        // Balanced Kota Tanjungpinang APBD scale: ~Rp 1,18 T (2024), ~Rp 1,26 T (2025), ~Rp 1,35 T (2026)
        $versionDetailCounts = [
            2026 => ['perubahan' => 18, 'murni' => 16],
            2025 => ['perubahan' => 17, 'murni' => 16],
            2024 => ['perubahan' => 17, 'murni' => 16],
        ];

        $budgetDetailChunks = [];
        $budgetDetailsIndexByFyOpd = [];
        $expCount = count($expenditureAccounts);

        foreach ($fiscalYears as $yr => $fy) {
            $yearScale = match ($yr) {
                2024 => 0.88,
                2025 => 0.94,
                default => 1.00,
            };

            foreach (['murni', 'perubahan'] as $vKey) {
                $bv = $budgetVersions[$yr][$vKey];
                $detailPerOpd = $versionDetailCounts[$yr][$vKey];

                foreach ($opds as $opdIdx => $opd) {
                    $budgetId = (string) Str::uuid();
                    $totalOpdBudget = '0.00';
                    $subs = $subActivitiesByOpd[$opd->id] ?? [];
                    // Realistic OPD size weight: Disdik/Dinkes/DPUPR larger than Kecamatan
                    $opdWeight = $opdIdx < 4 ? 1.55 : ($opdIdx < 18 ? 1.05 : 0.72);

                    for ($d = 0; $d < $detailPerOpd; $d++) {
                        $ac = $expenditureAccounts[($opdIdx * 7 + $d * 3) % $expCount];
                        // ~2.35B average per detail -> ~1.27T total for 540 details in 2026
                        $baseMillions = (1200 + (($opdIdx * 210 + $d * 175 + ($yr - 2023) * 80) % 2400)) * $opdWeight * $yearScale;
                        if ($vKey === 'perubahan') {
                            $baseMillions *= 1.07;
                        }
                        $amount = number_format(round($baseMillions) * 1000000, 2, '.', '');
                        $totalOpdBudget = bcadd($totalOpdBudget, $amount, 2);

                        $subMap = $subs ? $subs[$d % count($subs)] : null;
                        $bdId = (string) Str::uuid();

                        $budgetDetailChunks[] = [
                            'id' => $bdId,
                            'budget_id' => $budgetId,
                            'account_code_id' => $ac->id,
                            'program_id' => $subMap['program_id'] ?? null,
                            'activity_id' => $subMap['activity_id'] ?? null,
                            'sub_activity_id' => $subMap['sub_activity_id'] ?? null,
                            'description' => "{$ac->name} (Simulasi {$yr})",
                            'amount' => $amount,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];

                        if ($vKey === 'perubahan') {
                            $budgetDetailsIndexByFyOpd[$yr][$opd->id][] = [
                                'id' => $bdId,
                                'account_code_id' => $ac->id,
                                'amount' => $amount,
                            ];
                        }
                    }

                    DB::table('budgets')->insert([
                        'id' => $budgetId,
                        'budget_version_id' => $bv->id,
                        'opd_id' => $opd->id,
                        'status' => Budget::STATUS_APPROVED,
                        'total_amount' => $totalOpdBudget,
                        'submitted_by' => $opBpkad->id,
                        'submitted_at' => $now,
                        'approved_by' => $verifikator->id,
                        'approved_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }

        foreach (array_chunk($budgetDetailChunks, 500) as $chunk) {
            DB::table('budget_details')->insert($chunk);
        }

        // 10. Realizations & 10,000 Realization Details across 2024, 2025, 2026
        // Realistic seasonal absorption curve summing to ~74% (2026), ~86% (2025), ~91% (2024)
        $monthlyWeights = [
            1 => 0.032, 2 => 0.041, 3 => 0.055,
            4 => 0.064, 5 => 0.072, 6 => 0.088,
            7 => 0.081, 8 => 0.094, 9 => 0.105,
            10 => 0.112, 11 => 0.124, 12 => 0.132,
        ]; // sum = 1.000
        $annualAbsorption = [2024 => 0.91, 2025 => 0.86, 2026 => 0.74];

        $realHeaders = [];
        $realDetailChunks = [];
        $rowsPerHeader = [2026 => 12, 2025 => 9, 2024 => 6];

        foreach ($fiscalYears as $yr => $fy) {
            for ($m = 1; $m <= 12; $m++) {
                foreach ($opds as $opdIdx => $opd) {
                    $rId = (string) Str::uuid();
                    $bdList = $budgetDetailsIndexByFyOpd[$yr][$opd->id] ?? [];
                    $countForHeader = $rowsPerHeader[$yr];
                    if ($yr === 2026 && $m === 12 && $opdIdx < 28) {
                        $countForHeader += 10;
                    }

                    // Vary OPD performance between ~55% and ~92% so Top-10 & ranking are realistic
                    $opdEfficiency = 0.78 + (($opdIdx * 7) % 35) / 100 - 0.15; // ~0.63 .. ~0.97
                    $opdAnnualBudget = array_reduce($bdList, fn ($c, $item) => bcadd($c, $item['amount'], 2), '0.00');
                    $targetMonthTotal = (float) $opdAnnualBudget * $annualAbsorption[$yr] * $monthlyWeights[$m] * $opdEfficiency;

                    $headerTotal = '0.00';
                    $perRowBase = $targetMonthTotal / $countForHeader;

                    for ($k = 0; $k < $countForHeader; $k++) {
                        $bdItem = $bdList[$k % count($bdList)];
                        $jitter = 0.85 + (($k * 13 + $opdIdx) % 30) / 100;
                        $amtNum = max(2500000, round(($perRowBase * $jitter) / 1000) * 1000);
                        $amtStr = number_format($amtNum, 2, '.', '');
                        $headerTotal = bcadd($headerTotal, $amtStr, 2);

                        $realDetailChunks[] = [
                            'id' => (string) Str::uuid(),
                            'realization_id' => $rId,
                            'account_code_id' => $bdItem['account_code_id'],
                            'budget_detail_id' => $bdItem['id'],
                            'amount' => $amtStr,
                            'transaction_ref' => sprintf('SP2D-%d-%02d-%02d-%03d', $yr, $m, $opdIdx + 1, $k + 1),
                            'transaction_date' => sprintf('%d-%02d-%02d', $yr, $m, min(28, ($k % 25) + 1)),
                            'description' => "Realisasi Belanja {$opd->short_name} Bulan {$m}/{$yr} (Simulasi)",
                            'is_reversal' => false,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    $realHeaders[] = [
                        'id' => $rId,
                        'fiscal_year_id' => $fy->id,
                        'opd_id' => $opd->id,
                        'period_year' => $yr,
                        'period_month' => $m,
                        'source_id' => $primarySource->id,
                        'status' => Realization::STATUS_VERIFIED,
                        'total_amount' => $headerTotal,
                        'created_by' => $opBpkad->id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        foreach (array_chunk($realHeaders, 300) as $chunk) {
            DB::table('realizations')->insert($chunk);
        }
        foreach (array_chunk($realDetailChunks, 500) as $chunk) {
            DB::table('realization_details')->insert($chunk);
        }

        // 11. Revenue Targets & Revenue Realizations (~Rp 1.15T–1.30T matching APBD expenditure scale!)
        $bpprd = collect($opds)->firstWhere('code', '5.02.02') ?? $opds[0];
        $revTargets = [];
        $revReals = [];
        // Seasonal revenue curve (not flat!)
        $revMonthlyWeights = [
            1 => 0.048, 2 => 0.056, 3 => 0.074,
            4 => 0.082, 5 => 0.079, 6 => 0.095,
            7 => 0.086, 8 => 0.098, 9 => 0.092,
            10 => 0.096, 11 => 0.099, 12 => 0.095,
        ];

        foreach ($fiscalYears as $yr => $fy) {
            $bv = $budgetVersions[$yr]['perubahan'];
            $yrRevScale = match ($yr) {
                2024 => 0.87,
                2025 => 0.93,
                default => 1.00,
            };
            $yrRevAchievement = match ($yr) {
                2024 => 0.96,
                2025 => 0.91,
                default => 0.82,
            };

            foreach ($revenueAccounts as $idx => $ac) {
                // ~31B avg * 40 accounts = ~1.24T total revenue target in 2026
                $targetMillions = round((18000 + (($idx * 2350) % 27000)) * $yrRevScale);
                $targetAmt = number_format($targetMillions * 1000000, 2, '.', '');
                $revTargets[] = [
                    'id' => (string) Str::uuid(),
                    'fiscal_year_id' => $fy->id,
                    'budget_version_id' => $bv->id,
                    'account_code_id' => $ac->id,
                    'opd_id' => $bpprd->id,
                    'amount' => $targetAmt,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                for ($m = 1; $m <= 12; $m++) {
                    $accJitter = 0.90 + (($idx + $m) % 20) / 100;
                    $realAmtNum = round(((float) $targetAmt * $yrRevAchievement * $revMonthlyWeights[$m] * $accJitter) / 1000) * 1000;
                    $realAmt = number_format($realAmtNum, 2, '.', '');
                    $revReals[] = [
                        'id' => (string) Str::uuid(),
                        'fiscal_year_id' => $fy->id,
                        'opd_id' => $bpprd->id,
                        'period_year' => $yr,
                        'period_month' => $m,
                        'account_code_id' => $ac->id,
                        'amount' => $realAmt,
                        'transaction_ref' => sprintf('STS-%d-%02d-%02d', $yr, $m, $idx + 1),
                        'source_id' => $primarySource->id,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }
        foreach (array_chunk($revTargets, 200) as $chunk) {
            DB::table('revenue_targets')->insert($chunk);
        }
        foreach (array_chunk($revReals, 500) as $chunk) {
            DB::table('revenue_realizations')->insert($chunk);
        }

        // 12. Financing Details (realistic municipal SiLPA & equity participation ~Rp 45-65 M)
        $finRows = [];
        foreach ($fiscalYears as $yr => $fy) {
            $bv = $budgetVersions[$yr]['perubahan'];
            foreach ($financingReceiptAccounts as $idx => $ac) {
                $bAmt = number_format((4500 + $idx * 650) * 1000000, 2, '.', '');
                $rAmt = number_format((4300 + $idx * 610) * 1000000, 2, '.', '');
                $finRows[] = [
                    'id' => (string) Str::uuid(),
                    'fiscal_year_id' => $fy->id,
                    'budget_version_id' => $bv->id,
                    'account_code_id' => $ac->id,
                    'direction' => FinancingDetail::DIRECTION_RECEIPT,
                    'budget_amount' => $bAmt,
                    'realization_amount' => $rAmt,
                    'period_month' => 1,
                    'source_id' => $primarySource->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
            foreach ($financingExpAccounts as $idx => $ac) {
                $bAmt = number_format((1500 + $idx * 250) * 1000000, 2, '.', '');
                $rAmt = number_format((1300 + $idx * 220) * 1000000, 2, '.', '');
                $finRows[] = [
                    'id' => (string) Str::uuid(),
                    'fiscal_year_id' => $fy->id,
                    'budget_version_id' => $bv->id,
                    'account_code_id' => $ac->id,
                    'direction' => FinancingDetail::DIRECTION_EXPENDITURE,
                    'budget_amount' => $bAmt,
                    'realization_amount' => $rAmt,
                    'period_month' => 6,
                    'source_id' => $primarySource->id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }
        DB::table('financing_details')->insert($finRows);

        // 13. Seed 1 clean POSTED ImportBatch example so Import history shows a successful flow
        if (ImportBatch::count() === 0) {
            $sampleCsv = "opd_code,period_month,account_code,transaction_ref,transaction_date,description,amount\n"
                ."1.01.01,1,5.1.01.01.001,SP2D-SIM-DEMO-01,2026-01-20,Belanja Gaji Januari (Simulasi),45000000.00\n";
            Storage::disk('local')->put('imports/sample-simulasi-2026.csv', $sampleCsv);

            $batch = ImportBatch::create([
                'source_id' => $primarySource->id,
                'fiscal_year_id' => $fy2026->id,
                'opd_id' => $opds[0]->id,
                'data_type' => ImportBatch::TYPE_REALIZATION,
                'original_filename' => 'realisasi-januari-disdik-simulasi.csv',
                'file_path' => 'imports/sample-simulasi-2026.csv',
                'file_hash' => hash('sha256', $sampleCsv),
                'file_size' => strlen($sampleCsv),
                'column_mapping' => [
                    'opd_code' => 'opd_code',
                    'period_month' => 'period_month',
                    'account_code' => 'account_code',
                    'transaction_ref' => 'transaction_ref',
                    'transaction_date' => 'transaction_date',
                    'description' => 'description',
                    'amount' => 'amount',
                ],
                'status' => ImportBatch::STATUS_POSTED,
                'total_rows' => 1,
                'valid_rows' => 1,
                'warning_rows' => 0,
                'error_rows' => 0,
                'uploaded_by' => $opBpkad->id,
                'validated_at' => $now,
                'posted_at' => $now,
            ]);

            ImportRow::create([
                'import_batch_id' => $batch->id,
                'row_number' => 2,
                'row_hash' => hash('sha256', 'sample-row'),
                'raw_data' => ['opd_code' => '1.01.01', 'period_month' => '1', 'amount' => '45000000.00'],
                'normalized_data' => ['opd_code' => '1.01.01', 'period_month' => 1, 'amount' => '45000000.00'],
                'validation_status' => ImportRow::STATUS_VALID,
                'is_duplicate' => false,
                'created_at' => $now,
            ]);

            ImportApproval::create([
                'import_batch_id' => $batch->id,
                'reviewer_id' => $verifikator->id,
                'decision' => 'APPROVED',
                'notes' => 'Batch contoh simulasi terverifikasi dan diposting.',
                'decided_at' => $now,
            ]);
        }

        // 14. Refresh analytics materialized views & publish snapshots for 2024, 2025, 2026
        $analyticsService = app(AnalyticsService::class);
        $analyticsService->refreshMaterializedViews();

        $pubService = app(PublicationService::class);
        foreach ([2024, 2025, 2026] as $yr) {
            $fy = $fiscalYears[$yr];
            $pub = $pubService->createDraftWithSnapshot([
                'title' => "Ringkasan Transparansi APBD & Realisasi Kota Tanjungpinang TA {$yr} (DATA SIMULASI)",
                'publication_type' => 'ANNUAL_TRANSPARENCY',
                'fiscal_year_id' => $fy->id,
                'period_month' => 12,
                'summary_notes' => "Publikasi ringkasan APBD, pendapatan, belanja, dan kinerja serapan OPD Kota Tanjungpinang TA {$yr} berdasarkan data simulasi tervalidasi.",
                'methodology_notes' => 'Seluruh nilai merupakan DATA SIMULASI untuk pengujian sistem. Perhitungan menggunakan presisi NUMERIC(20,2) dan snapshot publikasi bersifat immutable.',
            ], $opBpkad);

            $docContent = "Tahun Anggaran,OPD,Pagu,Realisasi\n";
            foreach ($analyticsService->getOpdPerformance($yr) as $opdRow) {
                $docContent .= "\"{$yr}\",\"{$opdRow['opd_name']}\",\"{$opdRow['budget_total']}\",\"{$opdRow['realization_total']}\"\n";
            }
            $docPath = "public-documents/ringkasan-apbd-tanjungpinang-{$yr}.csv";
            Storage::disk('public')->put($docPath, $docContent);

            PublicDocument::create([
                'publication_id' => $pub->id,
                'title' => "Lampiran Ringkasan APBD per OPD TA {$yr} (CSV)",
                'description' => "Dokumen rekapitulasi anggaran dan realisasi per OPD TA {$yr}",
                'file_path' => $docPath,
                'original_filename' => "ringkasan-apbd-tanjungpinang-{$yr}.csv",
                'mime_type' => 'text/csv',
                'file_size' => strlen($docContent),
            ]);

            $pubService->transition($pub, Publication::STATUS_SUBMITTED, $opBpkad);
            $pubService->transition($pub->fresh(), Publication::STATUS_APPROVED, $verifikator);
            $pubService->transition($pub->fresh(), Publication::STATUS_PUBLISHED, $verifikator);
        }

        SystemSetting::setValue('simulation_banner', ['enabled' => true, 'label' => 'DATA SIMULASI'], 'Menampilkan label DATA SIMULASI pada seluruh UI dan ekspor');
        SystemSetting::setValue('default_fiscal_year', ['year' => 2026], 'Tahun anggaran default dashboard');
        SystemSetting::setValue('simulation_seed_version', ['version' => 2], 'Versi skema data simulasi seimbang Kota Tanjungpinang');
    }
}
