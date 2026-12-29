# GURINDAM-KEU

## Software Requirements Specification (SRS), ERD, API Design, dan Rencana Implementasi Teknis

**Nama lengkap:** Gerbang Utama Ringkasan & Informasi Data Anggaran
Mandiri Keuangan\
**Versi dokumen:** 1.0\
**Tanggal:** 29 Desember 2026\
**Status:** Baseline proyek ditetapkan\
**Jenis sistem:** Platform monitoring, analitik, pertukaran data, dan
transparansi keuangan daerah

------------------------------------------------------------------------

## 1. Ringkasan Eksekutif

GURINDAM-KEU adalah aplikasi web untuk menyajikan ringkasan, monitoring,
analitik, validasi, dan publikasi informasi anggaran serta realisasi
keuangan pemerintah daerah. Sistem dirancang untuk satu pemerintah
daerah (single-Pemda), menggunakan pertukaran data melalui Excel/CSV
pada tahap awal, dan menggunakan data dummy untuk pengembangan.

GURINDAM-KEU **bukan pengganti SIPD RI, aplikasi penatausahaan, sistem
akuntansi, atau sistem resmi perbendaharaan**. Sistem ini berfungsi
sebagai lapisan monitoring dan analitik. Integrasi langsung dengan
sistem pemerintah lain hanya dapat dikembangkan kemudian melalui
mekanisme resmi dan otorisasi yang sah.

### 1.1 Baseline keputusan proyek

  -----------------------------------------------------------------------
  Area                                Keputusan
  ----------------------------------- -----------------------------------
  Nama aplikasi                       GURINDAM-KEU

  Kepanjangan                         Gerbang Utama Ringkasan & Informasi
                                      Data Anggaran Mandiri Keuangan

  Cakupan daerah                      Satu pemerintah daerah

  Integrasi awal                      Impor/ekspor file Excel dan CSV

  Data awal                           Dummy/simulasi

  Pola akses                          Hybrid: dashboard publik dan
                                      manajemen internal

  Cakupan fitur                       Sistem manajemen dan dashboard
                                      lengkap

  Arsitektur                          Modular Monolith

  Backend                             Laravel

  Frontend                            Vue 3 + Inertia.js + Tailwind CSS

  Database                            PostgreSQL

  Visualisasi                         Apache ECharts

  Cache dan antrean                   Redis

  Deployment                          Linux VPS atau server Pemda, Nginx,
                                      HTTPS

  Zona waktu                          Asia/Jakarta

  Mata uang                           Rupiah (IDR)
  -----------------------------------------------------------------------

### 1.2 Sasaran utama

1.  Menyediakan ringkasan APBD dan realisasi dalam satu dashboard.
2.  Menyediakan pengelolaan data anggaran, realisasi, pendapatan,
    belanja, pembiayaan, dan OPD.
3.  Menyediakan impor data Excel/CSV dengan pemetaan, validasi,
    pratinjau, dan persetujuan.
4.  Menyediakan analitik tren dan kinerja OPD.
5.  Menyediakan portal transparansi publik berdasarkan data yang telah
    disetujui dan dipublikasikan.
6.  Menyediakan audit trail untuk aktivitas dan perubahan data penting.

------------------------------------------------------------------------

# BAGIAN I --- SOFTWARE REQUIREMENTS SPECIFICATION

## 2. Pendahuluan

### 2.1 Tujuan dokumen

Dokumen ini menjadi acuan kebutuhan perangkat lunak, desain data,
rancangan API, serta tahapan implementasi GURINDAM-KEU. Dokumen
ditujukan bagi pemilik produk, analis sistem, pengembang, penguji,
administrator, dan pemangku kepentingan.

### 2.2 Ruang lingkup

GURINDAM-KEU mencakup:

-   Dashboard eksekutif internal dan publik.
-   Master data pemerintah daerah, tahun anggaran, OPD, kode rekening,
    program, kegiatan, dan subkegiatan.
-   Pengelolaan anggaran dan versi anggaran.
-   Pengelolaan realisasi.
-   Ringkasan pendapatan, belanja, dan pembiayaan.
-   Impor dan validasi data Excel/CSV.
-   Analitik dan laporan.
-   Publikasi informasi dan dokumen.
-   Manajemen pengguna, peran, hak akses, dan audit.

Di luar ruang lingkup versi awal:

-   Menggantikan SIPD RI atau sistem akuntansi resmi.
-   Melakukan transaksi pembayaran atau pencairan dana.
-   Mengubah data langsung pada sistem sumber pemerintah.
-   Integrasi API langsung dengan SIPD atau sistem eksternal tanpa izin
    dan spesifikasi resmi.
-   Menjadi platform multi-tenant untuk banyak pemerintah daerah.

### 2.3 Definisi dan singkatan

  -----------------------------------------------------------------------
  Istilah                             Definisi
  ----------------------------------- -----------------------------------
  APBD                                Anggaran Pendapatan dan Belanja
                                      Daerah

  OPD                                 Organisasi Perangkat Daerah

  RKA                                 Rencana Kerja dan Anggaran

  DPA                                 Dokumen Pelaksanaan Anggaran

  SIPD RI                             Sistem Informasi Pemerintahan
                                      Daerah Republik Indonesia

  Import batch                        Satu proses unggah dan pemrosesan
                                      berkas

  Staging                             Area penyimpanan sementara sebelum
                                      data disahkan

  Snapshot publikasi                  Salinan data yang dibekukan untuk
                                      ditampilkan kepada publik

  RBAC                                Role-Based Access Control

  SRS                                 Software Requirements Specification
  -----------------------------------------------------------------------

## 3. Deskripsi Umum Sistem

### 3.1 Perspektif produk

Sistem terdiri atas dua area utama:

**A. Dashboard Publik** - Tidak memerlukan login. - Hanya menampilkan
data yang berstatus published. - Menampilkan ringkasan APBD, pendapatan,
belanja, realisasi, tren, ringkasan OPD, dan dokumen publik. - Tidak
menampilkan data pribadi, data terbatas, catatan internal, atau data
yang belum disetujui.

**B. Manajemen Internal** - Memerlukan autentikasi. - Menyediakan
pengelolaan master data, anggaran, realisasi, impor, validasi, analitik,
laporan, publikasi, pengguna, dan audit. - Hak akses dibatasi
berdasarkan peran dan cakupan OPD pengguna.

### 3.2 Jenis pengguna

  Peran            Tanggung jawab utama
  ---------------- -----------------------------------------------------
  Super Admin      Konfigurasi sistem dan administrasi tertinggi
  Admin BPKAD      Administrasi data keuangan dan pengguna operasional
  Operator BPKAD   Input dan pengelolaan data sesuai kewenangan
  Verifikator      Memeriksa dan memvalidasi data atau batch impor
  Pimpinan         Melihat dashboard dan laporan manajerial
  Operator OPD     Mengelola atau mengirim data OPD yang ditugaskan
  Auditor          Akses baca dan penelusuran audit sesuai kewenangan
  Publik           Melihat informasi yang telah dipublikasikan

Hak akses wajib ditegakkan di sisi server. Menyembunyikan menu pada
frontend saja tidak dianggap sebagai mekanisme keamanan.

### 3.3 Lingkungan operasional

-   Browser modern: Chrome, Edge, Firefox, dan Safari versi yang masih
    didukung.
-   Server Linux.
-   PHP dan ekstensi yang kompatibel dengan versi Laravel yang dipilih.
-   PostgreSQL.
-   Redis.
-   Nginx dengan HTTPS.
-   Penyimpanan privat untuk berkas internal dan penyimpanan publik
    terkontrol untuk dokumen yang dipublikasikan.

## 4. Kebutuhan Fungsional

### 4.1 Autentikasi dan pengguna

  -----------------------------------------------------------------------
  ID                                  Kebutuhan
  ----------------------------------- -----------------------------------
  FR-001                              Sistem menyediakan login dan logout
                                      untuk pengguna internal.

  FR-002                              Sistem menyediakan pengelolaan akun
                                      pengguna.

  FR-003                              Sistem menyediakan pengaturan peran
                                      dan permission.

  FR-004                              Sistem dapat membatasi pengguna
                                      pada satu atau beberapa OPD.

  FR-005                              Sistem menyediakan reset kata sandi
                                      melalui mekanisme aman.

  FR-006                              Sistem mencatat aktivitas
                                      autentikasi penting.

  FR-007                              Sistem dapat menonaktifkan akun
                                      pengguna.

  FR-008                              Sistem menerapkan otorisasi
                                      server-side pada setiap operasi
                                      terlindungi.
  -----------------------------------------------------------------------

### 4.2 Master data

  ID       Kebutuhan
  -------- -----------------------------------------------
  FR-009   Sistem mengelola identitas pemerintah daerah.
  FR-010   Sistem mengelola tahun anggaran.
  FR-011   Sistem mengelola OPD.
  FR-012   Sistem mengelola kode rekening.
  FR-013   Sistem mengelola program.
  FR-014   Sistem mengelola kegiatan.
  FR-015   Sistem mengelola subkegiatan.

Master data yang telah digunakan dalam transaksi tidak boleh dihapus
secara fisik tanpa pemeriksaan dependensi. Gunakan status aktif/nonaktif
atau soft delete jika sesuai.

### 4.3 Anggaran

  -----------------------------------------------------------------------
  ID                                  Kebutuhan
  ----------------------------------- -----------------------------------
  FR-016                              Sistem menyimpan data anggaran
                                      berdasarkan tahun anggaran.

  FR-017                              Sistem mengaitkan anggaran dengan
                                      OPD dan klasifikasi rekening.

  FR-018                              Sistem mendukung beberapa versi
                                      anggaran.

  FR-019                              Sistem mencatat revisi/perubahan
                                      anggaran.

  FR-020                              Sistem menyediakan ringkasan
                                      anggaran berdasarkan OPD dan
                                      rekening.

  FR-021                              Sistem menyediakan perbandingan
                                      antarversi anggaran.

  FR-022                              Sistem menyediakan status pengajuan
                                      dan persetujuan anggaran.
  -----------------------------------------------------------------------

### 4.4 Realisasi

  -----------------------------------------------------------------------
  ID                                  Kebutuhan
  ----------------------------------- -----------------------------------
  FR-023                              Sistem menyimpan realisasi keuangan
                                      berdasarkan periode.

  FR-024                              Sistem mengaitkan realisasi dengan
                                      OPD dan kode rekening.

  FR-025                              Sistem mendukung pencatatan
                                      realisasi bulanan.

  FR-026                              Sistem menghitung persentase
                                      realisasi terhadap anggaran.

  FR-027                              Sistem menyediakan ringkasan
                                      realisasi per OPD.

  FR-028                              Sistem menyediakan ringkasan
                                      realisasi per rekening.

  FR-029                              Sistem mendukung koreksi atau
                                      pembalikan transaksi dengan jejak
                                      audit.

  FR-030                              Sistem mencegah duplikasi data
                                      realisasi berdasarkan kunci bisnis
                                      yang ditentukan.
  -----------------------------------------------------------------------

### 4.5 Pendapatan, belanja, dan pembiayaan

  -----------------------------------------------------------------------
  ID                                  Kebutuhan
  ----------------------------------- -----------------------------------
  FR-031                              Sistem menyajikan target dan
                                      realisasi pendapatan.

  FR-032                              Sistem menyajikan ringkasan
                                      pendapatan berdasarkan klasifikasi
                                      rekening.

  FR-033                              Sistem menyajikan ringkasan belanja
                                      berdasarkan klasifikasi rekening
                                      dan OPD.

  FR-034                              Sistem menyajikan ringkasan
                                      pembiayaan.

  FR-035                              Sistem dapat membandingkan
                                      target/anggaran dengan realisasi.
  -----------------------------------------------------------------------

### 4.6 Impor dan integrasi file

  -----------------------------------------------------------------------
  ID                                  Kebutuhan
  ----------------------------------- -----------------------------------
  FR-036                              Sistem menyediakan template
                                      Excel/CSV untuk setiap jenis data.

  FR-037                              Sistem menerima unggahan Excel/CSV.

  FR-038                              Sistem menyediakan pemetaan kolom
                                      sumber ke kolom sistem.

  FR-039                              Sistem memvalidasi format, tipe,
                                      referensi, dan nilai data.

  FR-040                              Sistem menyediakan pratinjau hasil
                                      impor sebelum posting.

  FR-041                              Sistem mendeteksi potensi
                                      duplikasi.

  FR-042                              Sistem menyimpan baris data mentah
                                      dan hasil validasi.

  FR-043                              Sistem menyediakan laporan
                                      kesalahan yang dapat diunduh.

  FR-044                              Sistem mendukung submit, approve,
                                      dan reject batch impor.

  FR-045                              Sistem hanya memindahkan data yang
                                      disetujui ke tabel operasional.

  FR-046                              Sistem menyimpan riwayat impor dan
                                      identitas pengunggah.
  -----------------------------------------------------------------------

### 4.7 Analitik dan laporan

  -----------------------------------------------------------------------
  ID                                  Kebutuhan
  ----------------------------------- -----------------------------------
  FR-047                              Sistem menampilkan dashboard
                                      ringkasan keuangan.

  FR-048                              Sistem menampilkan tren realisasi
                                      bulanan.

  FR-049                              Sistem menampilkan analisis
                                      pendapatan dan belanja.

  FR-050                              Sistem menampilkan perbandingan
                                      kinerja OPD.

  FR-051                              Sistem menyediakan filter tahun,
                                      periode, OPD, dan klasifikasi.

  FR-052                              Sistem menyediakan ekspor laporan
                                      sesuai hak akses.
  -----------------------------------------------------------------------

### 4.8 Portal publikasi

  -----------------------------------------------------------------------
  ID                                  Kebutuhan
  ----------------------------------- -----------------------------------
  FR-053                              Sistem menyediakan dashboard publik
                                      tanpa login.

  FR-054                              Sistem hanya menampilkan data
                                      dengan status published.

  FR-055                              Sistem menyediakan publikasi
                                      dokumen publik dan snapshot data.

  FR-056                              Sistem menyimpan riwayat versi
                                      publikasi.

  FR-057                              Sistem mendukung penarikan atau
                                      pengarsipan publikasi dengan audit.
  -----------------------------------------------------------------------

## 5. Alur Bisnis Utama

### 5.1 Alur impor data

1.  Operator memilih jenis data dan tahun anggaran.
2.  Operator mengunggah Excel/CSV.
3.  Sistem menyimpan file asli secara privat.
4.  Sistem membaca file dan membuat import batch.
5.  Sistem melakukan pemetaan kolom dan normalisasi.
6.  Sistem menyimpan hasil parsing ke tabel staging.
7.  Sistem menjalankan validasi format, referensi, nilai, dan duplikasi.
8.  Operator memeriksa pratinjau dan laporan kesalahan.
9.  Operator mengajukan batch untuk diperiksa.
10. Verifikator menyetujui atau menolak batch.
11. Jika disetujui, sistem mem-posting data secara transaksional ke
    tabel operasional.
12. Sistem mencatat audit dan hasil posting.

Data tidak boleh langsung masuk ke tabel inti sebelum lolos validasi dan
persetujuan.

### 5.2 Alur publikasi

Status publikasi:

`DRAFT → SUBMITTED → UNDER_REVIEW → APPROVED → PUBLISHED → ARCHIVED`

Status alternatif: - `REJECTED`: publikasi ditolak dan perlu
diperbaiki. - Pengajuan ulang dilakukan setelah perbaikan.

Data publik menggunakan snapshot/versioning. Perubahan data internal
setelah publikasi tidak boleh diam-diam mengubah isi publikasi yang
sudah terbit.

### 5.3 Alur koreksi realisasi

1.  Pengguna berwenang mengajukan koreksi.
2.  Sistem menyimpan alasan dan referensi data asal.
3.  Koreksi diperiksa sesuai workflow.
4.  Koreksi diterapkan sebagai perubahan atau transaksi pembalik yang
    dapat ditelusuri.
5.  Audit log mencatat nilai sebelum, sesudah, pelaku, waktu, dan
    alasan.

## 6. Kebutuhan Non-Fungsional

  -----------------------------------------------------------------------
  ID                      Kategori                Persyaratan
  ----------------------- ----------------------- -----------------------
  NFR-001                 Kinerja                 Target p95 API
                                                  dashboard di bawah 2
                                                  detik pada beban dan
                                                  lingkungan uji yang
                                                  disepakati.

  NFR-002                 Ketersediaan            Target awal
                                                  availability 99,5%,
                                                  tidak termasuk
                                                  pemeliharaan terjadwal.

  NFR-003                 Keamanan                Seluruh akses produksi
                                                  menggunakan HTTPS.

  NFR-004                 Otorisasi               RBAC dan pembatasan
                                                  cakupan OPD ditegakkan
                                                  di server.

  NFR-005                 Integritas              Perhitungan keuangan
                                                  menggunakan tipe
                                                  decimal/numeric, bukan
                                                  floating point.

  NFR-006                 Audit                   Operasi sensitif dan
                                                  perubahan data penting
                                                  tercatat.

  NFR-007                 Backup                  Backup terenkripsi,
                                                  disimpan terpisah, dan
                                                  diuji pemulihannya.

  NFR-008                 Responsif               UI dapat digunakan pada
                                                  desktop, tablet, dan
                                                  perangkat mobile.

  NFR-009                 Kompatibilitas          Mendukung browser
                                                  modern yang masih
                                                  dipelihara.

  NFR-010                 Skalabilitas            Impor besar dan
                                                  pekerjaan agregasi
                                                  dijalankan melalui
                                                  queue/background job.

  NFR-011                 Keterlacakan            Setiap data memiliki
                                                  informasi sumber,
                                                  periode, dan batch atau
                                                  referensi asal.

  NFR-012                 Privasi                 Data pribadi atau
                                                  terbatas tidak
                                                  ditampilkan pada portal
                                                  publik.
  -----------------------------------------------------------------------

### 6.1 Aturan data dan perhitungan

-   Nilai uang disimpan menggunakan `NUMERIC(20,2)`.
-   Jangan menggunakan PHP `float` untuk perhitungan keuangan; gunakan
    decimal-safe arithmetic.
-   Mata uang default adalah IDR.
-   Zona waktu aplikasi adalah `Asia/Jakarta`.
-   Nilai `NULL` tidak otomatis dianggap nol.
-   Pembulatan harus konsisten dan ditentukan pada lapisan domain.
-   Setiap data harus dapat ditelusuri ke sumber dan periode.
-   Persentase realisasi dihitung dengan penanganan pembagi nol.
-   Data simulasi harus diberi label `DATA SIMULASI` pada UI dan ekspor.

## 7. Kriteria Penerimaan Tingkat Sistem

1.  Pengguna hanya dapat mengakses menu dan data sesuai role serta
    cakupan OPD.
2.  Data impor yang gagal validasi tidak dapat diposting.
3.  Batch yang ditolak tidak mengubah tabel operasional.
4.  Duplikasi impor dapat dideteksi dan ditangani.
5.  Dashboard menghitung nilai agregat secara konsisten dengan data
    sumber.
6.  Data draft atau belum dipublikasikan tidak dapat diakses melalui
    endpoint publik.
7.  Snapshot publikasi tetap konsisten meskipun data internal berubah.
8.  Operasi koreksi dan pembalikan memiliki audit trail.
9.  Backup dapat dipulihkan pada lingkungan uji.
10. Seluruh angka dummy diberi label yang jelas.

------------------------------------------------------------------------

# BAGIAN II --- RANCANGAN DATABASE DAN ERD

## 8. Prinsip Desain Database

1.  PostgreSQL sebagai database utama.
2.  Satu identitas pemerintah daerah untuk instalasi ini; tidak
    membangun abstraksi multi-tenant.
3.  UUID digunakan untuk entitas operasional utama.
4.  Nilai uang menggunakan `NUMERIC(20,2)`.
5.  Tabel transaksi tidak dihapus sembarangan.
6.  Koreksi menggunakan mekanisme yang dapat diaudit.
7.  Data impor dipisahkan dari data operasional melalui schema staging.
8.  Data analitik dapat menggunakan materialized view atau tabel
    agregasi.
9.  Foreign key dan unique constraint digunakan untuk menjaga
    integritas.
10. Semua tanggal/waktu disimpan konsisten; timestamp disimpan dengan
    timezone bila relevan.

### 8.1 Schema database

  Schema        Kegunaan
  ------------- ----------------------------------------
  `public`      Data operasional utama
  `staging`     Data mentah dan hasil parsing impor
  `analytics`   View/materialized view untuk dashboard

Catatan: `public` merupakan nama schema bawaan PostgreSQL. Pada
implementasi, tim dapat memilih schema operasional bernama khusus
seperti `core`, tetapi keputusan tersebut harus konsisten dengan
konfigurasi Laravel, migration, dan akses database. Rancangan ini
menggunakan `public` untuk memudahkan implementasi awal.

## 9. Daftar Tabel Inti

### 9.1 Identitas dan master data

  -----------------------------------------------------------------------
  Tabel                   Fungsi                  Kolom penting
  ----------------------- ----------------------- -----------------------
  `regions`               Identitas Pemda tunggal id, code, name,
                                                  province_name, address,
                                                  created_at

  `fiscal_years`          Tahun anggaran          id, year, name,
                                                  start_date, end_date,
                                                  status

  `opd`                   Organisasi perangkat    id, code, name,
                          daerah                  parent_id, is_active

  `account_codes`         Kode rekening           id, code, name, level,
                                                  parent_id, category,
                                                  valid_from, valid_until

  `programs`              Program                 id, code, name,
                                                  fiscal_year_id,
                                                  is_active

  `activities`            Kegiatan                id, program_id, code,
                                                  name, is_active

  `sub_activities`        Subkegiatan             id, activity_id, code,
                                                  name, is_active
  -----------------------------------------------------------------------

### 9.2 Anggaran dan realisasi

  ------------------------------------------------------------------------
  Tabel                    Fungsi                  Kolom penting
  ------------------------ ----------------------- -----------------------
  `budget_versions`        Versi APBD/anggaran     id, fiscal_year_id,
                                                   version_code, name,
                                                   status, effective_date

  `budgets`                Header anggaran per     id, budget_version_id,
                           OPD/versi               opd_id, status,
                                                   submitted_by,
                                                   approved_by

  `budget_details`         Rincian anggaran        id, budget_id,
                                                   account_code_id,
                                                   program_id,
                                                   activity_id,
                                                   sub_activity_id, amount

  `budget_revisions`       Riwayat perubahan       id, budget_detail_id,
                           anggaran                old_amount, new_amount,
                                                   reason, revision_date

  `realizations`           Header realisasi        id, fiscal_year_id,
                                                   opd_id, period_year,
                                                   period_month,
                                                   source_id, status

  `realization_details`    Rincian realisasi       id, realization_id,
                                                   account_code_id,
                                                   budget_detail_id,
                                                   amount, transaction_ref

  `revenue_targets`        Target pendapatan       id, fiscal_year_id,
                                                   account_code_id, amount

  `revenue_realizations`   Realisasi pendapatan    id, fiscal_year_id,
                                                   period_year,
                                                   period_month,
                                                   account_code_id,
                                                   amount, source_id

  `financing_details`      Rincian pembiayaan      id, fiscal_year_id,
                                                   account_code_id,
                                                   direction, amount,
                                                   source_id
  ------------------------------------------------------------------------

**Catatan pemodelan:** pendapatan, belanja, dan pembiayaan harus
mengikuti klasifikasi rekening yang disepakati. Jangan menyimpan angka
yang sama secara terpisah pada beberapa tabel tanpa aturan sumber
kebenaran dan rekonsiliasi yang eksplisit. Tabel khusus pendapatan dapat
dipakai untuk kebutuhan pelaporan, tetapi harus memiliki referensi dan
aturan konsistensi dengan data realisasi utama.

### 9.3 Impor dan integrasi

  -----------------------------------------------------------------------
  Tabel                   Fungsi                  Kolom penting
  ----------------------- ----------------------- -----------------------
  `data_sources`          Asal data               id, name, source_type,
                                                  description

  `import_batches`        Header proses impor     id, source_id,
                                                  fiscal_year_id,
                                                  data_type, file_path,
                                                  file_hash, status,
                                                  uploaded_by

  `import_rows`           Baris impor dan hasil   id, import_batch_id,
                          validasi                row_number, raw_data,
                                                  normalized_data,
                                                  validation_status,
                                                  errors

  `import_approvals`      Keputusan verifikasi    id, import_batch_id,
                                                  reviewer_id, decision,
                                                  notes, decided_at
  -----------------------------------------------------------------------

`import_rows` berada pada schema `staging`. Berkas asli disimpan pada
private storage, bukan direktori publik.

### 9.4 Pengguna, otorisasi, dan audit

  -----------------------------------------------------------------------
  Tabel                   Fungsi                  Kolom penting
  ----------------------- ----------------------- -----------------------
  `users`                 Akun internal           id, name, email,
                                                  password, is_active

  `roles`                 Peran                   id, name, description

  `permissions`           Hak akses               id, name, description

  `role_user`             Relasi pengguna dan     user_id, role_id
                          peran                   

  `permission_role`       Relasi peran dan        permission_id, role_id
                          permission              

  `user_opd_access`       Cakupan OPD pengguna    user_id, opd_id

  `audit_logs`            Jejak aktivitas         id, user_id, action,
                                                  entity_type, entity_id,
                                                  before_data,
                                                  after_data, ip_address,
                                                  created_at

  `system_settings`       Konfigurasi sistem      id, key, value,
                                                  description
  -----------------------------------------------------------------------

### 9.5 Publikasi

  -----------------------------------------------------------------------
  Tabel                   Fungsi                  Kolom penting
  ----------------------- ----------------------- -----------------------
  `publications`          Header publikasi        id, title,
                                                  publication_type,
                                                  fiscal_year_id, status,
                                                  version, submitted_by,
                                                  approved_by,
                                                  published_at

  `publication_items`     Item snapshot publikasi id, publication_id,
                                                  item_type, payload,
                                                  source_reference

  `public_documents`      Dokumen publik          id, publication_id,
                                                  title, file_path,
                                                  mime_type, file_size,
                                                  published_at
  -----------------------------------------------------------------------

### 9.6 Analytics

Materialized view/tabel agregasi yang disarankan:

-   `analytics.mv_budget_summary`
-   `analytics.mv_realization_monthly`
-   `analytics.mv_opd_performance`
-   `analytics.mv_revenue_summary`
-   `analytics.mv_expenditure_summary`

Materialized view harus memiliki strategi refresh, indeks, dan penanda
waktu refresh. Dashboard perlu menampilkan waktu pembaruan data agar
pengguna memahami tingkat kemutakhiran informasi.

## 10. Relasi ERD

Berikut ERD konseptual inti. Detail kolom dan constraint final harus
dituangkan ke migration Laravel sebelum implementasi modul.

``` mermaid
erDiagram
    REGIONS ||--o{ OPD : contains
    FISCAL_YEARS ||--o{ BUDGET_VERSIONS : has
    BUDGET_VERSIONS ||--o{ BUDGETS : contains
    OPD ||--o{ BUDGETS : owns
    BUDGETS ||--o{ BUDGET_DETAILS : has
    ACCOUNT_CODES ||--o{ BUDGET_DETAILS : classifies
    PROGRAMS ||--o{ ACTIVITIES : contains
    ACTIVITIES ||--o{ SUB_ACTIVITIES : contains
    PROGRAMS ||--o{ BUDGET_DETAILS : maps
    ACTIVITIES ||--o{ BUDGET_DETAILS : maps
    SUB_ACTIVITIES ||--o{ BUDGET_DETAILS : maps
    FISCAL_YEARS ||--o{ REALIZATIONS : has
    OPD ||--o{ REALIZATIONS : owns
    REALIZATIONS ||--o{ REALIZATION_DETAILS : has
    ACCOUNT_CODES ||--o{ REALIZATION_DETAILS : classifies
    BUDGET_DETAILS o|--o{ REALIZATION_DETAILS : optionally_maps
    DATA_SOURCES ||--o{ IMPORT_BATCHES : supplies
    IMPORT_BATCHES ||--o{ IMPORT_ROWS : contains
    IMPORT_BATCHES ||--o{ IMPORT_APPROVALS : reviewed_by
    USERS ||--o{ IMPORT_BATCHES : uploads
    USERS ||--o{ IMPORT_APPROVALS : reviews
    USERS ||--o{ AUDIT_LOGS : performs
    USERS ||--o{ USER_OPD_ACCESS : scoped_to
    OPD ||--o{ USER_OPD_ACCESS : assigned_to
    USERS ||--o{ ROLE_USER : has
    ROLES ||--o{ ROLE_USER : assigned
    ROLES ||--o{ PERMISSION_ROLE : grants
    PERMISSIONS ||--o{ PERMISSION_ROLE : included
    PUBLICATIONS ||--o{ PUBLICATION_ITEMS : snapshots
    PUBLICATIONS ||--o{ PUBLIC_DOCUMENTS : publishes
```

### 10.1 Constraint dan indeks penting

-   `fiscal_years.year` harus unique.
-   `opd.code` harus unique dalam instalasi.
-   `account_codes.code` dan masa berlaku harus divalidasi.
-   `budget_versions` memiliki unique constraint pada kombinasi tahun
    anggaran dan kode versi.
-   `budgets` memiliki unique constraint sesuai kombinasi versi anggaran
    dan OPD.
-   `budget_details` memiliki indeks pada `budget_id`,
    `account_code_id`, dan referensi program/kegiatan/subkegiatan.
-   `realizations` memiliki indeks pada tahun, OPD, dan periode.
-   Kunci duplikasi realisasi harus ditetapkan berdasarkan definisi
    sumber data. Jangan mengasumsikan kombinasi bulan dan rekening
    selalu unik jika sumber dapat mengirim beberapa transaksi.
-   `import_batches.file_hash` dapat dipakai untuk mendeteksi unggahan
    file identik, dikombinasikan dengan tahun, jenis data, sumber, dan
    kebijakan impor.
-   `audit_logs` memiliki indeks pada `user_id`, `entity_type`,
    `entity_id`, dan `created_at`.
-   `publication_items` memiliki indeks pada `publication_id` dan
    `item_type`.

### 10.2 Aturan integritas bisnis

1.  Tahun anggaran realisasi harus sesuai dengan anggaran yang dirujuk.
2.  OPD realisasi harus sesuai dengan OPD anggaran jika realisasi
    dipetakan ke rincian anggaran.
3.  Kode rekening harus valid untuk periode terkait.
4.  Satuan dan mata uang harus konsisten.
5.  Batch impor yang ditolak tidak boleh mem-posting data.
6.  Data yang telah disahkan tidak diubah tanpa proses koreksi.
7.  Pembatalan dan pembalikan harus tercatat.
8.  Snapshot publikasi harus immutable setelah dipublikasikan.
9.  Akses data internal dibatasi oleh role dan cakupan OPD.
10. Kegagalan posting harus melakukan rollback transaksi database secara
    utuh.

------------------------------------------------------------------------

# BAGIAN III --- RANCANGAN API

## 11. Prinsip API

-   Prefix: `/api/v1`.
-   Format request/response: JSON, kecuali unggah/unduh berkas.
-   Autentikasi menggunakan mekanisme session/cookie yang aman untuk
    aplikasi Inertia atau token yang sesuai jika ada klien eksternal.
-   Gunakan Form Request untuk validasi.
-   Gunakan API Resource untuk serialisasi.
-   Gunakan Policy/Gate untuk otorisasi.
-   Jangan mengembalikan model database mentah.
-   Endpoint publik hanya membaca snapshot published.
-   Pagination dibatasi maksimal 100 item per halaman.
-   Sorting harus menggunakan whitelist kolom.

### 11.1 Format respons sukses

``` json
{
  "success": true,
  "message": "Data berhasil diproses",
  "data": {},
  "meta": {
    "timestamp": "2026-12-29T14:00:00+07:00"
  }
}
```

### 11.2 Format respons validasi gagal

``` json
{
  "success": false,
  "message": "Validasi data gagal",
  "errors": {
    "fiscal_year_id": [
      "Tahun anggaran tidak valid."
    ]
  }
}
```

### 11.3 Parameter umum

  Parameter          Fungsi
  ------------------ ---------------------------------
  `page`             Nomor halaman
  `per_page`         Jumlah data, maksimum 100
  `search`           Pencarian
  `fiscal_year`      Filter tahun anggaran
  `opd_id`           Filter OPD
  `start_date`       Tanggal awal
  `end_date`         Tanggal akhir
  `sort_by`          Kolom pengurutan yang diizinkan
  `sort_direction`   `asc` atau `desc`

## 12. Kelompok Endpoint

### 12.1 Autentikasi

  Method   Endpoint                  Fungsi
  -------- ------------------------- -------------------------------
  POST     `/auth/login`             Login
  POST     `/auth/logout`            Logout
  GET      `/auth/me`                Profil dan hak akses pengguna
  POST     `/auth/forgot-password`   Meminta reset password
  POST     `/auth/reset-password`    Reset password

### 12.2 Master data

  Method     Endpoint                Fungsi
  ---------- ----------------------- ------------------------------
  GET/POST   `/fiscal-years`         Daftar/tambah tahun anggaran
  GET/PUT    `/fiscal-years/{id}`    Detail/ubah tahun
  GET/POST   `/opd`                  Daftar/tambah OPD
  GET/PUT    `/opd/{id}`             Detail/ubah OPD
  GET/POST   `/account-codes`        Daftar/tambah kode rekening
  GET/PUT    `/account-codes/{id}`   Detail/ubah rekening
  GET/POST   `/programs`             Daftar/tambah program
  GET/POST   `/activities`           Daftar/tambah kegiatan
  GET/POST   `/sub-activities`       Daftar/tambah subkegiatan

### 12.3 Anggaran

  Method   Endpoint                  Fungsi
  -------- ------------------------- --------------------
  GET      `/budgets`                Daftar anggaran
  POST     `/budgets`                Membuat anggaran
  GET      `/budgets/{id}`           Detail anggaran
  PUT      `/budgets/{id}`           Mengubah draft
  POST     `/budgets/{id}/submit`    Mengajukan
  POST     `/budgets/{id}/approve`   Menyetujui
  GET      `/budgets/summary`        Ringkasan anggaran
  GET      `/budgets/comparison`     Perbandingan versi

### 12.4 Realisasi

  Method     Endpoint                           Fungsi
  ---------- ---------------------------------- -------------------------
  GET/POST   `/realizations`                    Daftar/tambah realisasi
  GET        `/realizations/{id}`               Detail realisasi
  GET        `/realizations/summary`            Ringkasan
  GET        `/realizations/monthly`            Tren bulanan
  GET        `/realizations/by-opd`             Realisasi per OPD
  GET        `/realizations/by-account`         Realisasi per rekening
  POST       `/realizations/{id}/corrections`   Mengajukan koreksi

### 12.5 Pendapatan, belanja, pembiayaan

  Method   Endpoint                   Fungsi
  -------- -------------------------- ----------------------
  GET      `/revenues/targets`        Target pendapatan
  GET      `/revenues/realizations`   Realisasi pendapatan
  GET      `/revenues/summary`        Ringkasan pendapatan
  GET      `/expenditures/summary`    Ringkasan belanja
  GET      `/expenditures/by-opd`     Belanja per OPD
  GET      `/financing/summary`       Ringkasan pembiayaan

### 12.6 Dashboard internal

  Method   Endpoint                         Fungsi
  -------- -------------------------------- --------------------------
  GET      `/dashboard/overview`            KPI utama
  GET      `/dashboard/revenue`             Grafik pendapatan
  GET      `/dashboard/expenditure`         Grafik belanja
  GET      `/dashboard/realization-trend`   Tren realisasi
  GET      `/dashboard/opd-performance`     Kinerja OPD
  GET      `/dashboard/comparison`          Perbandingan tahun/versi

### 12.7 Impor

  Method   Endpoint                   Fungsi
  -------- -------------------------- -----------------------
  GET      `/imports/templates`       Daftar template
  POST     `/imports/upload`          Unggah berkas
  GET      `/imports/{id}`            Detail batch
  POST     `/imports/{id}/mapping`    Simpan pemetaan kolom
  POST     `/imports/{id}/validate`   Jalankan validasi
  GET      `/imports/{id}/preview`    Pratinjau
  POST     `/imports/{id}/submit`     Ajukan batch
  POST     `/imports/{id}/approve`    Setujui batch
  POST     `/imports/{id}/reject`     Tolak batch
  GET      `/imports/{id}/errors`     Daftar kesalahan
  GET      `/imports/history`         Riwayat impor

### 12.8 Publik

  Method   Endpoint                          Fungsi
  -------- --------------------------------- ------------------------
  GET      `/public/overview`                Ringkasan publik
  GET      `/public/revenue`                 Pendapatan publik
  GET      `/public/expenditure`             Belanja publik
  GET      `/public/realization`             Realisasi publik
  GET      `/public/opd`                     Ringkasan OPD publik
  GET      `/public/reports`                 Dokumen/laporan publik
  GET      `/public/reports/{id}/download`   Unduh dokumen publik

## 13. Contoh Kontrak API

### 13.1 Dashboard overview

`GET /api/v1/dashboard/overview?fiscal_year=2026`

Contoh data berikut adalah simulasi:

``` json
{
  "success": true,
  "message": "Ringkasan dashboard berhasil diambil",
  "data": {
    "fiscal_year": 2026,
    "budget_total": "2450000000000.00",
    "realization_total": "1620000000000.00",
    "remaining_budget": "830000000000.00",
    "realization_percentage": 66.12,
    "revenue_target": "1900000000000.00",
    "revenue_realization": "1450000000000.00",
    "revenue_percentage": 76.32,
    "data_status": "SIMULATED",
    "last_updated_at": "2026-12-29T10:00:00+07:00"
  }
}
```

### 13.2 Unggah impor

`POST /api/v1/imports/upload`

Content-Type: `multipart/form-data`

Field: - `file`: berkas `.xlsx`, `.xls`, atau `.csv` sesuai dukungan
implementasi. - `data_type`: jenis data. - `fiscal_year_id`: tahun
anggaran. - `source_id`: sumber data.

Respons awal berisi `import_batch_id`, status, nama file, dan jumlah
baris jika telah berhasil diparsing.

### 13.3 Validasi impor

`POST /api/v1/imports/{id}/validate`

Respons minimal: - jumlah baris total, - jumlah valid, - jumlah
warning, - jumlah error, - status validasi, - waktu validasi.

### 13.4 Persetujuan impor

`POST /api/v1/imports/{id}/approve`

Hanya verifikator dengan permission yang sesuai dapat menyetujui.
Posting data ke tabel inti harus dijalankan dalam transaksi database dan
aman terhadap pengiriman request berulang.

## 14. Keamanan API

1.  Terapkan rate limiting pada login dan endpoint sensitif.
2.  Validasi semua input di server.
3.  Gunakan CSRF protection untuk alur session berbasis cookie.
4.  Batasi tipe dan ukuran berkas impor.
5.  Simpan file impor di private storage.
6.  Periksa akses objek untuk mencegah IDOR.
7.  Terapkan scope OPD pada query, bukan hanya pada tampilan.
8.  Gunakan transaksi database pada proses posting.
9.  Catat aktivitas persetujuan, koreksi, publikasi, dan perubahan hak
    akses.
10. Jangan memasukkan password, token, atau data rahasia ke log.
11. Endpoint publik hanya membaca data snapshot yang telah diterbitkan.
12. Terapkan header keamanan dan konfigurasi HTTPS pada production.

------------------------------------------------------------------------

# BAGIAN IV --- ARSITEKTUR DAN STRUKTUR IMPLEMENTASI

## 15. Arsitektur Aplikasi

### 15.1 Pola arsitektur

Gunakan **Modular Monolith**. Modul berada dalam satu aplikasi Laravel
dan satu deployment awal, tetapi batas domain dan tanggung jawab kode
dipisahkan dengan jelas.

Alasan: - Lebih sederhana untuk tim pengembangan kecil. - Lebih mudah
dideploy dan dipelihara daripada microservices. - Dapat dikembangkan
bertahap. - Batas modul memudahkan ekstraksi layanan jika kebutuhan masa
depan benar-benar mengharuskan.

### 15.2 Modul domain

1.  Master
2.  Organization
3.  Budget
4.  Realization
5.  Revenue
6.  Expenditure
7.  Financing
8.  Import
9.  Analytics
10. Reporting
11. Publication
12. Audit
13. Identity and Access

### 15.3 Alur data tingkat tinggi

``` mermaid
flowchart TD
    A[Excel / CSV] --> B[Import Engine]
    B --> C[Parsing dan Mapping]
    C --> D[Staging Database]
    D --> E[Validation dan Duplicate Check]
    E --> F{Review dan Approval}
    F -->|Rejected| G[Error Report dan Revisi]
    F -->|Approved| H[Operational Database]
    H --> I[Analytics / Materialized Views]
    I --> J[Internal Dashboard]
    I --> K[Publication Snapshot]
    K --> L[Public Dashboard]
```

## 16. Struktur Direktori yang Disarankan

``` text
gurindam-keu/
├── app/
│   ├── Domain/
│   │   ├── Master/
│   │   ├── Organization/
│   │   ├── Budget/
│   │   ├── Realization/
│   │   ├── Revenue/
│   │   ├── Expenditure/
│   │   ├── Financing/
│   │   ├── Import/
│   │   ├── Analytics/
│   │   ├── Reporting/
│   │   ├── Publication/
│   │   └── Audit/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/
│   │   │   ├── Public/
│   │   │   └── Api/
│   │   ├── Requests/
│   │   └── Middleware/
│   ├── Jobs/
│   ├── Policies/
│   └── Providers/
├── resources/
│   ├── js/
│   │   ├── Components/
│   │   │   ├── Charts/
│   │   │   ├── Tables/
│   │   │   ├── Filters/
│   │   │   ├── KPI/
│   │   │   └── Forms/
│   │   ├── Layouts/
│   │   │   ├── AdminLayout.vue
│   │   │   └── PublicLayout.vue
│   │   ├── Pages/
│   │   │   ├── Admin/
│   │   │   └── Public/
│   │   ├── Composables/
│   │   ├── Stores/
│   │   ├── Types/
│   │   └── Utils/
│   └── css/
├── database/
│   ├── migrations/
│   ├── seeders/
│   └── factories/
├── routes/
│   ├── web.php
│   ├── admin.php
│   ├── public.php
│   └── api.php
├── tests/
│   ├── Unit/
│   ├── Feature/
│   └── Integration/
├── docs/
│   ├── architecture/
│   ├── database/
│   ├── api/
│   └── user-guide/
├── docker/
├── docker-compose.yml
├── composer.json
└── package.json
```

Struktur ini merupakan panduan organisasi kode. Laravel route, provider,
dan konfigurasi aktual harus mengikuti versi framework yang dipilih.

## 17. Rancangan UI/UX

### 17.1 Arah visual

Tema: **Government Financial Intelligence Dashboard**

Palet awal: - Navy: `#142D4E` - Blue: `#2563EB` - Green: `#16A34A` -
Gold: `#D99A22` - Background: `#F4F6FA`

Tipografi: Inter atau font sans-serif modern yang setara.

### 17.2 Navigasi internal

-   Dashboard
-   Keuangan Daerah
    -   APBD
    -   Pendapatan
    -   Belanja
    -   Pembiayaan
    -   Realisasi
-   Organisasi
    -   OPD
    -   Program
    -   Kegiatan
    -   Subkegiatan
-   Data Management
    -   Import
    -   Validasi
    -   Integrasi
    -   Riwayat Data
-   Analitik
    -   Tren
    -   Deviasi
    -   Perbandingan
    -   Kinerja OPD
-   Laporan
-   Publikasi
-   Administrasi
    -   Pengguna
    -   Role
    -   Permission
    -   Audit
    -   Pengaturan

### 17.3 Dashboard internal

Komponen utama: 1. Header identitas aplikasi dan pengguna. 2. Filter
tahun anggaran, periode, dan OPD. 3. Kartu KPI APBD, realisasi, sisa
anggaran, dan persentase. 4. Grafik pendapatan dan belanja. 5. Tren
realisasi bulanan. 6. Komposisi belanja. 7. Peringkat atau ringkasan
kinerja OPD. 8. Tabel data rinci. 9. Waktu pembaruan dan sumber data.

### 17.4 Dashboard publik

Komponen utama: 1. Identitas pemerintah daerah. 2. Ringkasan APBD. 3.
KPI pendapatan dan belanja. 4. Grafik realisasi. 5. Ringkasan OPD. 6.
Dokumen publik. 7. Keterangan sumber, periode, dan metodologi. 8. Label
status/periode pembaruan.

## 18. Strategi Data Dummy

Data awal untuk pengembangan dan pengujian:

  Entitas                     Jumlah simulasi
  ------------------------- -----------------
  Pemerintah daerah                         1
  Tahun anggaran                            3
  OPD                                      30
  Kode rekening                           300
  Program                                  60
  Kegiatan                                120
  Subkegiatan                             240
  Versi anggaran                            6
  Rincian anggaran                      3.000
  Baris realisasi bulanan              10.000
  Pengguna                                 20
  Role                                      8

Data tersebut hanya untuk pengembangan. Nama OPD, nilai anggaran,
transaksi, dan indikator harus diberi penanda simulasi. Jangan
mencampurkan data simulasi dengan data resmi.

------------------------------------------------------------------------

# BAGIAN V --- RENCANA IMPLEMENTASI TEKNIS

## 19. Tahapan Implementasi

Estimasi awal: 18--20 minggu. Estimasi ini bergantung pada jumlah
pengembang, kualitas data sumber, dan kompleksitas proses persetujuan.

  -----------------------------------------------------------------------
  Fase                    Estimasi                Hasil
  ----------------------- ----------------------- -----------------------
  1\. Foundation          Minggu 1--2             Project setup,
                                                  autentikasi, layout,
                                                  konfigurasi

  2\. Master Data         Minggu 3--4             Master OPD, rekening,
                                                  program, kegiatan

  3\. Core Finance        Minggu 5--7             Anggaran, versi,
                                                  realisasi, pendapatan,
                                                  belanja, pembiayaan

  4\. Import Engine       Minggu 8--10            Upload, mapping,
                                                  staging, validasi,
                                                  approval

  5\. Analytics           Minggu 11--13           Dashboard, grafik,
                                                  agregasi, cache

  6\. Public Portal       Minggu 14--15           Snapshot dan publikasi

  7\. Reporting & Audit   Minggu 16--17           Laporan dan audit trail

  8\. Stabilization       Minggu 18--20           Pengujian, keamanan,
                                                  performa, deployment
  -----------------------------------------------------------------------

### 19.1 Fase 1 --- Foundation

-   Buat repository dan project Laravel.
-   Tentukan versi PHP, Laravel, Node, dan paket frontend berdasarkan
    matriks kompatibilitas resmi pada saat implementasi.
-   Konfigurasi PostgreSQL dan Redis.
-   Integrasikan Vue 3, Inertia.js, dan Tailwind CSS.
-   Implementasikan autentikasi.
-   Implementasikan role, permission, dan scope OPD.
-   Buat AdminLayout dan PublicLayout.
-   Siapkan CI dasar, formatter, static analysis, dan test runner.

**Definition of Done:** - Aplikasi dapat dijalankan lokal. -
Login/logout berjalan. - Role dan permission diuji. - Layout internal
dan publik tersedia. - Konfigurasi environment tidak menyimpan secret ke
repository.

### 19.2 Fase 2 --- Master Data

-   Migration master data.
-   Seeder tahun anggaran.
-   CRUD OPD.
-   CRUD kode rekening.
-   CRUD program, kegiatan, subkegiatan.
-   Validasi kode unik dan periode berlaku.
-   Audit untuk perubahan master penting.

### 19.3 Fase 3 --- Core Finance

-   Model versi anggaran.
-   Pengelolaan header dan rincian anggaran.
-   Alur submit/approve.
-   Realisasi per periode.
-   Ringkasan pendapatan, belanja, dan pembiayaan.
-   Perbandingan anggaran dengan realisasi.
-   Koreksi dengan audit trail.

### 19.4 Fase 4 --- Import Engine

-   Template Excel/CSV.
-   Upload ke private storage.
-   Parsing melalui background job bila ukuran file besar.
-   Pemetaan kolom.
-   Staging rows.
-   Validasi dan normalisasi.
-   Duplicate detection.
-   Pratinjau dan error report.
-   Approval/rejection.
-   Posting atomik ke tabel inti.

### 19.5 Fase 5 --- Analytics

-   Query agregasi.
-   Materialized view bila diperlukan.
-   Strategi refresh.
-   Redis cache.
-   Apache ECharts.
-   Filter lintas dashboard.
-   Pengujian performa.

### 19.6 Fase 6 --- Public Portal

-   Workflow publikasi.
-   Snapshot data.
-   Approval publikasi.
-   Endpoint publik.
-   Dokumen publik.
-   Pemeriksaan kebocoran data internal.

### 19.7 Fase 7 --- Reporting dan Audit

-   Laporan APBD.
-   Laporan realisasi.
-   Laporan per OPD.
-   Ekspor sesuai hak akses.
-   Audit log.
-   Filter dan pencarian riwayat aktivitas.

### 19.8 Fase 8 --- Stabilization

-   Pengujian regresi.
-   Pengujian otorisasi.
-   Pengujian import dengan file besar.
-   Pengujian beban dashboard.
-   Pemeriksaan keamanan.
-   Backup dan restore.
-   Deployment staging dan production.
-   Dokumentasi operasional.

## 20. Strategi Pengujian

  Area            Pengujian
  --------------- ---------------------------------------------------------
  Unit            Rumus persentase, agregasi, pembulatan, validasi domain
  Feature         CRUD anggaran dan realisasi
  API             Kontrak respons, validasi, pagination
  Authorization   Role dan isolasi cakupan OPD
  Import          File valid, invalid, duplikat, file rusak
  Integrity       Tidak ada posting ganda dan relasi tidak valid
  Publication     Draft tidak tampil di publik
  Snapshot        Data publikasi tidak berubah tanpa versi baru
  Performance     Query dashboard dan endpoint agregasi
  Recovery        Backup dan pemulihan database/file

### 20.1 Skenario uji kritis

1.  Operator OPD A tidak dapat membaca data privat OPD B.
2.  Operator tanpa permission approval tidak dapat menyetujui batch.
3.  Batch dengan error kritis tidak dapat diposting.
4.  Request approval yang dikirim ulang tidak menggandakan data.
5.  Data draft tidak muncul pada endpoint publik.
6.  Snapshot publikasi lama tetap konsisten setelah data operasional
    diperbarui.
7.  Nilai uang besar tidak mengalami kehilangan presisi.
8.  Rollback terjadi jika proses posting gagal di tengah transaksi.

## 21. Deployment dan Operasional

### 21.1 Komponen production

-   Nginx + HTTPS.
-   Laravel application.
-   PostgreSQL.
-   Redis.
-   Queue worker.
-   Scheduler.
-   Private file storage.
-   Public storage terkontrol untuk dokumen terbit.
-   Monitoring aplikasi dan server.
-   Centralized log bila tersedia.

### 21.2 Environment

  Environment   Tujuan
  ------------- ------------------------------
  Local         Pengembangan
  Staging       Uji integrasi dan penerimaan
  Production    Operasional

### 21.3 Backup

-   Backup database terjadwal.
-   Backup file impor dan dokumen.
-   Enkripsi backup.
-   Simpan salinan di lokasi terpisah.
-   Tetapkan kebijakan retensi.
-   Uji restore berkala.
-   Dokumentasikan RPO dan RTO bersama pemilik sistem.

### 21.4 Keamanan operasional

-   Secret hanya melalui environment/secret manager.
-   Batasi akses SSH dan database.
-   Update dependency secara terencana.
-   Terapkan least privilege.
-   Pisahkan storage privat dan publik.
-   Monitor kegagalan login, queue, dan proses impor.
-   Jangan menampilkan stack trace pada production.

## 22. Risiko dan Mitigasi

  -----------------------------------------------------------------------
  Risiko                  Dampak                  Mitigasi
  ----------------------- ----------------------- -----------------------
  Format file sumber      Impor gagal             Template, mapping,
  berubah                                         versioning format,
                                                  validasi

  Data sumber tidak       Dashboard keliru        Aturan validasi dan
  konsisten                                       rekonsiliasi

  Duplikasi impor         Nilai terhitung ganda   Hash, business key,
                                                  idempotency

  Hak akses salah         Kebocoran data          Policy, scope OPD,
                                                  automated tests

  Query dashboard berat   UI lambat               Indeks, cache, agregasi

  Snapshot publik tidak   Informasi publik keliru Snapshot immutable dan
  konsisten                                       approval

  Data dummy tercampur    Risiko informasi salah  Penanda SIMULASI,
  data resmi                                      environment terpisah

  Perubahan sistem sumber Mapping rusak           Versi template dan
                                                  proses perubahan
                                                  terkontrol
  -----------------------------------------------------------------------

## 23. Definition of Done

Sebuah modul dianggap selesai apabila:

-   Migration dan constraint tersedia.
-   Model dan relasi benar.
-   Validasi backend tersedia.
-   Policy/authorization tersedia.
-   UI memiliki loading, empty, success, dan error states.
-   Unit/feature test relevan lulus.
-   Operasi sensitif memiliki audit log.
-   Dokumentasi penggunaan dan teknis diperbarui.
-   Tidak ada kebocoran data dummy ke production.
-   Tidak ada data publik yang berasal dari status selain published.

## 24. Keputusan yang Harus Divalidasi Sebelum Implementasi Produksi

Baseline proyek sudah ditetapkan, tetapi beberapa detail bisnis perlu
disepakati dengan pemilik data sebelum migrasi final:

1.  Struktur klasifikasi rekening dan versi referensi yang digunakan.
2.  Definisi data sumber resmi untuk APBD, perubahan APBD, dan
    realisasi.
3.  Granularitas realisasi: transaksi, harian, atau agregat bulanan.
4.  Kunci bisnis untuk deteksi duplikasi realisasi.
5.  Workflow persetujuan anggaran dan impor yang berlaku.
6.  Definisi indikator kinerja OPD.
7.  Struktur template Excel/CSV aktual.
8.  Data dan dokumen apa yang boleh dipublikasikan.
9.  Kebijakan retensi data dan dokumen.
10. Target kapasitas pengguna, ukuran file, dan volume data.

Keputusan tersebut tidak mengubah baseline arsitektur, tetapi menentukan
detail skema, validasi, dan workflow final.

------------------------------------------------------------------------

## 25. Rekomendasi Urutan Pengerjaan Berikutnya

Mulai dari **Milestone 1 --- Project Foundation**:

1.  Validasi versi runtime dan dependency yang kompatibel.
2.  Buat project Laravel.
3.  Konfigurasi PostgreSQL dan Redis.
4.  Pasang Vue 3, Inertia.js, dan Tailwind CSS.
5.  Siapkan autentikasi.
6.  Implementasikan RBAC dan scope OPD.
7.  Buat layout internal dan publik.
8.  Siapkan test suite dan struktur modul.
9.  Buat dokumentasi setup developer.

Setelah foundation lulus pengujian, lanjutkan ke migration dan master
data. Hindari membangun seluruh dashboard dengan data dummy hardcoded
sebelum model data dan aturan bisnis inti tersedia.

------------------------------------------------------------------------

**Akhir dokumen --- GURINDAM-KEU SRS & Technical Blueprint v1.0**
