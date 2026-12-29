# Referensi API `/api/v1`

Seluruh endpoint mengembalikan format JSON terstandar (`success`, `message`, `data`, `meta.timestamp` dengan zona waktu `Asia/Jakarta`).

## Kelompok Endpoint
- **Publik (tanpa login, hanya snapshot `PUBLISHED`)**: `GET /api/v1/public/{overview|revenue|expenditure|realization|opd|reports}`, `GET /api/v1/public/reports/{id}/download`
- **Autentikasi**: `POST /api/v1/auth/{login|logout|forgot-password|reset-password}`, `GET /api/v1/auth/me`
- **Master Data**: `/api/v1/{region|data-sources|fiscal-years|opd|account-codes|programs|activities|sub-activities}`
- **Anggaran**: `/api/v1/budgets`, `/api/v1/budgets/{id}/{submit|approve}`, `/api/v1/budgets/{summary|comparison}`, `/api/v1/budget-versions`
- **Realisasi**: `/api/v1/realizations`, `/api/v1/realizations/{summary|monthly|by-opd|by-account}`, `/api/v1/realizations/{id}/corrections`, `/api/v1/realization-corrections/{id}/review`
- **Pendapatan, Belanja, Pembiayaan**: `/api/v1/revenues/{targets|realizations|summary}`, `/api/v1/expenditures/{summary|by-opd}`, `/api/v1/financing/summary`
- **Dashboard & Analitik**: `/api/v1/dashboard/{overview|revenue|expenditure|realization-trend|opd-performance|comparison}`, `POST /api/v1/dashboard/refresh`
- **Import Engine**: `/api/v1/imports/{templates|upload|history}`, `/api/v1/imports/{id}/{mapping|validate|preview|submit|approve|reject|errors|errors/download}`
- **Publikasi & Laporan & Audit**: `/api/v1/publications/*`, `/api/v1/reports/{type}`, `/api/v1/reports/{type}/export`, `/api/v1/audit-logs`, `/api/v1/{users|roles|permissions|settings}`
