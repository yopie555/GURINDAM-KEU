# Panduan Setup & Penggunaan GURINDAM-KEU

## 1. Menjalankan Lingkungan Lokal
1. Jalankan PostgreSQL 16 dan Redis 7:
   ```bash
   docker compose up -d
   ```
2. Jalankan migrasi dan seeder simulasi:
   ```bash
   php artisan migrate --seed
   ```
3. Build aset frontend (atau jalankan dev server):
   ```bash
   npm run build
   # atau: npm run dev
   ```
4. Jalankan aplikasi Laravel dan queue worker:
   ```bash
   php artisan serve
   php artisan queue:work
   ```

## 2. Akun Simulasi Default (Password: `Password123!`)
- Super Admin: `superadmin@gurindam.go.id`
- Admin BPKAD: `admin.bpkad@gurindam.go.id`
- Operator BPKAD: `operator.bpkad1@gurindam.go.id`
- Verifikator: `verifikator1@gurindam.go.id`
- Pimpinan: `pimpinan1@gurindam.go.id`
- Operator OPD (cakupan terbatas 1 OPD): `operator.opd1@gurindam.go.id` s.d. `operator.opd9@gurindam.go.id`
- Auditor: `auditor1@gurindam.go.id`

## 3. Pengujian & Backup
- Jalankan seluruh automated test suite: `php artisan test`
- Jalankan backup: `./docker/scripts/backup.sh`
- Jalankan pemulihan: `./docker/scripts/restore.sh <db.dump> [storage.tar.gz]`
