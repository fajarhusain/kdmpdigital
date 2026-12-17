# DEPLOYMENT — KDMP DIGITAL

> Deployment produksi, perubahan DNS, atau penghapusan data hanya dengan persetujuan
> eksplisit pemilik sistem. Produksi hanya setelah UAT.

## 0. Platform: mengapa BUKAN Vercel
Vercel tidak menjalankan PHP/Laravel secara native dan tidak menyediakan:
- proses PHP-FPM/Nginx jangka panjang,
- queue worker + scheduler untuk OCR dan backup,
- disk privat persisten untuk KTP/KK/bukti transaksi,
- binary Tesseract lokal untuk OCR.

Memaksakan Laravel ke Vercel akan menghasilkan aplikasi yang tidak berfungsi
(dokumen hilang saat cold start, OCR/queue tidak jalan, sesi/DB tidak stabil).
Gunakan Docker di VPS (panduan di bawah) atau PaaS yang mendukung Docker
(Render/Railway/Fly.io) dengan MySQL terkelola.

## 0.1 GitHub
Repositori ini belum memiliki remote. Untuk mengunggah:
```bash
git remote add origin git@github.com:<akun>/<repo>.git
git branch -M main
git push -u origin main
```
CI di `.github/workflows/ci.yml` menjalankan tes SQLite + MySQL, build aset, Pint,
dan build image Docker pada setiap push/PR. Kredensial/URL repo harus diberikan
pemilik (tidak ada token/SSH GitHub di lingkungan kerja ini).

Target: https://kdmp-mangunrekso.id — server Linux (Ubuntu 24.04 LTS disarankan).

## 1. Paket server
Nginx, PHP-FPM ≥ 8.2 (ekstensi: bcmath, intl, mbstring, mysql, xml, zip, gd, curl),
MySQL 8 / MariaDB ≥ 10.6, Composer, Node (untuk build aset), Supervisor, Certbot.

## 1b. Docker (disarankan)
```bash
cp .env.production.example .env
# isi: APP_KEY (php artisan key:generate), DB_PASSWORD, DB_ROOT_PASSWORD,
#      KDMP_IDENTITY_HMAC_KEY (php artisan kdmp:identity-key), MAIL_*
docker compose -f docker-compose.prod.yml up -d --build
docker compose -f docker-compose.prod.yml exec app php artisan kdmp:create-super-admin
```

Container `app` menjalankan Nginx + PHP-FPM (port 8080), `queue` menjalankan
`queue:work` (OCR/backup), `scheduler` menjalankan `schedule:work` (backup harian 02:15).
Migrasi otomatis (`AUTO_MIGRATE=1`) berjalan saat app start.
Volume `appstorage` menyimpan dokumen privat + backup; volume `dbdata` menyimpan MySQL.

Letakkan TLS di reverse proxy host (Caddy/Nginx) ke `127.0.0.1:8080` dan set
`TRUSTED_PROXIES` ke IP proxy (mis. `TRUSTED_PROXIES=*` untuk proxy internal),
`APP_URL=https://...`, serta `SESSION_SECURE_COOKIE=true`.

Pembaruan:
```bash
git pull
docker compose -f docker-compose.prod.yml up -d --build
docker compose -f docker-compose.prod.yml exec app php artisan migrate --force
docker compose -f docker-compose.prod.yml exec app php artisan optimize
docker compose -f docker-compose.prod.yml restart queue scheduler
```

PaaS berbasis Docker (Render/Railway/Fly): gunakan Dockerfile yang sama, MySQL
terkelola, satu service web + satu worker (`php artisan queue:work`) + cron
(`php artisan schedule:run` setiap menit). **Jangan** gunakan runtime statis Vercel.

## 2. Struktur & izin (VPS tanpa Docker)
```bash
sudo mkdir -p /var/www/kdmp && sudo chown deploy:www-data /var/www/kdmp
git clone <repo> /var/www/kdmp/current && cd /var/www/kdmp/current
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.example .env   # isi nilai produksi; JANGAN commit
php artisan key:generate && php artisan kdmp:identity-key
chmod -R 775 storage bootstrap/cache && chgrp -R www-data storage bootstrap/cache
php artisan migrate --force
php artisan db:seed          # referensi (unit usaha, role/permission, CoA, produk LPG awal)
# JANGAN: php artisan db:seed --class=DemoSeeder  (data SIMULASI, khusus demo)
php artisan kdmp:create-super-admin
php artisan config:cache route:cache view:cache
php artisan kdmp:check-environment
```

`.env` produksi minimum: `APP_ENV=production`, `APP_DEBUG=false`,
`APP_URL=https://kdmp-mangunrekso.id`, `DB_CONNECTION=mysql`, `SESSION_SECURE_COOKIE=true`,
`SESSION_ENCRYPT=true`, `QUEUE_CONNECTION=database` (atau redis), `LOG_LEVEL=warning`.

## 3. Nginx (document root = `public`)
```nginx
server {
    listen 80;
    server_name kdmp-mangunrekso.id www.kdmp-mangunrekso.id;
    return 301 https://kdmp-mangunrekso.id$request_uri;
}
server {
    listen 443 ssl http2;
    server_name kdmp-mangunrekso.id;
    root /var/www/kdmp/current/public;
    index index.php;
    client_max_body_size 8M;

    ssl_certificate     /etc/letsencrypt/live/kdmp-mangunrekso.id/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/kdmp-mangunrekso.id/privkey.pem;

    add_header Strict-Transport-Security "max-age=31536000" always;
    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;
    add_header Referrer-Policy "strict-origin-when-cross-origin" always;

    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
    }
    location ~ /\.(?!well-known) { deny all; }
}
```
HTTPS: `sudo certbot --nginx -d kdmp-mangunrekso.id -d www.kdmp-mangunrekso.id`

## 4. Queue worker (Supervisor)
```ini
[program:kdmp-queue]
command=php /var/www/kdmp/current/artisan queue:work --sleep=3 --tries=3 --max-time=3600
user=www-data
autostart=true
autorestart=true
numprocs=1
stdout_logfile=/var/log/kdmp-queue.log
```

## 5. Scheduler (crontab www-data)
```
* * * * * cd /var/www/kdmp/current && php artisan schedule:run >> /dev/null 2>&1
```

## 6. Backup & restore
- Backup terenkripsi bawaan: `php artisan kdmp:backup` (SQLite: salin berkas; MySQL: `mysqldump`).
  Berkas disimpan di `storage/app/private/backups` dan dienkripsi dengan APP_KEY.
  Retensi: `KDMP_BACKUP_RETENTION_DAYS` (default 14 hari).
- Restore (destruktif): `php artisan kdmp:restore backups/<berkas>.enc --force`.
  Hentikan queue worker dan aplikasi sebelum restore; uji restore minimal bulanan.
- Jadwal harian (crontab www-data):
  ```
  15 2 * * * cd /var/www/kdmp/current && php artisan kdmp:backup >> /var/log/kdmp-backup.log 2>&1
  ```
- Dokumen privat: `storage/app/private` dicadangkan terenkripsi terpisah.
- `APP_KEY` dan `KDMP_IDENTITY_HMAC_KEY` dicadangkan terpisah dari backup data —
  tanpa APP_KEY, backup tidak dapat didekripsi.
- **Jangan** menjalankan `DemoSeeder` di produksi (data SIMULASI). Seeder utama aman
  (hanya referensi, tanpa akun/password bawaan).

## 7. Queue & OCR
OCR dokumen dijalankan lewat queue (`ProcessDocumentOcr`). Pastikan Supervisor berjalan.
Default driver `KDMP_OCR_DRIVER=tesseract` dengan binary `tesseract` + bahasa `ind`
terpasang di server, sehingga dokumen tidak dikirim ke pihak ketiga.

## 8. Monitoring
`storage/logs/laravel.log` (rotasi harian, `LOG_CHANNEL=daily`), log Nginx, log queue.
Pastikan log tidak memuat data pribadi.

## 9. Pembaruan
```bash
php artisan down
git pull && composer install --no-dev -o && npm ci && npm run build
php artisan migrate --force && php artisan optimize
php artisan queue:restart && php artisan up
```
