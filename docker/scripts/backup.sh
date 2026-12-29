#!/usr/bin/env bash
set -euo pipefail

BACKUP_DIR="${BACKUP_DIR:-./storage/backups}"
TIMESTAMP="$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BACKUP_DIR"

echo "[GURINDAM-KEU] Creating PostgreSQL backup..."
docker exec gurindam_postgres pg_dump -U "${DB_USERNAME:-gurindam}" -Fc "${DB_DATABASE:-gurindam_keu}" > "${BACKUP_DIR}/db_${TIMESTAMP}.dump"

echo "[GURINDAM-KEU] Archiving private & public storage..."
tar -czf "${BACKUP_DIR}/storage_${TIMESTAMP}.tar.gz" storage/app/private storage/app/public

echo "[GURINDAM-KEU] Backup completed in ${BACKUP_DIR}/"
ls -lh "${BACKUP_DIR}/"*_"${TIMESTAMP}"*
