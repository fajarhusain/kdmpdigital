# KDMP DIGITAL

Sistem Informasi Terintegrasi **Koperasi Desa Merah Putih Mangunrekso**.
Domain target: https://kdmp-mangunrekso.id

> Satu aplikasi, satu database, satu sistem login, banyak modul operasional.

Aplikasi ini adalah sistem administrasi pendukung milik koperasi. Aplikasi ini
**bukan aplikasi resmi pemerintah** dan tidak terintegrasi dengan sistem
pemerintah mana pun (termasuk e-RDKK / i-Pubers) kecuali integrasi tersebut
kelak dibangun di atas akses dan dokumentasi resmi.

## Status

| Tahap | Cakupan | Status |
|---|---|---|
| 1 | Analisis lingkungan, fondasi Laravel, struktur modul, migration inti, dokumentasi | **Selesai & terverifikasi** — 31 tes lulus, migration SQLite + MySQL (lihat TESTING.md) |
| 2 | Autentikasi, role & permission, manajemen pengguna, audit, dashboard | **Selesai & terverifikasi** |
| 3 | Data anggota, keluarga, dokumen, verifikasi | **Selesai & terverifikasi** |
| 4 | Minimarket (supplier, pembelian, persediaan, POS) | **Selesai & terverifikasi** |
| 5 | LPG 3 kg (registrasi, OCR, verifikasi, kuota) | **Selesai & terverifikasi** |
| 6 | LPG 3 kg (distribusi, stok, koreksi) | **Selesai & terverifikasi** |
| 7 | Pupuk bersubsidi (petani, alokasi, penebusan) | **Selesai & terverifikasi** |
| 8 | Portal masyarakat | **Selesai & terverifikasi** |
| 9 | Keuangan, akuntansi, laporan | **Selesai & terverifikasi** |
| 10 | Pengujian menyeluruh, audit keamanan, deployment | **Selesai & terverifikasi** (lihat catatan) |

## Teknologi

Laravel 12 · PHP ≥ 8.2 · MySQL/MariaDB (produksi) · SQLite (pengembangan & tes) ·
Filament (Tahap 2) · Blade · Tailwind CSS · PHPUnit · Queue & Scheduler.

## Mulai cepat

```bash
bash scripts/install.sh kdmp-digital     # dari folder paket Tahap 1
cd kdmp-digital
php artisan kdmp:check-environment
php artisan test
```

Panduan lengkap: [INSTALLATION.md](INSTALLATION.md).

Data demo berlabel **SIMULASI** (jangan di produksi):

```bash
php artisan migrate:fresh --seed
KDMP_DEMO_PASSWORD='pilih-password-demo-anda' php artisan db:seed --class=DemoSeeder
```

Akun demo (semua memakai `KDMP_DEMO_PASSWORD`; tanpa env, password acak dicetak sekali):

| Email | Role | Yang terlihat |
|---|---|---|
| demo.superadmin@example.test | Super Admin | Semua menu, audit log, pengaturan |
| demo.admin@example.test | Admin Koperasi | Pengguna, warga, LPG, laporan; **tanpa** audit log |
| demo.verifikator@example.test | Petugas Verifikasi | Verifikasi warga, registrasi LPG, alokasi |
| demo.lpg@example.test | Petugas LPG | Registrasi, distribusi, stok LPG |
| demo.pupuk@example.test | Petugas Pupuk | Petani, alokasi, penebusan |
| demo.kasir@example.test | Kasir Minimarket | POS & penjualan saja |
| demo.warga@example.test | Masyarakat | Portal saja (tidak bisa masuk `/admin`) |

Akun staf dibuat tanpa password bawaan:

```bash
php artisan kdmp:create-super-admin
```

Backup terenkripsi & restore teruji:

```bash
php artisan kdmp:backup
php artisan kdmp:restore backups/<berkas>.enc --force
```

## Catatan penyelesaian Tahap 10
Seluruh 130 tes lulus di SQLite dan MySQL (130 tes, 453 assertion), termasuk uji konkurensi
stok/kuota/alokasi di MySQL. Risiko yang masih terbuka dan perlu tindakan sebelum produksi
tercatat di [SECURITY.md](SECURITY.md) §6 (CSP nonce, 2FA staf, kebijakan retensi data).

## Produksi (Docker)
```bash
cp .env.production.example .env   # isi APP_KEY, DB_PASSWORD, HMAC, mail
docker compose -f docker-compose.prod.yml up -d --build
docker compose -f docker-compose.prod.yml exec app php artisan kdmp:create-super-admin
```
Panduan lengkap + GitHub Actions: [DEPLOYMENT.md](DEPLOYMENT.md).

## Dokumentasi

- [CLAUDE.md](CLAUDE.md) — aturan kerja untuk Claude Code
- [PROJECT_SPEC.md](PROJECT_SPEC.md) — spesifikasi & keputusan arsitektur
- [DATABASE_DESIGN.md](DATABASE_DESIGN.md) — rancangan database
- [MODULE_DOCUMENTATION.md](MODULE_DOCUMENTATION.md) — modul dan layanan
- [INSTALLATION.md](INSTALLATION.md) — instalasi di MacBook
- [DEPLOYMENT.md](DEPLOYMENT.md) — deployment ke server Linux
- [API_DOCUMENTATION.md](API_DOCUMENTATION.md) — REST API
- [SECURITY.md](SECURITY.md) — keamanan & pelindungan data pribadi
- [TESTING.md](TESTING.md) — pengujian
- [CHANGELOG.md](CHANGELOG.md) — riwayat perubahan
