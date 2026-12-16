# DEPLOYMENT — KDMP DIGITAL

> Jangan melakukan deployment produksi, mengubah DNS, atau menghapus data tanpa
> persetujuan eksplisit pemilik sistem. Produksi hanya setelah UAT.

Target: https://kdmp-mangunrekso.id — server Linux (Ubuntu 24.04 LTS disarankan).

## 1. Paket server
Nginx, PHP-FPM ≥ 8.2 (ekstensi: bcmath, intl, mbstring, mysql, xml, zip, gd, curl),
MySQL 8 / MariaDB ≥ 10.6, Composer, Node (untuk build aset), Supervisor, Certbot.

## 2. Struktur & izin
```bash
sudo mkdir -p /var/www/kdmp && sudo chown deploy:www-data /var/www/kdmp
git clone <repo> /var/www/kdmp/current && cd /var/www/kdmp/current
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.example .env   # isi nilai produksi; JANGAN commit
php artisan key:generate && php artisan kdmp:identity-key
chmod -R 775 storage bootstrap/cache && chgrp -R www-data storage bootstrap/cache
php artisan migrate --force --seed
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

## 6. Backup
- Database harian: `mysqldump --single-transaction kdmp_mangunrekso | gzip | openssl enc -aes-256-cbc -pbkdf2 -pass file:/root/.kdmp-backup-pass > /backup/kdmp-$(date +%F).sql.gz.enc`
- Dokumen privat: `storage/app/private` dicadangkan terenkripsi.
- Simpan salinan di luar server; uji restore bulanan.
- `APP_KEY` dan `KDMP_IDENTITY_HMAC_KEY` dicadangkan terpisah dari backup data.

## 7. Monitoring
`storage/logs/laravel.log` (rotasi harian, `LOG_CHANNEL=daily`), log Nginx, log queue.
Pastikan log tidak memuat data pribadi.

## 8. Pembaruan
```bash
php artisan down
git pull && composer install --no-dev -o && npm ci && npm run build
php artisan migrate --force && php artisan optimize
php artisan queue:restart && php artisan up
```
