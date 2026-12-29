# Arsitektur GURINDAM-KEU

GURINDAM-KEU dibangun menggunakan pola **Modular Monolith** di atas **Laravel 13**, **Vue 3 + Inertia.js + Tailwind CSS v4**, **Apache ECharts**, **PostgreSQL 16**, dan **Redis 7**.

## Batas Domain (`app/Domain/`)
- `Identity`: Peran (`Role`), hak akses (`Permission`), dan cakupan OPD (`user_opd_access`).
- `Master`: Identitas Pemda (`Region`), `FiscalYear`, dan `AccountCode` dengan periode berlaku.
- `Organization`: `Opd`, `Program`, `Activity`, dan `SubActivity`.
- `Budget`: `BudgetVersion`, `Budget`, `BudgetDetail`, `BudgetRevision`.
- `Realization`: `Realization`, `RealizationDetail`, `RealizationCorrection` (koreksi via transaksi pembalik).
- `Revenue` & `Financing`: `RevenueTarget`, `RevenueRealization`, `FinancingDetail`.
- `Import`: `DataSource`, `ImportBatch`, `staging.import_rows`, `ImportApproval`.
- `Analytics`: Layanan agregasi, refresh Materialized View PostgreSQL (`analytics.mv_*`), dan cache Redis.
- `Reporting`: Pembentukan laporan dan ekspor XLSX/CSV.
- `Publication`: Snapshot publikasi immutable (`Publication`, `PublicationItem`, `PublicDocument`).
- `Audit`: Pencatatan jejak aktivitas (`AuditLog`, `AuditLogger`).

## Aturan Non-Fungsional Kunci
- Seluruh kalkulasi uang menggunakan `App\Support\Money` berbasis `bcmath` dan kolom PostgreSQL `NUMERIC(20,2)`.
- Zona waktu standar aplikasi adalah `Asia/Jakarta`.
- Otorisasi ditegakkan di sisi server melalui middleware `permission`, `active`, `Policy`, dan query scope `forUser()`.
