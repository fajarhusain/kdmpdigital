# PROJECT_SPEC — KDMP DIGITAL

## 1. Tujuan

Sistem informasi manajemen terintegrasi untuk Koperasi Desa Merah Putih
Mangunrekso: minimarket, agen LPG 3 kg, pengecer pupuk bersubsidi, data
anggota & keluarga, persediaan & pembelian, keuangan, portal masyarakat,
serta laporan dan analitik — dalam satu aplikasi dan satu database.

Status usaha (dari spesifikasi pemilik): **Agen LPG** dan **Pengecer Pupuk**.

## 2. Hasil analisis lingkungan (Tahap 1)

| Lingkungan | Temuan | Keputusan |
|---|---|---|
| Sandbox pengembangan Claude | PHP 8.3.6, Composer, Node 22; akses Packagist diblokir; tanpa server MySQL | Kode ditulis sebagai paket *overlay* + installer; dipasang & diuji di komputer lokal |
| MacBook pemilik | Belum diperiksa | Jalankan `php artisan kdmp:check-environment` setelah instalasi |
| Server produksi | Belum diketahui | Persyaratan di DEPLOYMENT.md |

## 3. Keputusan arsitektur

| # | Keputusan | Alasan |
|---|---|---|
| A1 | Laravel 12, PHP ≥ 8.2 | Versi stabil dengan dukungan luas; dukungan Filament & paket utama |
| A2 | Modular monolith (`app/Modules/*`), provider per modul didaftarkan lewat `config/kdmp.php` | Terpisah tetapi satu deploy dan satu database |
| A3 | MySQL/MariaDB produksi; SQLite untuk tes | Sesuai spesifikasi; tes cepat dan terisolasi |
| A4 | Enkripsi NIK/KK memakai Laravel Encrypter (APP_KEY) + blind index HMAC-SHA256 dengan kunci terpisah (`KDMP_IDENTITY_HMAC_KEY`) | Plaintext tidak tersimpan; duplikasi tetap terdeteksi; bocornya satu kunci tidak membuka keduanya |
| A5 | Audit log append-only (tidak bisa diubah/dihapus via Eloquent) dengan redaksi otomatis | Jejak audit tepercaya tanpa membocorkan data sensitif |
| A6 | RBAC Tahap 2 memakai `spatie/laravel-permission` | Paket matang; tabelnya `roles`, `permissions`, `model_has_roles`, `role_has_permissions` (pengganti `role_user`/`permission_role` di draf spesifikasi) |
| A7 | Pembatasan per unit usaha lewat `business_units` + `user_units` | Petugas LPG hanya mengelola LPG, dst. |
| A8 | Pengaturan dinamis di tabel `settings` (typed, ter-cache, diaudit) | Dapat diubah Super Admin tanpa deploy |
| A9 | Tidak ada akun default berpassword bawaan; Super Admin dibuat dengan perintah interaktif (Tahap 2) | Menghindari kredensial bocor |
| A10 | Versi paket tambahan (Filament, PDF, Excel, OCR) dipilih saat tahapnya, dicek kompatibilitasnya dengan `composer require` tanpa memaksa versi | Sesuai aturan "jangan memaksakan versi" |

## 4. Modul

| Modul | Lokasi | Tahap |
|---|---|---|
| Core (pengaturan, unit usaha, audit, identitas) | `app/Modules/Core` | 1–2 |
| Data Anggota & Keluarga | `app/Modules/Core` (sub-domain Membership) | 3 |
| Minimarket | `app/Modules/Retail` | 4 |
| LPG 3 kg | `app/Modules/LPG` | 5–6 |
| Pupuk bersubsidi | `app/Modules/Fertilizer` | 7 |
| Portal Masyarakat | `app/Modules/PublicPortal` | 8 |
| Keuangan & Akuntansi | `app/Modules/Finance` | 9 |
| Laporan & Analitik | `app/Modules/Reporting` | 9 |
| Integrasi eksternal | `app/Modules/Integration` | 9–10 |

## 5. Role

Dua versi spesifikasi memuat daftar role yang berbeda. Usulan gabungan untuk
Tahap 2 (**perlu konfirmasi pemilik**):

| Role | Sumber | Ringkasan akses |
|---|---|---|
| Super Admin | keduanya | Semua, termasuk pengaturan & kebijakan kuota |
| Ketua Koperasi | keduanya | Dashboard & laporan seluruh unit, persetujuan |
| Admin Koperasi | master prompt | Data anggota, pengguna non-admin |
| Bendahara | master prompt | Keuangan |
| Manajer Gerai | CLAUDE.md awal | Minimarket: master data, pembelian, laporan |
| Kasir Minimarket | keduanya | POS, penjualan, retur dengan otorisasi |
| Petugas Gudang | master prompt | Penerimaan barang, mutasi, stock opname |
| Petugas LPG | keduanya | Distribusi & stok LPG |
| Petugas Pupuk | keduanya | Penebusan & stok pupuk |
| Petugas Verifikasi | keduanya | Verifikasi dokumen & registrasi |
| Auditor | CLAUDE.md awal | Baca-saja laporan & audit log |
| Anggota Koperasi | master prompt | Portal + layanan anggota |
| Petani | CLAUDE.md awal | Portal + info alokasi pupuk miliknya |
| Masyarakat | keduanya | Portal, data milik sendiri |

## 6. Kebijakan bisnis awal (dapat dikonfigurasi)

- LPG: maksimal **1 tabung per KK per 7 hari**. Ini konfigurasi operasional awal,
  bukan ketentuan pemerintah. Wajib disesuaikan dengan aturan dan alokasi resmi
  sebelum produksi.
- Pupuk: penebusan tidak boleh melebihi alokasi terverifikasi. Data alokasi
  berasal dari sumber resmi (impor terlacak); database lokal tidak menggantikan
  sistem resmi pemerintah.
- OCR tidak pernah menyetujui atau menentukan kelayakan.

## 7. Tahapan

1. Analisis lingkungan, inisialisasi, struktur, dokumentasi, migration awal. ✅ (ditulis)
2. Autentikasi, role, permission, pengguna, audit, dashboard.
3. Data anggota, keluarga, dokumen, verifikasi.
4. Minimarket.
5. LPG: registrasi, dokumen, OCR, verifikasi, kuota.
6. LPG: distribusi, transaksi, stok, laporan.
7. Pupuk.
8. Portal masyarakat.
9. Keuangan, akuntansi, laporan.
10. Pengujian menyeluruh, audit keamanan, optimasi, deployment.

Setiap tahap: periksa file → periksa migration & relasi → migrate → test →
perbaiki → periksa tampilan & hak akses → pastikan tidak ada tombol palsu → laporan.

## 8. Hal yang belum terverifikasi (jangan dikarang)

- Alamat, telepon, nomor badan hukum koperasi.
- Aturan resmi LPG 3 kg dan pupuk bersubsidi yang berlaku untuk wilayah ini.
- Format resmi file e-RDKK yang akan diimpor.
- Bagan akun dan kebijakan akuntansi koperasi.
- Penyedia OCR yang akan dipakai (lokal, mis. Tesseract, atau layanan pihak ketiga — berimplikasi pada PDP).
