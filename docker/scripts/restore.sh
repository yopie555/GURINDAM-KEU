#!/usr/bin/env bash
set -euo pipefail

if [ "$#" -lt 1 ]; then
    echo "Usage: $0 <path-to-db.dump> [path-to-storage.tar.gz]"
    exit 1
fi

DB_DUMP="$1"
STORAGE_ARCHIVE="${2:-}"

echo "[GURINDAM-KEU] Restoring PostgreSQL database from ${DB_DUMP}..."
cat "$DB_DUMP" | docker exec -i gurindam_postgres pg_restore -U "${DB_USERNAME:-gurindam}" -d "${DB_DATABASE:-gurindam_keu}" --clean --if-exists

if [ -n "$STORAGE_ARCHIVE" ]; then
    echo "[GURINDAM-KEU] Restoring storage from ${STORAGE_ARCHIVE}..."
    tar -xzf "$STORAGE_ARCHIVE"
fi

echo "[GURINDAM-KEU] Restore completed."
