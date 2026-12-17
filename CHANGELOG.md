# CHANGELOG — KDMP DIGITAL

Format mengikuti Keep a Changelog. Tanggal dalam WIB.

## [Tahap 10] — 2026-12-16

### Ditambahkan
- Middleware `SecurityHeaders` (nosniff, X-Frame-Options DENY, Referrer-Policy, Permissions-Policy,
  COOP, HSTS saat HTTPS, CSP) + tes.
- Perintah `kdmp:backup` (SQLite/MySQL, enkripsi APP_KEY, retensi) dan `kdmp:restore`
  (destruktif, wajib `--force`) + tes backup/restore.
- Audit log menyimpan URL tanpa query string (mencegah NIK/token masuk log) + tes.
- `DemoSeeder` berlabel SIMULASI: data warga, produk, stok, registrasi & distribusi LPG,
  petani; banner SIMULASI di portal dan panel. Tidak berjalan di produksi.
- Indeks tambahan untuk laporan alokasi & distribusi pupuk.
- `phpunit.xml` memory limit 512M agar seluruh suite stabil.
- Dokumentasi: SECURITY (kontrol + risiko terbuka), DEPLOYMENT (backup/restore, OCR queue,
  create super admin, larangan DemoSeeder), README status akhir, TESTING hasil menyeluruh.

### Diverifikasi
- SQLite: 117 tes / 394 assertion lulus.
- MySQL 8.4 (`kdmp_test`): 117 tes lulus.
- Uji konkurensi MySQL: penjualan stok terakhir, kuota LPG, dan alokasi pupuk — masing-masing
  tepat satu transaksi berhasil.
- `vendor/bin/pint --test`: bersih.
- `php artisan migrate:fresh --seed` + `DemoSeeder` berjalan dan menampilkan data SIMULASI.

### Ditambahkan (perbaikan pasca-audit, hari yang sama)
- CSP dipisah: halaman publik ketat (`script-src 'self'`), panel Filament tetap longgar terdokumentasi.
- Persetujuan PDP wajib saat registrasi portal (`privacy_consent`, disimpan `privacy_consented_at`).
- Rute `people.nik` untuk menampilkan NIK lengkap hanya dengan izin `people.nik.view`,
  `Cache-Control: no-store`, dan tercatat di audit (`person.nik.viewed`).
- `kdmp:check-environment` memeriksa APP_DEBUG produksi, cookie secure, dan enkripsi sesi.
- Jadwal harian `kdmp:backup` (02:15) di `routes/console.php`.
- Reset password: token broker di panel Filament dan portal masyarakat (halaman lupa/reset,
  rate limit 3 permintaan/5 menit), password lama diganti dan token dihapus.
- Tes menjadi 124 (418 assertion).

### Diperbaiki (umpan balik pemilik)
- `DemoSeeder` kini membuat 7 akun demo dengan role berbeda (Super Admin, Admin Koperasi,
  Verifikator, Petugas LPG, Petugas Pupuk, Kasir, Masyarakat) dan password dari
  `KDMP_DEMO_PASSWORD` (atau acak yang dicetak sekali). Sebelumnya akun demo hanya
  admin_koperasi + kasir dan memakai password bawaan factory yang tidak terdokumentasi.
- Seeder demo idempoten: stok tidak bertambah dan distribusi LPG tidak terulang saat
  dijalankan ulang; ditambah tes perbedaan hak akses tiap akun demo.
- Tes: 130 (453 assertion).

### Deployment
- `Dockerfile` produksi (PHP 8.4-FPM + Nginx + Tesseract lokal, aset Vite dibangun multi-stage),
  `docker-compose.prod.yml` (app, queue, scheduler, MySQL, volume storage/backup), entrypoint
  dengan migrasi/cache otomatis, healthcheck `/up`.
- `.env.production.example`, `.dockerignore`, `TRUSTED_PROXIES` untuk reverse proxy TLS.
- GitHub Actions CI: tes SQLite + MySQL 8.4, build aset, Pint, build image Docker.
- DEPLOYMENT.md: Vercel dinyatakan tidak didukung (PHP/queue/storage/OCR) dan panduan
  Docker VPS/Render/Railway + langkah push GitHub.
- Catatan: image belum di-build di mesin ini karena Docker daemon tidak tersedia;
  validasi `docker compose config` lulus dan build akan dijalankan CI.

### Risiko tersisa (jujur)
- CSP panel masih mengizinkan inline/eval (kebutuhan Filament/Livewire); halaman publik sudah ketat.
- Belum ada 2FA staf dan uji penetrasi pihak ketiga.
- Kebijakan retensi/penghapusan data pribadi menunggu keputusan pengurus.

## [Tahap 9] — 2026-12-16

### Ditambahkan
- Paket: `barryvdh/laravel-dompdf` ^3.1, `maatwebsite/excel` ^4.0.
- Tabel `chart_of_accounts`, `cash_accounts`, `journal_entries`, `journal_lines`,
  `expenses`, `payments`; kolom `cost_price` LPG/pupuk untuk HPP.
- `JournalService` (double-entry, bcmath, tolak jurnal tidak seimbang, posted tidak dapat
  diubah, koreksi via jurnal balik), `ExpenseService`, `PaymentService`.
- Pemetaan akun di `config/kdmp.php`; `FinanceSeeder` (CoA + kas, saldo awal 0).
- Event + listener jurnal otomatis untuk penjualan minimarket, penerimaan barang,
  distribusi LPG, penebusan pupuk, dan pembalikannya saat pembatalan.
- Laporan: neraca saldo, laba rugi, arus kas, buku besar, jurnal umum + dashboard operasional.
- Ekspor PDF (Dompdf) dan Excel (Maatwebsite) dengan otorisasi.
- Tes: jurnal seimbang/tidak seimbang, jurnal penjualan + HPP, pembelian, pengeluaran,
  pembayaran, pembalikan, laba rugi, larangan ubah/hapus, ekspor PDF/Excel + 403.

### Diverifikasi
- `php artisan test`: 113 lulus (379 assertion); migration SQLite & MySQL; `pint` bersih.

## [Tahap 8] — 2026-12-16

### Ditambahkan
- Tabel `announcements`, `complaints`, `complaint_replies`.
- Portal publik (Blade + Tailwind, responsif): beranda, profil, layanan, katalog minimarket
  (dari data produk), LPG (kebijakan aktif + harga), pupuk, pengumuman, kontak, login, registrasi.
- Autentikasi portal sendiri (rate limit 5 percobaan/menit), registrasi otomatis role `masyarakat`.
- Dashboard akun: profil & NIK tersamar, data keluarga (KK tersamar), status/riwayat LPG +
  perkiraan tanggal berikutnya, alokasi pupuk, pengumuman, pengaduan + balasan.
- Panel: pengumuman (terbit/tidak) dan pengaduan (balas + ubah status).
- Aset frontend dibangun dengan Vite/Tailwind (`npm run build`).
- Tes: halaman publik, registrasi, akun nonaktif ditolak, rate limit, isolasi pengaduan,
  NIK tidak tampil mentah, pengumuman draf tidak publik.

## [Tahap 7] — 2026-12-16

### Ditambahkan
- Tabel `farmer_groups`, `farmers`, `farmer_lands`, `commodities`, `fertilizers`,
  `allocation_periods`, `farmer_allocations`, `fertilizer_stock_movements`,
  `fertilizer_distributions(_items)`, `import_batches`.
- `FarmerService`, `AllocationImportService` (pratinjau + impor CSV resmi: validasi kolom,
  duplikasi, sumber, laporan baris gagal, batch tercatat), `RedemptionService`
  (verifikasi petani & alokasi, sisa alokasi, stok, lock, idempotency, pembatalan),
  `FertilizerStockService`, laporan pupuk.
- Panel: data petani, produk & stok pupuk, alokasi (verifikasi), penebusan (buat/batalkan),
  halaman impor CSV dengan pratinjau, laporan pupuk.
- Uji konkurensi penebusan di MySQL.

### Diverifikasi
- `php artisan test`: 94 lulus (299 assertion) sebelum tahap 8; konkurensi pupuk: satu berhasil.
- Impor: baris tidak valid ditolak tanpa menyimpan, baris valid tersimpan dengan batch.

## [Tahap 6] — 2026-12-16

### Ditambahkan
- `lpg_products`, `lpg_stock_movements`, `lpg_distributions`, `lpg_quota_usage`,
  `lpg_distribution_corrections`.
- `LpgStockService` (penerimaan/keluar/kembalikan dengan lock), `DistributionService`:
  registrasi wajib terverifikasi, kuota aktif dari kebijakan, stok server-side, idempotency,
  pembatalan mengembalikan stok & kuota + tercatat di koreksi/audit, perkiraan tanggal berikutnya.
- `LpgSeeder`: produk LPG 3 kg + kebijakan awal 1 tabung/7 hari (operasional koperasi).
- Panel: produk & stok LPG (penerimaan), distribusi (buat/batalkan, bukti privat),
  laporan distribusi LPG per tanggal/produk/keluarga + stok.
- Uji konkurensi LPG di MySQL (dua distribusi untuk KK yang sama).

### Diverifikasi
- `php artisan test`: 87 lulus (260 assertion); MySQL migration; `pint`.
- Konkurensi LPG: satu berhasil, kuota 1, stok konsisten.

## [Tahap 5] — 2026-12-16

### Ditambahkan
- Tabel `lpg_quota_policies` (satu kebijakan aktif, kebijakan operasional koperasi) dan
  `lpg_registrations` (unik per NIK dan per KK).
- `RegistrationService`: registrasi memakai data warga/keluarga yang ada, deteksi duplikasi
  NIK/KK, nomor registrasi, verifikasi/tolak manual + audit.
- OCR lokal: kontrak `OcrDriver`, `TesseractDriver` (proses lokal, dokumen tidak keluar server),
  `FakeDriver` untuk tes, `OcrTextParser`, job `ProcessDocumentOcr` (queue, mencatat status/gagal).
- Panel admin: Registrasi LPG (ajukan, verifikasi, tolak), Kebijakan Kuota LPG, tombol "Baca OCR"
  pada dokumen warga.
- Tes: registrasi, duplikasi KK/NIK, verifikasi manual, OCR selesai/gagal, OCR tidak menyetujui,
  hanya satu kebijakan aktif.

### Diverifikasi
- `php artisan test`: 79 lulus (237 assertion); migration SQLite & MySQL; `pint` bersih.

## [Tahap 4] — 2026-12-16

### Ditambahkan
- Modul Retail: kategori, satuan, produk (SKU/barcode), pemasok, gudang.
- Pembelian: purchase order + item, penerimaan barang (sebagian/penuh), retur pembelian.
- Persediaan: `stock_balances` unik per gudang-produk, `stock_movements`, transfer antar gudang,
  stock opname, kartu stok, peringatan stok minimum.
- POS: halaman kasir (Livewire) — cari/scan, keranjang, diskon dengan otorisasi supervisor,
  tunai/non-tunai, kembalian, struk cetak 80 mm.
- Penjualan: idempotency key, lock stok, snapshot harga pokok, pembatalan teraudit, retur penjualan.
- Laporan minimarket berbasis transaksi: harian, produk terlaris, laba kotor, stok menipis,
  total pembelian & retur, dengan filter tanggal.
- Tes: 10 kasus transaksi/persediaan + 2 tes halaman POS, termasuk uji konkurensi MySQL.

### Diverifikasi
- `php artisan test`: 70 lulus (210 assertion); migration SQLite & MySQL.
- Uji konkurensi MySQL `tests/Concurrency/sale_concurrency.php`: dua proses menjual stok terakhir →
  tepat satu berhasil, stok akhir 0.

## [Tahap 3] — 2026-12-16

### Ditambahkan
- Tabel `people`, `families`, `family_members`, `documents`, `ocr_results`, `person_change_logs`.
- `PersonService` & `FamilyService`: enkripsi NIK/KK + blind index, deteksi duplikasi,
  koreksi wajib alasan (tercatat di `person_change_logs`), verifikasi manual, pencarian
  nama/NIK persis.
- `DocumentService`: validasi MIME asli (finfo), batas ukuran, nama acak, disk privat,
  hash SHA-256, temporary signed URL + Policy.
- Policy `PersonPolicy` dan `DocumentPolicy` (masyarakat hanya data sendiri).
- Rute `documents.show` (auth + signed).
- Panel admin: Data Warga (NIK tersamar, verifikasi/tolak, unggah & buka dokumen),
  Data Keluarga (KK tersamar, anggota keluarga).
- Tes: duplikasi NIK/KK, plaintext tidak tersimpan, koreksi berlog, akses dokumen,
  isolasi data masyarakat, seluruh halaman admin terbuka.

### Diverifikasi
- `php artisan test`: 57 lulus (150 assertion); `pint` bersih; migration SQLite & MySQL.

## [Tahap 2] — 2026-12-16

### Ditambahkan
- Paket: `spatie/laravel-permission` ^8.6, `filament/filament` ^5.12 (beserta Livewire).
- Role (14) dan permission berbasis aksi lewat `AccessSeeder`; `Gate::before` untuk Super Admin.
- Tabel `login_histories` + pencatatan login berhasil/gagal tanpa menyimpan password.
- `PreventInactiveLogin` (event `Attempting`): akun nonaktif ditolak di semua guard.
- `User` mengimplementasikan `FilamentUser::canAccessPanel`; default `is_active` konsisten.
- Filament panel `/admin` (warna korporat, sidebar ciut, notifikasi database, profil):
  Pengguna, Unit Usaha, Audit Log (baca saja), Riwayat Login (baca saja), widget statistik dari database.
- Perintah interaktif `kdmp:create-super-admin` tanpa password bawaan.
- Tabel `notifications` (kanal database).
- Tes: role/permission idempoten, login sukses/gagal, akun nonaktif ditolak, rate limit Filament
  (5 percobaan/menit), 403 di luar role, auditor dapat membuka audit log dan riwayat login.

### Diverifikasi
- `php artisan test`: 44 lulus (110 assertion).
- `migrate:fresh --seed` pada SQLite dan MySQL 8.4.
- `vendor/bin/pint --test`: bersih.

## [Tahap 1] — 2026-12-16

### Ditambahkan
- Struktur modular monolith `app/Modules/*` dan `app/Services/*`; `ModuleServiceProvider` + `config/kdmp.php`.
- Modul Core:
  - Migration: kolom `phone`, `is_active`, `deactivated_at`, `last_login_at` di `users`;
    tabel `business_units`, `user_units`, `settings`, `audit_logs`.
  - Model `BusinessUnit`, `Setting`, `AuditLog` (append-only); `User` dengan trait `Auditable`.
  - Layanan `IdentityProtector` (enkripsi, blind index HMAC, masking NIK/KK),
    `AuditLogger` (redaksi otomatis), `SettingService` (typed, cache, audit).
  - Perintah `kdmp:check-environment` dan `kdmp:identity-key`.
  - `CoreSeeder`: 4 unit usaha dan pengaturan organisasi (data yang belum diketahui dikosongkan).
- 29 tes otomatis modul Core.
- Installer `scripts/install.sh` dan `scripts/apply-overlay.php`.
- Dokumentasi: README, CLAUDE, PROJECT_SPEC, DATABASE_DESIGN, MODULE_DOCUMENTATION,
  INSTALLATION, DEPLOYMENT, API_DOCUMENTATION, SECURITY, TESTING, CHANGELOG.

### Diverifikasi (2026-12-16, MacBook)
- `php artisan kdmp:check-environment`: semua pemeriksaan kritis OK.
- `php artisan migrate:fresh --seed` pada SQLite dan MySQL 8.4; `migrate:reset`
  (seluruh `down()`) juga lulus di kedua database, lalu di-seed ulang.
- `php artisan test`: **31 lulus / 67 assertion** (29 tes Core + 2 tes contoh).
- `vendor/bin/pint --test`: bersih setelah perapian format (import, kutip tunggal,
  spasi operator). Tidak ada perubahan perilaku.

### Diubah
- Menghapus artefak installer `README.md.orig`, `app/Models/User.php.orig`,
  `database/seeders/DatabaseSeeder.php.orig` dari repositori setelah verifikasi.
- README dan TESTING diperbarui dari "belum diverifikasi" menjadi terverifikasi.
