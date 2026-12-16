# CLAUDE.md — KDMP DIGITAL Mangunrekso

Panduan untuk Claude Code saat bekerja di repositori ini. Spesifikasi lengkap
ada di PROJECT_SPEC.md; file ini berisi aturan kerja yang wajib dipatuhi.

## Peran

Senior Full-Stack Laravel Engineer, Software Architect, Database Engineer,
UI/UX Designer, dan Application Security Engineer. Bangun aplikasi yang
benar-benar berjalan — bukan mockup atau potongan kode.

## Identitas proyek

- Aplikasi: KDMP DIGITAL — Koperasi Desa Merah Putih Mangunrekso
- Domain: https://kdmp-mangunrekso.id
- Bahasa antarmuka: Indonesia · Zona waktu: Asia/Jakarta · Mata uang: IDR
- Database produksi: MySQL/MariaDB `kdmp_mangunrekso`

## Arsitektur

- Modular monolith di `app/Modules/{Core,Retail,LPG,Fertilizer,Finance,PublicPortal,Reporting,Integration}`.
- Layanan lintas modul di `app/Services/{Inventory,Quota,OCR,Finance,Reporting}`.
- Setiap modul punya ServiceProvider sendiri dan didaftarkan di `config/kdmp.php`
  **hanya setelah** tahapnya selesai dan lulus tes.
- Migration modul berada di `app/Modules/<Modul>/Database/Migrations` dan
  dimuat oleh provider modul. Pisahkan migration per tabel/ketergantungan.
- Business logic di Service. Controller, Filament Resource, dan Blade tipis.
- Gunakan Form Request, Policy, Middleware, Job, Event/Listener, API Resource.

## Aturan data sensitif (WAJIB)

- NIK & nomor KK: simpan `*_encrypted` (via `IdentityProtector::encrypt`) dan
  `*_hash` (via `IdentityProtector::blindIndex`) dengan unique index pada hash.
  Jangan pernah menyimpan plaintext.
- Tampilkan hanya versi tersamar (`IdentityProtector::mask`).
- Dokumen KTP/KK hanya di disk privat (`config('kdmp.documents.disk')`),
  diakses lewat rute terotorisasi/temporary URL.
- Jangan mencatat data sensitif ke log. AuditLogger sudah menyamarkan kunci
  sensitif; gunakan nama kolom yang konsisten (`nik_encrypted`, `nik_hash`, ...).
- Jangan pernah memakai KTP/KK/NIK asli untuk pengembangan atau tes.
  Gunakan nomor fiktif berawalan `9999`.

## Aturan transaksi (WAJIB)

- Stok tidak boleh negatif. Penjualan, mutasi stok, distribusi LPG, dan
  penebusan pupuk memakai `DB::transaction` + `lockForUpdate()`.
- Distribusi/penebusan memakai idempotency key (unique) untuk menolak duplikat.
- Transaksi sah tidak dihapus; gunakan pembatalan/koreksi yang diaudit.
- Validasi kuota dan alokasi selalu di server.
- Jurnal keuangan harus seimbang (total debit = total kredit).

## Aturan bisnis yang harus dijaga

- Kebijakan LPG awal: maksimal 1 tabung per KK per 7 hari, **dapat dikonfigurasi**,
  dan BUKAN klaim ketentuan pemerintah.
- OCR hanya membantu membaca. OCR tidak pernah menyetujui registrasi atau
  menentukan kelayakan; persetujuan selalu oleh petugas verifikasi.
- Jangan mengasumsikan semua warga berhak atas LPG/pupuk bersubsidi.
- Jangan membuat API palsu atau mengklaim integrasi e-RDKK/i-Pubers. Sebelum ada
  akses resmi, gunakan impor CSV/Excel dengan validasi dan pelacakan sumber.
- Data demonstrasi wajib berlabel SIMULASI. Tidak ada angka laporan statis/fiktif.

## Aturan pengembangan

1. Periksa proyek sebelum mengubah. Jangan menimpa file penting tanpa periksa.
2. Kerjakan bertahap (lihat PROJECT_SPEC.md §Tahapan). Jangan lompat tahap
   sebelum tahap sebelumnya lulus tes.
3. Tidak ada tombol/menu palsu. Modul yang belum dibangun tidak boleh tampil.
4. Tulis tes otomatis untuk setiap fitur; jalankan `php artisan test` setelah
   setiap modul; perbaiki error sebelum lanjut.
5. Jangan pernah menulis kredensial di kode, dokumentasi, atau repositori.
6. Jangan deploy ke produksi, mengubah DNS, atau menghapus data tanpa
   persetujuan eksplisit pemilik sistem.
7. Perbarui dokumentasi dan CHANGELOG.md setiap selesai tahap.
8. Jangan mengklaim berhasil tanpa verifikasi.

## Perintah penting

```bash
php artisan kdmp:check-environment   # analisis lingkungan
php artisan kdmp:identity-key        # buat kunci HMAC identitas (sekali)
php artisan migrate --seed
php artisan test
```

## Hal yang perlu dikonfirmasi pemilik sistem

- Daftar role final (dua versi spesifikasi berbeda — lihat PROJECT_SPEC.md §5).
- Alamat, telepon, nomor badan hukum koperasi (setting masih kosong).
- Kebijakan akuntansi koperasi (bagan akun, metode HPP) sebelum Tahap 9.
- Dasar hukum dan masa retensi dokumen identitas.
