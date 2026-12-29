# Rancangan Database & Schema PostgreSQL

Database menggunakan 3 schema terpisah pada PostgreSQL 16:
1. `public`: Tabel operasional inti (`users`, `roles`, `permissions`, `regions`, `fiscal_years`, `opd`, `account_codes`, `programs`, `activities`, `sub_activities`, `budget_versions`, `budgets`, `budget_details`, `budget_revisions`, `realizations`, `realization_details`, `realization_corrections`, `revenue_targets`, `revenue_realizations`, `financing_details`, `data_sources`, `import_batches`, `import_approvals`, `publications`, `publication_items`, `public_documents`, `audit_logs`, `system_settings`).
2. `staging`: Tabel sementara impor `staging.import_rows` sebelum validasi dan approval mem-posting data secara transaksional.
3. `analytics`: Materialized Views untuk performa dashboard:
   - `analytics.mv_budget_summary`
   - `analytics.mv_realization_monthly`
   - `analytics.mv_opd_performance`
   - `analytics.mv_revenue_summary`
   - `analytics.mv_expenditure_summary`

## Refresh Materialized Views
Jalankan perintah Artisan:
```bash
php artisan analytics:refresh
```
Atau melalui tombol **Refresh Analitik** pada Dashboard internal.
