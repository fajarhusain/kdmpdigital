# INSTALLATION — KDMP DIGITAL (MacBook)

## 1. Prasyarat

Pasang Homebrew (https://brew.sh), lalu:

```bash
brew install php composer node mysql
brew services start mysql
php -v        # harus ≥ 8.2
composer -V
node -v       # ≥ 18
```

PHP dari Homebrew sudah menyertakan ekstensi yang dibutuhkan
(bcmath, intl, mbstring, pdo_mysql, pdo_sqlite, gd, zip, openssl, fileinfo).

## 2. Instalasi otomatis (proyek baru)

Ekstrak paket Tahap 1, lalu dari dalam folder paket:

```bash
bash scripts/install.sh ~/Projects/kdmp-digital
```

Skrip ini akan:
1. Membuat proyek Laravel 12 (`composer create-project`). Skrip berhenti jika folder tujuan sudah ada.
2. Menyalin file KDMP. File yang sudah ada dan berbeda **tidak ditimpa**,
   kecuali `User.php`, `DatabaseSeeder.php`, `README.md` (disimpan sebagai `*.orig`).
3. Mendaftarkan `ModuleServiceProvider` dan mengatur zona waktu `Asia/Jakarta` serta bahasa `id`.
4. Membuat `KDMP_IDENTITY_HMAC_KEY` di `.env`.
5. Menjalankan migration + seeder (SQLite), tes, dan pemeriksaan lingkungan.

Untuk proyek Laravel 12 yang sudah ada:
```bash
php scripts/apply-overlay.php . /path/ke/proyek
cd /path/ke/proyek && composer dump-autoload && php artisan kdmp:identity-key
```

## 3. Beralih ke MySQL

```bash
mysql -u root -e "CREATE DATABASE kdmp_mangunrekso CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -e "CREATE USER 'kdmp'@'localhost' IDENTIFIED BY 'GANTI_DENGAN_PASSWORD_KUAT';"
mysql -u root -e "GRANT ALL PRIVILEGES ON kdmp_mangunrekso.* TO 'kdmp'@'localhost';"
```

Ubah `.env`:
```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kdmp_mangunrekso
DB_USERNAME=kdmp
DB_PASSWORD=          # isi sendiri, jangan di-commit
```

```bash
php artisan migrate --seed
php artisan kdmp:check-environment
```

## 4. Variabel `.env` khusus KDMP

| Variabel | Fungsi |
|---|---|
| `APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id` | Regional |
| `KDMP_IDENTITY_HMAC_KEY` | Kunci HMAC NIK/KK — buat dengan `php artisan kdmp:identity-key`, **cadangkan**; jika hilang, duplikasi tidak bisa dicek terhadap data lama |
| `KDMP_DOCUMENT_DISK=local` | Disk privat untuk KTP/KK |
| `KDMP_DOCUMENT_MAX_KB=4096` | Ukuran maksimum unggahan |

`APP_KEY` dan `KDMP_IDENTITY_HMAC_KEY` keduanya wajib dicadangkan dengan aman.
Kehilangan `APP_KEY` = data NIK/KK terenkripsi tidak bisa dibaca.

## 5. Menjalankan

```bash
npm install
composer run dev      # server + queue + vite sekaligus
```
Atau terpisah: `php artisan serve`, `php artisan queue:work`, `npm run dev`,
`php artisan schedule:work`.

## 6. Akun administrator
Dibuat pada Tahap 2 dengan perintah interaktif (tanpa password bawaan).

## 7. Melanjutkan dengan Claude Code
```bash
cd ~/Projects/kdmp-digital && git init && git add . && git commit -m "Tahap 1: fondasi KDMP DIGITAL"
claude    # Claude Code membaca CLAUDE.md otomatis
```
