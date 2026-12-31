#!/usr/bin/env bash
set -euo pipefail

# Backup harian PostgreSQL untuk TantriCell RT RW Net
# Simpan 14 hari terakhir (PRD bagian 8).

BACKUP_DIR="${BACKUP_DIR:-/var/backups/tantricell}"
RETENTION_DAYS="${RETENTION_DAYS:-14}"
ENV_FILE="${ENV_FILE:-/var/www/tantricell/.env}"

if [[ ! -f "$ENV_FILE" ]]; then
    echo "File .env tidak ditemukan di $ENV_FILE" >&2
    exit 1
fi

# Baca variabel DB dari .env tanpa mengeksekusi isi file
read_env() {
    grep -E "^${1}=" "$ENV_FILE" | head -n1 | cut -d '=' -f2- | tr -d '"' | tr -d "'"
}

DB_HOST="$(read_env DB_HOST)"
DB_PORT="$(read_env DB_PORT)"
DB_DATABASE="$(read_env DB_DATABASE)"
DB_USERNAME="$(read_env DB_USERNAME)"
DB_PASSWORD="$(read_env DB_PASSWORD)"

mkdir -p "$BACKUP_DIR"
TIMESTAMP="$(date +%Y%m%d-%H%M%S)"
OUT_FILE="${BACKUP_DIR}/${DB_DATABASE}-${TIMESTAMP}.sql.gz"

PGPASSWORD="$DB_PASSWORD" pg_dump \
    -h "${DB_HOST:-127.0.0.1}" \
    -p "${DB_PORT:-5432}" \
    -U "$DB_USERNAME" \
    -d "$DB_DATABASE" \
    --no-owner \
    --no-acl \
    | gzip -9 > "$OUT_FILE"

chmod 600 "$OUT_FILE"

# Hapus backup lebih tua dari 14 hari
find "$BACKUP_DIR" -name "${DB_DATABASE}-*.sql.gz" -type f -mtime +"$RETENTION_DAYS" -delete

echo "Backup selesai: $OUT_FILE"
