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

| Pemeriksaan | Tempat | Hasil |
|---|---|---|
| Lint sintaks seluruh file PHP (`php -l`, PHP 8.3) | sandbox | ✅ 26 file tanpa error |
| Logika IdentityProtector & redaksi AuditLogger, diuji mandiri tanpa framework | sandbox | ✅ 14/14 lulus |
| Installer overlay terhadap tiruan struktur Laravel 12 (salin, cadangan `.orig`, file konflik dilewati, idempotent) | sandbox | ✅ |
| `php artisan migrate --seed` + `php artisan test` (29 tes) | **MacBook** | ⏳ **belum dijalankan** — sandbox tidak bisa mengunduh Laravel |

Setelah `install.sh` selesai di MacBook, catat hasilnya di CHANGELOG.md.

## Rencana tes per tahap
Mengikuti MASTER PROMPT §16: minimarket (stok tidak negatif, retur), LPG
(duplikasi KK, kuota server-side, transaksi ganda ditolak), pupuk (melebihi
alokasi ditolak), keuangan (jurnal seimbang), keamanan (isolasi data
masyarakat, akses di luar kewenangan, dokumen privat), dan **concurrency**
(dua proses paralel memperebutkan stok/kuota/alokasi yang sama — diuji dengan
MySQL karena SQLite tidak mendukung `SELECT ... FOR UPDATE`).
