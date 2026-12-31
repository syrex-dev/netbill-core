# Panduan Deploy Produksi (Ubuntu VPS)

Panduan ini mengikuti arsitektur produksi pada [prd.md](../prd.md): **Ubuntu VPS + Nginx + PHP 8.5-FPM + PostgreSQL + Supervisor + Cron + Certbot SSL + WAHA (Docker)**.

## 1. Persiapan Server

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y nginx postgresql postgresql-contrib supervisor git unzip curl cron certbot python3-certbot-nginx
```

Pasang PHP 8.5 (via PPA `ondrej/php`) beserta ekstensi wajib:

```bash
sudo apt install -y php8.5-fpm php8.5-cli php8.5-pgsql php8.5-mbstring php8.5-xml \
  php8.5-curl php8.5-zip php8.5-gd php8.5-intl php8.5-bcmath php8.5-sockets php8.5-exif
```

## 2. Deploy Kode & Konfigurasi `.env`

```bash
cd /var/www
sudo git clone <URL_REPO_ANDA> tantricell
sudo chown -R www-data:www-data /var/www/tantricell
cd /var/www/tantricell

sudo -u www-data composer install --no-dev --optimize-autoloader
sudo -u www-data cp .env.example .env
sudo -u www-data php artisan key:generate
```

Edit `/var/www/tantricell/.env`:
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://domain-anda.com`
- `APP_TIMEZONE=Asia/Jakarta`
- `DB_CONNECTION=pgsql`, `DB_HOST=127.0.0.1`, `DB_PORT=5432`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- `OWNER_EMAIL`, `OWNER_PASSWORD` (password kuat!)
- `WAHA_DRIVER=waha`, `WAHA_BASE_URL=http://127.0.0.1:3000`, `WAHA_API_KEY` (acak panjang), `WAHA_WEBHOOK_SECRET` (acak panjang)
- `MIKROTIK_SIMULATION_MODE=true` *(biarkan `true` sampai Anda selesai menguji koneksi & profil isolir MikroTik)*

Jalankan migrasi, seeder, dan cache:

```bash
sudo -u www-data php artisan migrate --force --seed
sudo -u www-data php artisan config:cache
sudo -u www-data php artisan route:cache
sudo -u www-data php artisan view:cache
```

## 3. Konfigurasi Nginx & SSL

Buat `/etc/nginx/sites-available/tantricell`:

```nginx
server {
    listen 80;
    server_name domain-anda.com;
    root /var/www/tantricell/public;

    index index.php;
    client_max_body_size 10M;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php8.5-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Aktifkan situs dan pasang SSL:

```bash
sudo ln -s /etc/nginx/sites-available/tantricell /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d domain-anda.com
```

## 4. Supervisor (Laravel Queue Worker)

Buat `/etc/supervisor/conf.d/tantricell-worker.conf`:

```ini
[program:tantricell-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/tantricell/artisan queue:work database --sleep=3 --tries=2 --max-time=3600
autostart=true
autorestart=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/tantricell/storage/logs/worker.log
stopwaitsecs=300
```

Aktifkan:

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start tantricell-worker:*
```

## 5. Cron Scheduler & Backup Harian (14 Hari)

Tambahkan ke crontab (`sudo crontab -u www-data -e`):

```cron
* * * * * cd /var/www/tantricell && php artisan schedule:run >> /dev/null 2>&1
```

Tambahkan cron backup database harian pukul `02:00` WIB (`sudo crontab -e`):

```bash
sudo chmod +x /var/www/tantricell/scripts/backup-db.sh
```

```cron
0 2 * * * /var/www/tantricell/scripts/backup-db.sh >> /var/log/tantricell-backup.log 2>&1
```

### Prosedur Pemulihan (Restore) Database

1. Hentikan queue worker sementara:
   ```bash
   sudo supervisorctl stop tantricell-worker:*
   ```
2. Pilih file backup di `/var/backups/tantricell/` lalu pulihkan:
   ```bash
   gunzip -c /var/backups/tantricell/tantricell-YYYYMMDD-HHMMSS.sql.gz | \
     sudo -u postgres psql -d tantricell
   ```
3. Jalankan ulang queue worker:
   ```bash
   sudo supervisorctl start tantricell-worker:*
   ```

## 6. Menjalankan WAHA (Docker — Tidak Terbuka ke Publik)

File `docker-compose.waha.yml` mengikat port hanya ke `127.0.0.1:3000`. Jangan membuka port `3000` di firewall (`ufw`).

```bash
cd /var/www/tantricell
docker compose -f docker-compose.waha.yml up -d
```

Set `WHATSAPP_HOOK_URL` agar mengarah ke `https://domain-anda.com/api/webhooks/waha` (atau endpoint internal reverse proxy) beserta header `X-Webhook-Secret` sesuai `.env`.
