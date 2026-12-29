<?php

namespace Database\Seeders;

use App\Domain\Analytics\Services\AnalyticsService;
use App\Domain\Budget\Models\Budget;
use App\Domain\Budget\Models\BudgetVersion;
use App\Domain\Financing\Models\FinancingDetail;
use App\Domain\Identity\Models\Role;
use App\Domain\Import\Models\DataSource;
use App\Domain\Master\Models\AccountCode;
use App\Domain\Master\Models\FiscalYear;
use App\Domain\Master\Models\Region;
use App\Domain\Organization\Models\Activity;
use App\Domain\Organization\Models\Opd;
use App\Domain\Organization\Models\Program;
use App\Domain\Organization\Models\SubActivity;
use App\Domain\Publication\Models\Publication;
use App\Domain\Publication\Services\PublicationService;
use App\Domain\Realization\Models\Realization;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SimulationSeeder extends Seeder
{
    public function run(): void
    {
        $now = now('Asia/Jakarta');

        // 1. Region (1 Pemda)
        $region = Region::firstOrCreate(
            ['code' => '21.00'],
            [
                'name' => 'Pemerintah Provinsi Kepulauan Gurindam (DATA SIMULASI)',
                'province_name' => 'Kepulauan Gurindam',
                'address' => 'Jl. Sultan Mahmud Riayat Syah No. 1, Pusat Pemerintahan (Simulasi)',
                'website' => 'https://gurindam-keu.simulasi.go.id',
            ]
        );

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

        // 4. OPDs (30 OPDs)
        $opdNames = [
            ['1.01.01', 'Dinas Pendidikan dan Kebudayaan', 'Disdikbud'],
            ['1.02.01', 'Dinas Kesehatan', 'Dinkes'],
            ['1.03.01', 'Dinas Pekerjaan Umum dan Penataan Ruang', 'DPUPR'],
            ['1.04.01', 'Dinas Perumahan dan Kawasan Permukiman', 'Disperkim'],
            ['1.05.01', 'Satuan Polisi Pamong Praja', 'Satpol PP'],
            ['1.06.01', 'Dinas Sosial', 'Dinsos'],
            ['2.07.01', 'Dinas Tenaga Kerja dan Transmigrasi', 'Disnakertrans'],
            ['2.08.01', 'Dinas Pemberdayaan Perempuan dan Perlindungan Anak', 'DP3A'],
            ['2.09.01', 'Dinas Ketahanan Pangan dan Pertanian', 'DKPP'],
            ['2.11.01', 'Dinas Lingkungan Hidup dan Kehutanan', 'DLHK'],
            ['2.12.01', 'Dinas Kependudukan dan Pencatatan Sipil', 'Disdukcapil'],
            ['2.13.01', 'Dinas Pemberdayaan Masyarakat dan Desa', 'DPMD'],
            ['2.15.01', 'Dinas Perhubungan', 'Dishub'],
            ['2.16.01', 'Dinas Komunikasi dan Informatika', 'Diskominfo'],
            ['2.17.01', 'Dinas Koperasi, Usaha Kecil dan Menengah', 'Diskop UKM'],
            ['2.18.01', 'Dinas Penanaman Modal dan PTSP', 'DPMPTSP'],
            ['2.19.01', 'Dinas Kepemudaan dan Olahraga', 'Dispora'],
            ['2.22.01', 'Dinas Kebudayaan dan Pariwisata', 'Disbudpar'],
            ['2.23.01', 'Dinas Perpustakaan dan Kearsipan', 'Dispusip'],
            ['3.25.01', 'Dinas Kelautan dan Perikanan', 'DKP'],
            ['3.30.01', 'Dinas Perindustrian dan Perdagangan', 'Disperindag'],
            ['3.31.01', 'Dinas Energi dan Sumber Daya Mineral', 'DESDM'],
            ['4.01.01', 'Sekretariat Daerah', 'Setda'],
            ['4.02.01', 'Sekretariat DPRD', 'Setwan'],
            ['5.01.01', 'Badan Perencanaan Pembangunan Daerah', 'Bappeda'],
            ['5.02.01', 'Badan Pengelola Keuangan dan Aset Daerah', 'BPKAD'],
            ['5.02.02', 'Badan Pendapatan Daerah', 'Bapenda'],
            ['5.03.01', 'Badan Kepegawaian dan Pengembangan SDM', 'BKPSDM'],
            ['6.01.01', 'Inspektorat Daerah', 'Inspektorat'],
            ['7.01.01', 'Badan Penanggulangan Bencana Daerah', 'BPBD'],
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
        // 40 Revenue, 240 Expenditure, 10 Financing Receipt, 10 Financing Expenditure
        $revenueAccounts = [];
        $expenditureAccounts = [];
        $financingReceiptAccounts = [];
        $financingExpAccounts = [];

        $revPrefixes = ['4.1.01', '4.1.02', '4.1.03', '4.1.04', '4.2.01', '4.2.02', '4.3.01', '4.3.03'];
        $revLabels = ['Pajak Daerah', 'Retribusi Daerah', 'Hasil Kekayaan Daerah', 'Lain-lain PAD Sah', 'Transfer Pemerintah Pusat', 'Transfer Antar Daerah', 'Pendapatan Hibah', 'Lain-lain Pendapatan'];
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
            'Belanja Modal Jalan, Jaringan, dan Irigasi', 'Belanja Tidak Terduga', 'Belanja Transfer Bantuan Keuangan',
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
                    'name' => 'Penerimaan Pembiayaan SiLPA / Pinjaman — '.($i + 1),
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
                    'name' => 'Pengeluaran Pembiayaan Penyertaan Modal / Cicilan — '.($i + 1),
                    'level' => 4,
                    'category' => AccountCode::CATEGORY_FINANCING_EXPENDITURE,
                    'is_active' => true,
                ]
            );
        }

        // 6. Programs (60), Activities (120), Sub-Activities (240) for active year 2026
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
            ['Admin BPKAD Utama', 'admin.bpkad@gurindam.go.id', Role::ADMIN_BPKAD, []],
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

        // Skip re-seeding heavy financial rows if already populated at scale
        if (DB::table('budget_details')->count() >= 3000 && DB::table('realization_details')->count() >= 10000) {
            return;
        }

        // Clean existing simulation finance rows before inserting exact baseline counts
        DB::table('realization_details')->delete();
        DB::table('realizations')->delete();
        DB::table('budget_details')->delete();
        DB::table('budgets')->delete();
        DB::table('revenue_realizations')->delete();
        DB::table('revenue_targets')->delete();
        DB::table('financing_details')->delete();

        // 9. Budgets & 3,000 Budget Details across 6 versions x 30 OPDs = 180 headers
        // Target exact 3,000 budget details:
        // - 2026 Perubahan: 18 details/OPD = 540
        // - 2026 Murni: 16 details/OPD = 480
        // - 2025 Perubahan: 17 details/OPD = 510
        // - 2025 Murni: 16 details/OPD = 480
        // - 2024 Perubahan: 17 details/OPD = 510
        // - 2024 Murni: 16 details/OPD = 480
        // Total = 3,000 budget_details!
        $versionDetailCounts = [
            2026 => ['perubahan' => 18, 'murni' => 16],
            2025 => ['perubahan' => 17, 'murni' => 16],
            2024 => ['perubahan' => 17, 'murni' => 16],
        ];

        $budgetDetailChunks = [];
        $budgetDetailsIndexByFyOpd = []; // for linking realizations to budget_detail_id on 2026/2025/2024
        $expCount = count($expenditureAccounts);

        foreach ($fiscalYears as $yr => $fy) {
            foreach (['murni', 'perubahan'] as $vKey) {
                $bv = $budgetVersions[$yr][$vKey];
                $detailPerOpd = $versionDetailCounts[$yr][$vKey];

                foreach ($opds as $opdIdx => $opd) {
                    $budgetId = (string) Str::uuid();
                    $totalOpdBudget = '0.00';
                    $subs = $subActivitiesByOpd[$opd->id] ?? [];

                    for ($d = 0; $d < $detailPerOpd; $d++) {
                        $ac = $expenditureAccounts[($opdIdx * 7 + $d * 3) % $expCount];
                        // Deterministic realistic amounts (millions to billions IDR)
                        $baseMillions = 180 + (($opdIdx * 13 + $d * 19 + ($yr - 2023) * 25) % 900);
                        if ($vKey === 'perubahan') {
                            $baseMillions = (int) round($baseMillions * 1.08);
                        }
                        $amount = number_format($baseMillions * 1000000, 2, '.', '');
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
        // 30 OPDs * 12 months * 3 years = 1,080 monthly headers
        // Distribute exactly 10,000 realization detail rows:
        // - 2026 (12 months * 30 OPDs = 360 headers) -> 12 rows/header = 4,320 rows
        // - 2025 (12 months * 30 OPDs = 360 headers) -> 9 rows/header = 3,240 rows
        // - 2024 (12 months * 30 OPDs = 360 headers) -> 6 rows/header = 2,160 rows
        // Plus +280 rows on 2026 month 12 across first 28 OPDs (10 extra each) -> 4,320 + 3,240 + 2,160 + 280 = 10,000 rows!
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

                    $headerTotal = '0.00';
                    // Seasonal absorption curve: higher in Q3-Q4, moderate in Q1-Q2
                    $monthFactor = match (true) {
                        $m <= 3 => 0.045,
                        $m <= 6 => 0.065,
                        $m <= 9 => 0.085,
                        default => 0.110,
                    };
                    if ($yr === 2026) {
                        $monthFactor *= 0.88; // ~68-78% annual realization for active year
                    } elseif ($yr === 2025) {
                        $monthFactor *= 0.94;
                    }

                    for ($k = 0; $k < $countForHeader; $k++) {
                        $bdItem = $bdList[$k % count($bdList)];
                        $baseMonthly = (float) $bdItem['amount'] * $monthFactor / max(1, $countForHeader / 10);
                        $amtStr = number_format(max(1500000, round($baseMonthly / 1000) * 1000), 2, '.', '');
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

        // 11. Revenue Targets & Revenue Realizations (attributed to Bapenda / BPKAD)
        $bapenda = collect($opds)->firstWhere('code', '5.02.02') ?? $opds[0];
        $revTargets = [];
        $revReals = [];
        foreach ($fiscalYears as $yr => $fy) {
            $bv = $budgetVersions[$yr]['perubahan'];
            foreach ($revenueAccounts as $idx => $ac) {
                $targetAmt = number_format((25000 + (($idx * 4100 + ($yr - 2024) * 3500) % 95000)) * 1000000, 2, '.', '');
                $revTargets[] = [
                    'id' => (string) Str::uuid(),
                    'fiscal_year_id' => $fy->id,
                    'budget_version_id' => $bv->id,
                    'account_code_id' => $ac->id,
                    'opd_id' => $bapenda->id,
                    'amount' => $targetAmt,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                for ($m = 1; $m <= 12; $m++) {
                    $ratio = $yr === 2026 ? 0.068 : 0.081;
                    $realAmt = number_format(round((float) $targetAmt * $ratio / 1000) * 1000, 2, '.', '');
                    $revReals[] = [
                        'id' => (string) Str::uuid(),
                        'fiscal_year_id' => $fy->id,
                        'opd_id' => $bapenda->id,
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

        // 12. Financing Details
        $finRows = [];
        foreach ($fiscalYears as $yr => $fy) {
            $bv = $budgetVersions[$yr]['perubahan'];
            foreach ($financingReceiptAccounts as $idx => $ac) {
                $bAmt = number_format((12000 + $idx * 2500) * 1000000, 2, '.', '');
                $rAmt = number_format((11500 + $idx * 2400) * 1000000, 2, '.', '');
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
                $bAmt = number_format((6500 + $idx * 1200) * 1000000, 2, '.', '');
                $rAmt = number_format((5800 + $idx * 1100) * 1000000, 2, '.', '');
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

        // 13. Refresh analytics materialized views & publish initial 2026 Public Snapshot
        $analyticsService = app(AnalyticsService::class);
        $analyticsService->refreshMaterializedViews();

        if (Publication::count() === 0) {
            $pubService = app(PublicationService::class);
            $pub = $pubService->createDraftWithSnapshot([
                'title' => 'Ringkasan Transparansi APBD & Realisasi TA 2026 (DATA SIMULASI)',
                'publication_type' => 'ANNUAL_TRANSPARENCY',
                'fiscal_year_id' => $fy2026->id,
                'period_month' => 12,
                'summary_notes' => 'Publikasi ringkasan APBD, pendapatan, belanja, dan kinerja serapan OPD berdasarkan data simulasi tervalidasi.',
                'methodology_notes' => 'Seluruh nilai merupakan DATA SIMULASI untuk pengujian sistem. Perhitungan menggunakan presisi NUMERIC(20,2) dan snapshot publikasi bersifat immutable.',
            ], $opBpkad);

            $pubService->transition($pub, Publication::STATUS_SUBMITTED, $opBpkad);
            $pubService->transition($pub->fresh(), Publication::STATUS_APPROVED, $verifikator);
            $pubService->transition($pub->fresh(), Publication::STATUS_PUBLISHED, $verifikator);
        }

        SystemSetting::setValue('simulation_banner', ['enabled' => true, 'label' => 'DATA SIMULASI'], 'Menampilkan label DATA SIMULASI pada seluruh UI dan ekspor');
        SystemSetting::setValue('default_fiscal_year', ['year' => 2026], 'Tahun anggaran default dashboard');
    }
}
