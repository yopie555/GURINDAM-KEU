<?php

namespace Database\Seeders;

use App\Domain\Identity\Models\Permission;
use App\Domain\Identity\Models\Role;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Dashboard & Analytics
            ['name' => 'dashboard.view', 'group_name' => 'analytics', 'description' => 'Melihat dashboard ringkasan internal'],
            ['name' => 'analytics.view', 'group_name' => 'analytics', 'description' => 'Melihat analitik tren, deviasi, perbandingan, dan kinerja OPD'],
            ['name' => 'analytics.refresh', 'group_name' => 'analytics', 'description' => 'Menjalankan refresh materialized view dan cache analitik'],

            // Master Data & Organization
            ['name' => 'master.view', 'group_name' => 'master', 'description' => 'Melihat master data daerah, tahun anggaran, OPD, rekening, dan program'],
            ['name' => 'master.manage', 'group_name' => 'master', 'description' => 'Mengelola master data daerah, tahun anggaran, OPD, rekening, dan program'],

            // Budget
            ['name' => 'budget.view', 'group_name' => 'finance', 'description' => 'Melihat data anggaran'],
            ['name' => 'budget.manage', 'group_name' => 'finance', 'description' => 'Membuat, mengubah draft, dan mengajukan anggaran'],
            ['name' => 'budget.approve', 'group_name' => 'finance', 'description' => 'Menyetujui atau menolak pengajuan anggaran'],

            // Realization, Revenue, Financing
            ['name' => 'realization.view', 'group_name' => 'finance', 'description' => 'Melihat realisasi, pendapatan, belanja, dan pembiayaan'],
            ['name' => 'realization.manage', 'group_name' => 'finance', 'description' => 'Mencatat realisasi dan mengajukan koreksi'],
            ['name' => 'realization.approve', 'group_name' => 'finance', 'description' => 'Menyetujui atau menolak koreksi realisasi'],

            // Import Engine
            ['name' => 'import.view', 'group_name' => 'import', 'description' => 'Melihat riwayat, pratinjau, dan template impor'],
            ['name' => 'import.upload', 'group_name' => 'import', 'description' => 'Mengunggah, memetakan, memvalidasi, dan mengajukan batch impor'],
            ['name' => 'import.approve', 'group_name' => 'import', 'description' => 'Menyetujui atau menolak batch impor untuk posting'],

            // Publication
            ['name' => 'publication.view', 'group_name' => 'publication', 'description' => 'Melihat daftar dan detail publikasi internal'],
            ['name' => 'publication.manage', 'group_name' => 'publication', 'description' => 'Membuat draft, snapshot, dan mengajukan publikasi'],
            ['name' => 'publication.approve', 'group_name' => 'publication', 'description' => 'Menyetujui, menerbitkan, menolak, atau mengarsipkan publikasi'],

            // Reporting
            ['name' => 'report.view', 'group_name' => 'reporting', 'description' => 'Melihat laporan keuangan'],
            ['name' => 'report.export', 'group_name' => 'reporting', 'description' => 'Mengekspor laporan keuangan'],

            // Audit & Admin
            ['name' => 'audit.view', 'group_name' => 'admin', 'description' => 'Melihat jejak audit sistem'],
            ['name' => 'user.manage', 'group_name' => 'admin', 'description' => 'Mengelola pengguna dan cakupan OPD'],
            ['name' => 'roles.manage', 'group_name' => 'admin', 'description' => 'Mengelola definisi peran dan matriks permission (khusus Super Admin)'],
            ['name' => 'settings.manage', 'group_name' => 'admin', 'description' => 'Mengelola pengaturan sistem inti (khusus Super Admin)'],
        ];

        $permModels = [];
        foreach ($permissions as $perm) {
            $permModels[$perm['name']] = Permission::updateOrCreate(
                ['name' => $perm['name']],
                $perm
            );
        }

        $rolesConfig = [
            Role::SUPER_ADMIN => [
                'display_name' => 'Super Admin',
                'description' => 'Konfigurasi sistem tertinggi, matriks peran, dan administrasi infrastruktur',
                'permissions' => array_keys($permModels),
            ],
            Role::ADMIN_BPKAD => [
                'display_name' => 'Admin BPKAD',
                'description' => 'Administrasi data keuangan, verifikasi, publikasi, dan pengguna operasional OPD/BPKAD',
                'permissions' => [
                    'dashboard.view', 'analytics.view',
                    'master.view', 'master.manage',
                    'budget.view', 'budget.manage', 'budget.approve',
                    'realization.view', 'realization.manage', 'realization.approve',
                    'import.view', 'import.upload', 'import.approve',
                    'publication.view', 'publication.manage', 'publication.approve',
                    'report.view', 'report.export',
                    'audit.view', 'user.manage',
                ],
            ],
            Role::OPERATOR_BPKAD => [
                'display_name' => 'Operator BPKAD',
                'description' => 'Input dan pengelolaan data keuangan tingkat Pemda',
                'permissions' => [
                    'dashboard.view', 'analytics.view',
                    'master.view', 'master.manage',
                    'budget.view', 'budget.manage',
                    'realization.view', 'realization.manage',
                    'import.view', 'import.upload',
                    'publication.view', 'publication.manage',
                    'report.view', 'report.export',
                ],
            ],
            Role::VERIFIKATOR => [
                'display_name' => 'Verifikator',
                'description' => 'Memeriksa dan memvalidasi data, anggaran, koreksi, dan batch impor',
                'permissions' => [
                    'dashboard.view', 'analytics.view',
                    'master.view',
                    'budget.view', 'budget.approve',
                    'realization.view', 'realization.approve',
                    'import.view', 'import.approve',
                    'publication.view', 'publication.approve',
                    'report.view', 'report.export',
                    'audit.view',
                ],
            ],
            Role::PIMPINAN => [
                'display_name' => 'Pimpinan',
                'description' => 'Melihat dashboard eksekutif, analitik, dan laporan manajerial',
                'permissions' => [
                    'dashboard.view', 'analytics.view',
                    'master.view', 'budget.view', 'realization.view',
                    'publication.view', 'report.view', 'report.export',
                ],
            ],
            Role::OPERATOR_OPD => [
                'display_name' => 'Operator OPD',
                'description' => 'Mengelola atau mengirim data hanya untuk OPD yang ditugaskan',
                'permissions' => [
                    'dashboard.view', 'analytics.view',
                    'master.view',
                    'budget.view', 'budget.manage',
                    'realization.view', 'realization.manage',
                    'import.view', 'import.upload',
                    'report.view', 'report.export',
                ],
            ],
            Role::AUDITOR => [
                'display_name' => 'Auditor',
                'description' => 'Akses baca dan penelusuran audit trail seluruh sistem',
                'permissions' => [
                    'dashboard.view', 'analytics.view',
                    'master.view', 'budget.view', 'realization.view',
                    'import.view', 'publication.view',
                    'report.view', 'report.export', 'audit.view',
                ],
            ],
            Role::PUBLIK => [
                'display_name' => 'Publik',
                'description' => 'Pengguna portal transparansi publik',
                'permissions' => [],
            ],
        ];

        foreach ($rolesConfig as $name => $cfg) {
            $role = Role::updateOrCreate(
                ['name' => $name],
                [
                    'display_name' => $cfg['display_name'],
                    'description' => $cfg['description'],
                ]
            );

            $permIds = collect($cfg['permissions'])
                ->map(fn (string $p) => $permModels[$p]->id)
                ->all();

            $role->permissions()->sync($permIds);
        }
    }
}
