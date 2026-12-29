export function formatIdr(value) {
    if (value === null || value === undefined || value === '') return 'Rp 0,00';
    const num = Number(value);
    if (Number.isNaN(num)) return String(value);
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(num);
}

export function formatIdrWhole(value) {
    if (value === null || value === undefined || value === '') return 'Rp 0';
    const num = Number(value);
    if (Number.isNaN(num)) return String(value);
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0,
    }).format(num);
}

export function formatCompactIdr(value) {
    const num = Number(value || 0);
    if (Math.abs(num) >= 1e12) {
        return `Rp ${(num / 1e12).toFixed(2).replace('.', ',')} T`;
    }
    if (Math.abs(num) >= 1e9) {
        return `Rp ${(num / 1e9).toFixed(2).replace('.', ',')} M`;
    }
    if (Math.abs(num) >= 1e6) {
        return `Rp ${(num / 1e6).toFixed(1).replace('.', ',')} Jt`;
    }
    return formatIdr(num);
}

export function formatPct(value) {
    const num = Number(value || 0);
    return `${num.toFixed(2).replace('.', ',')}%`;
}

export function formatDateTime(iso) {
    if (!iso) return '-';
    try {
        return (
            new Intl.DateTimeFormat('id-ID', {
                dateStyle: 'medium',
                timeStyle: 'short',
                timeZone: 'Asia/Jakarta',
            }).format(new Date(iso)) + ' WIB'
        );
    } catch {
        return iso;
    }
}

export function formatDateId(dateStr) {
    if (!dateStr) return '-';
    const clean = String(dateStr).slice(0, 10);
    const parts = clean.split('-');
    if (parts.length !== 3) return clean;
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    const mIdx = parseInt(parts[1], 10) - 1;
    return `${parseInt(parts[2], 10)} ${months[mIdx] || parts[1]} ${parts[0]}`;
}

export function translateCategory(cat) {
    const map = {
        REVENUE: 'Pendapatan',
        EXPENDITURE: 'Belanja',
        FINANCING_RECEIPT: 'Penerimaan Pembiayaan',
        FINANCING_EXPENDITURE: 'Pengeluaran Pembiayaan',
        RECEIPT: 'Penerimaan Pembiayaan',
        ANNUAL_TRANSPARENCY: 'Transparansi Tahunan',
        APBD_SUMMARY: 'Ringkasan APBD',
        REALIZATION_REPORT: 'Laporan Realisasi',
        OPD_PERFORMANCE: 'Kinerja OPD',
        BUDGET: 'Anggaran (APBD)',
        REALIZATION: 'Realisasi Belanja',
        FINANCING: 'Pembiayaan Daerah',
    };
    return map[cat] || cat;
}

export function translateAuditAction(action) {
    const map = {
        LOGIN_SUCCESS: 'Login Berhasil',
        LOGIN_FAILED: 'Login Gagal',
        LOGIN_RATE_LIMITED: 'Login Dibatasi (Rate Limit)',
        LOGIN_BLOCKED_INACTIVE: 'Login Ditolak (Akun Nonaktif)',
        LOGOUT: 'Logout Sistem',
        PASSWORD_RESET_REQUESTED: 'Permintaan Reset Kata Sandi',
        PASSWORD_RESET_COMPLETED: 'Kata Sandi Diperbarui',
        BUDGET_DETAIL_CREATED: 'Rincian Anggaran Ditambah',
        BUDGET_UPDATED: 'Draf Anggaran Diperbarui',
        BUDGET_SUBMITTED: 'Anggaran Diajukan',
        BUDGET_APPROVED: 'Anggaran Disetujui',
        BUDGET_REJECTED: 'Anggaran Ditolak',
        REALIZATION_RECORDED: 'Realisasi Dicatat',
        REALIZATION_CORRECTION_REQUESTED: 'Koreksi Realisasi Diajukan',
        REALIZATION_CORRECTION_APPROVED: 'Koreksi Realisasi Disetujui',
        REALIZATION_CORRECTION_REJECTED: 'Koreksi Realisasi Ditolak',
        IMPORT_UPLOADED: 'Berkas Impor Diunggah',
        IMPORT_MAPPING_UPDATED: 'Pemetaan Kolom Diperbarui',
        IMPORT_VALIDATED: 'Batch Impor Divalidasi',
        IMPORT_SUBMITTED: 'Batch Impor Diajukan',
        IMPORT_POSTED: 'Batch Impor Diposting',
        IMPORT_REJECTED: 'Batch Impor Ditolak',
        PUBLICATION_DRAFT_CREATED: 'Draf Publikasi Dibuat',
        PUBLICATION_SNAPSHOT_REFRESHED: 'Snapshot Publikasi Diperbarui',
        PUBLICATION_STATUS_SUBMITTED: 'Publikasi Diajukan',
        PUBLICATION_STATUS_APPROVED: 'Publikasi Disetujui',
        PUBLICATION_STATUS_PUBLISHED: 'Publikasi Diterbitkan',
        PUBLICATION_STATUS_REJECTED: 'Publikasi Ditolak',
        PUBLICATION_STATUS_ARCHIVED: 'Publikasi Diarsipkan',
        PUBLIC_DOCUMENT_ATTACHED: 'Dokumen Publik Dilampirkan',
        REPORT_EXPORTED: 'Laporan Diekspor',
        USER_CREATED: 'Pengguna Baru Dibuat',
        USER_UPDATED: 'Data Pengguna Diperbarui',
        ROLE_CREATED: 'Peran Baru Dibuat',
        ROLE_PERMISSIONS_UPDATED: 'Hak Akses Peran Diperbarui',
        SYSTEM_SETTING_UPDATED: 'Pengaturan Sistem Diubah',
        OPD_CREATED: 'OPD Ditambahkan',
        OPD_UPDATED: 'OPD Diperbarui',
        OPD_DEACTIVATED: 'OPD Dinonaktifkan',
        FISCAL_YEAR_CREATED: 'Tahun Anggaran Ditambah',
        FISCAL_YEAR_UPDATED: 'Tahun Anggaran Diperbarui',
        PROGRAM_CREATED: 'Program Ditambah',
        PROGRAM_UPDATED: 'Program Diperbarui',
        ACTIVITY_CREATED: 'Kegiatan Ditambah',
        ACTIVITY_UPDATED: 'Kegiatan Diperbarui',
        SUB_ACTIVITY_CREATED: 'Subkegiatan Ditambah',
        SUB_ACTIVITY_UPDATED: 'Subkegiatan Diperbarui',
        ACCOUNT_CODE_CREATED: 'Kode Rekening Ditambah',
        ACCOUNT_CODE_UPDATED: 'Kode Rekening Diperbarui',
        REVENUE_TARGET_SAVED: 'Target Pendapatan Disimpan',
        REVENUE_REALIZATION_RECORDED: 'Realisasi Pendapatan Dicatat',
        FINANCING_CREATED: 'Pembiayaan Ditambah',
        FINANCING_UPDATED: 'Pembiayaan Diperbarui',
    };
    return map[action] || action;
}
