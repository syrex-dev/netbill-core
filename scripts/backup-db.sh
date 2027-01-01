#!/usr/bin/env bash
set -euo pipefail

# Backup harian lengkap TantriCell RT RW Net:
# 1. Database PostgreSQL (.sql.gz)
# 2. File unggahan (storage/app/private dan storage/app/public)
# 3. APP_KEY (wajib agar kolom terenkripsi tetap bisa dibaca setelah restore)
# Simpan 14 hari terakhir (PRD bagian 8).

APP_DIR="${APP_DIR:-/var/www/tantricell}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/tantricell}"
RETENTION_DAYS="${RETENTION_DAYS:-14}"
ENV_FILE="${ENV_FILE:-${APP_DIR}/.env}"

if [[ ! -f "$ENV_FILE" ]]; then
    echo "File .env tidak ditemukan di $ENV_FILE" >&2
    exit 1
fi

# Baca variabel dari .env tanpa mengeksekusi isi file
read_env() {
    grep -E "^${1}=" "$ENV_FILE" | head -n1 | cut -d '=' -f2- | tr -d '"' | tr -d "'"
}

DB_HOST="$(read_env DB_HOST)"
DB_PORT="$(read_env DB_PORT)"
DB_DATABASE="$(read_env DB_DATABASE)"
DB_USERNAME="$(read_env DB_USERNAME)"
DB_PASSWORD="$(read_env DB_PASSWORD)"
APP_KEY_VAL="$(read_env APP_KEY)"

if [[ -z "$APP_KEY_VAL" ]]; then
    echo "APP_KEY tidak ditemukan di $ENV_FILE" >&2
    exit 1
fi

mkdir -p "$BACKUP_DIR"
chmod 700 "$BACKUP_DIR"
TIMESTAMP="$(date +%Y%m%d-%H%M%S)"
DB_FILE="${BACKUP_DIR}/${DB_DATABASE}-${TIMESTAMP}.sql.gz"
UPLOADS_FILE="${BACKUP_DIR}/${DB_DATABASE}-${TIMESTAMP}-uploads.tar.gz"
KEY_FILE="${BACKUP_DIR}/${DB_DATABASE}-${TIMESTAMP}-app-key.txt"

# 1. Dump PostgreSQL
PGPASSWORD="$DB_PASSWORD" pg_dump \
    -h "${DB_HOST:-127.0.0.1}" \
    -p "${DB_PORT:-5432}" \
    -U "$DB_USERNAME" \
    -d "$DB_DATABASE" \
    --no-owner \
    --no-acl \
    | gzip -9 > "$DB_FILE"
chmod 600 "$DB_FILE"

# 2. Arsipkan file unggahan (bukti bayar, bukti setoran, QRIS, dll.)
if [[ -d "${APP_DIR}/storage/app" ]]; then
    tar -czf "$UPLOADS_FILE" \
        -C "${APP_DIR}/storage/app" \
        private public 2>/dev/null || \
    tar -czf "$UPLOADS_FILE" -C "${APP_DIR}/storage/app" .
    chmod 600 "$UPLOADS_FILE"
fi

# 3. Simpan salinan APP_KEY (sangat rahasia - simpan juga secara terpisah di password manager)
printf 'APP_KEY=%s\n' "$APP_KEY_VAL" > "$KEY_FILE"
chmod 600 "$KEY_FILE"

# Hapus backup lebih tua dari 14 hari
find "$BACKUP_DIR" -name "${DB_DATABASE}-*.sql.gz" -type f -mtime +"$RETENTION_DAYS" -delete
find "$BACKUP_DIR" -name "${DB_DATABASE}-*-uploads.tar.gz" -type f -mtime +"$RETENTION_DAYS" -delete
find "$BACKUP_DIR" -name "${DB_DATABASE}-*-app-key.txt" -type f -mtime +"$RETENTION_DAYS" -delete

echo "Backup selesai:"
echo "  DB     : $DB_FILE"
echo "  Uploads: $UPLOADS_FILE"
echo "  APP_KEY: $KEY_FILE"
