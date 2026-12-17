# TESTING — KDMP DIGITAL

## Menjalankan
```bash
php artisan test                       # semua
php artisan test tests/Feature/Core    # modul Core
php artisan test --filter=IdentityProtector
```
Tes memakai SQLite in-memory (`phpunit.xml`), cache `array`, tanpa data asli.

## Tes Tahap 1 (`tests/Feature/Core`)

| File | Yang diuji |
|---|---|
| IdentityProtectorTest (9) | Blind index deterministik & ternormalisasi; NIK≠KK; kunci beda → indeks beda; enkripsi round-trip tanpa plaintext; validasi 16 digit; jenis tak dikenal; masking; kunci kosong/pendek ditolak |
| AuditLogTest (6) | Redaksi password/NIK/hash/api_key termasuk bersarang; pembuatan user diaudit tanpa password; update mencatat nilai lama & baru; kolom dikecualikan tidak diaudit; audit log tak bisa diubah/dihapus |
| SettingServiceTest (5) | Tipe nilai terjaga; default; cache diperbarui; perubahan diaudit; format kunci divalidasi |
| CoreFoundationTest (7) | Zona waktu & bahasa; modul Core terdaftar; tabel & kolom inti; seeder idempotent; seeder tidak membuat akun; unik user–unit; user aktif default |
| EnvironmentCommandsTest (2) | `kdmp:identity-key` menulis kunci tanpa menampilkannya & tidak menimpa; `kdmp:check-environment` berjalan |

## Hasil verifikasi Tahap 1

Diverifikasi pada 2026-12-16 di MacBook (macOS, PHP 8.4.26, Laravel 12,
SQLite 3.54.1, MySQL 8.4.11).

| Pemeriksaan | Hasil |
|---|---|
| `php artisan kdmp:check-environment` | ✅ semua butir kritis OK (butir "Database produksi" memang PERLU TINDAKAN selama memakai SQLite) |
| `php artisan migrate:fresh --seed` (SQLite) | ✅ 8 migration + `CoreSeeder` |
| `php artisan migrate:fresh --seed` (MySQL 8.4) | ✅ 8 migration + `CoreSeeder` |
| `php artisan migrate:reset` lalu `migrate --seed` (SQLite & MySQL) | ✅ seluruh `down()` berjalan |
| `php artisan test` | ✅ **31 lulus / 0 gagal, 67 assertion** (29 tes Core + 2 tes contoh Laravel) |
| `vendor/bin/pint --test` | ✅ bersih setelah perapian format otomatis |

Catatan: 29 tes pada AGENTS.md §2 merujuk ke `tests/Feature/Core` (9 identity,
6 audit, 5 setting, 7 fondasi, 2 perintah). Dua tes contoh bawaan Laravel tetap
dipertahankan sebagai smoke test HTTP dan unit test dasar.

## Tes Tahap 2 (`tests/Feature/Core`)

| File | Yang diuji |
|---|---|
| AccessControlTest (12) | Seeder role/permission idempoten; Super Admin lolos semua Gate; login sukses/gagal tercatat; akun nonaktif ditolak; `/admin` untuk staf; 403 tanpa izin panel; kasir tidak bisa membuka manajemen pengguna; auditor membuka audit log & riwayat login |
| LoginRateLimitTest (1) | Login Filament dibatasi 5 percobaan/menit; percobaan ke-6 dengan password benar tetap gagal |
| CreateSuperAdminCommandTest (2) | Perintah membuat Super Admin tanpa password bawaan; password pendek/email duplikat ditolak |

## Tes Tahap 3 (`tests/Feature/Core`)

| File | Yang diuji |
|---|---|
| PeopleTest (10) | NIK terenkripsi & tidak ada plaintext; duplikasi NIK/KK ditolak; anggota ganda ditolak; koreksi identitas wajib alasan + tercatat; verifikasi manual teraudit; pencarian nama/NIK; masyarakat hanya melihat data sendiri; dokumen privat + signed URL + otorisasi; tipe berkas berbahaya ditolak |
| FilamentSmokeTest (1) | Seluruh halaman admin tahap 2–3 merender tanpa error |

## Tes Tahap 4 (`tests/Feature/Retail`)

| File | Yang diuji |
|---|---|
| RetailInventoryTest (11) | Penjualan mengurangi stok & mencatat pembayaran; stok tidak boleh negatif; idempotency; diskon butuh supervisor; retur penjualan mengembalikan stok; penerimaan pembelian; transfer & opname; retur pembelian; laporan dari transaksi; pembatalan teraudit |
| PosPageTest (2) | Kasir menyelesaikan penjualan lewat halaman POS dan mencetak struk; pengguna tanpa izin ditolak |

Uji konkurensi (MySQL, bukan SQLite):

```bash
DB_CONNECTION=mysql DB_DATABASE=kdmp_concurrency php artisan migrate:fresh --force
DB_CONNECTION=mysql DB_DATABASE=kdmp_concurrency php tests/Concurrency/sale_concurrency.php
```

Hasil: `success | failed: Stok ... tidak mencukupi`, 1 penjualan, stok akhir 0.

## Tes Tahap 5 (`tests/Feature/LPG`)

| File | Yang diuji |
|---|---|
| RegistrationTest (9) | Registrasi + nomor; duplikasi KK/NIK ditolak; verifikasi manual teraudit; penolakan wajib alasan; OCR (driver fake) selesai dan tidak menyetujui registrasi; OCR gagal tercatat tanpa exception; hanya satu kebijakan kuota aktif; validasi kebijakan |

## Tes Tahap 6 (`tests/Feature/LPG`)

| File | Yang diuji |
|---|---|
| DistributionTest (8) | Distribusi tercatat & stok berkurang; kuota ditegakkan; idempotency; registrasi belum terverifikasi ditolak; stok kurang ditolak; pembatalan mengembalikan stok/kuota + koreksi/audit; tanggal berikutnya; kuota mengikuti kebijakan aktif |

Konkurensi kuota LPG:

```bash
DB_CONNECTION=mysql DB_DATABASE=kdmp_concurrency php artisan migrate:fresh --force
DB_CONNECTION=mysql DB_DATABASE=kdmp_concurrency php tests/Concurrency/lpg_distribution_concurrency.php
```

Hasil: `failed: Kuota terlampaui ... | success`, distribusi 1, kuota 1, stok 4.

## Tes Tahap 7 (`tests/Feature/Fertilizer`)

| File | Yang diuji |
|---|---|
| AllocationTest (7) | Petani dari NIK + verifikasi; pratinjau menolak NIK/pupuk/tanggal invalid dan duplikat tanpa menyimpan; kolom wajib; impor menyimpan baris valid + laporan gagal + sumber; penebusan menolak alokasi belum terverifikasi/melebihi sisa; penebusan mengurangi stok & alokasi; idempotency; pembatalan mengembalikan stok & alokasi |

Konkurensi penebusan: `tests/Concurrency/fertilizer_redemption_concurrency.php` (MySQL).

## Tes Tahap 8 (`tests/Feature/Portal`)

| File | Yang diuji |
|---|---|
| PortalTest (9) | Semua halaman publik; registrasi role masyarakat; akun nonaktif ditolak; rate limit login; `/akun` wajib login; NIK tersamar; pengaduan tersimpan & hanya pemilik bisa lihat; pengumuman draf tidak terbit |

## Tes Tahap 9 (`tests/Feature/Finance`)

| File | Yang diuji |
|---|---|
| FinanceTest (8) | Jurnal seimbang diterima & tidak seimbang ditolak; penjualan menghasilkan jurnal + HPP; penerimaan barang menghasilkan utang; pengeluaran & pembayaran terjurnal; pembatalan membuat jurnal balik tanpa mengubah jurnal asli; laba rugi dari jurnal; jurnal posted tidak bisa diubah |
| FinanceExportTest (2) | Ekspor PDF & Excel berhasil untuk Bendahara; pengguna tanpa izin mendapat 403 |

## Tes Tahap 10

| File | Yang diuji |
|---|---|
| Security/SecurityHeadersTest (5) | Header keamanan; CSP publik ketat & panel longgar; NIK lengkap hanya dengan izin + audit + no-store; akun nonaktif ditolak |
| Security/AuditUrlTest (1) | URL audit log tidak memuat query string (NIK/token) |
| PortalTest (10) | Termasuk registrasi wajib persetujuan PDP |
| Portal/PasswordResetTest (3) | Alur lupa/reset password portal berfungsi; password pendek ditolak; halaman reset panel tersedia |
| Core/DemoSeederTest (6) | 7 akun demo punya role & password benar; Super Admin/Admin/Kasir/Masyarakat berbeda hak akses; seeder idempoten (stok & distribusi tidak ganda) |
| Operations/BackupRestoreTest (2) | Backup terenkripsi (tidak terbaca plaintext), restore mengembalikan isi database, restore wajib `--force` |

Verifikasi menyeluruh:

```bash
php artisan test                                        # 130 lulus (SQLite)
DB_CONNECTION=mysql DB_DATABASE=kdmp_test php vendor/bin/phpunit   # 130 lulus (MySQL)
php tests/Concurrency/sale_concurrency.php              # MySQL: 1 penjualan berhasil
php tests/Concurrency/lpg_distribution_concurrency.php  # MySQL: 1 distribusi berhasil
php tests/Concurrency/fertilizer_redemption_concurrency.php # MySQL: 1 penebusan berhasil
```

## CI
`.github/workflows/ci.yml` menjalankan:
- `php artisan test` (SQLite in-memory) dan `vendor/bin/phpunit` dengan MySQL 8.4,
- `npm ci && npm run build`, `vendor/bin/pint --test`,
- `docker build` image produksi.

## Rencana tes per tahap
Mengikuti MASTER PROMPT §16: minimarket (stok tidak negatif, retur), LPG
(duplikasi KK, kuota server-side, transaksi ganda ditolak), pupuk (melebihi
alokasi ditolak), keuangan (jurnal seimbang), keamanan (isolasi data
masyarakat, akses di luar kewenangan, dokumen privat), dan **concurrency**
(dua proses paralel memperebutkan stok/kuota/alokasi yang sama — diuji dengan
MySQL karena SQLite tidak mendukung `SELECT ... FOR UPDATE`).
