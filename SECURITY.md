# SECURITY — KDMP DIGITAL

## 1. Prinsip
Security by design, least privilege, data minimization, dan pencatatan aktivitas.

## 2. Status kontrol

| Kontrol | Status |
|---|---|
| Password hashing (bcrypt, cast `hashed`) | ✅ bawaan Laravel |
| CSRF, proteksi XSS (Blade escaping), query aman (Eloquent/binding) | ✅ bawaan Laravel — wajib dipertahankan |
| Enkripsi NIK/KK (`IdentityProtector::encrypt`) | ✅ layanan tersedia; dipakai mulai Tahap 3 |
| Blind index HMAC dengan kunci terpisah | ✅ |
| Masking NIK/KK | ✅ |
| Audit log append-only + redaksi otomatis | ✅ |
| Disk dokumen privat + pemeriksaan di `kdmp:check-environment` | ✅ konfigurasi; rute akses terotorisasi Tahap 3 |
| Validasi MIME & ukuran file (finfo, bukan ekstensi) | ✅ `DocumentService` |
| RBAC, Policy, Middleware, kepemilikan data | ✅ role/permission Spatie + Policy + isolasi data |
| Rate limiting login & endpoint sensitif | ✅ Filament 5/menit, portal 5/menit, kunci per email+IP |
| Riwayat login | ✅ `login_histories` (tanpa password) |
| Idempotency + row locking transaksi | ✅ POS, LPG, pupuk (+ uji konkurensi MySQL) |
| Header keamanan (CSP, HSTS, X-Frame-Options, nosniff) | ✅ CSP ketat untuk halaman publik; panel memakai kebijakan lebih longgar |
| Persetujuan PDP saat registrasi | ✅ checkbox wajib + `privacy_consented_at` |
| Tampilan NIK lengkap | ✅ rute khusus izin `people.nik.view`, tanpa cache, tercatat audit |
| Backup terenkripsi & restore teruji | ✅ `kdmp:backup`, `kdmp:restore` (uji otomatis) |
| Audit log tanpa query string | ✅ URL disimpan hanya path |

## 3. Data identitas
- Disimpan: `*_encrypted` (AES-256-CBC + HMAC via APP_KEY) dan `*_hash`
  (HMAC-SHA256, kunci `KDMP_IDENTITY_HMAC_KEY`). Tidak ada kolom plaintext.
- Ditampilkan: tersamar (4 digit awal + 4 digit akhir). Tampilan penuh hanya
  untuk role berwenang, dan setiap tampilan penuh dicatat di audit log (Tahap 3).
- Tidak pernah dikirim ke log aplikasi, URL, atau pesan error.
- Masyarakat hanya dapat melihat data miliknya sendiri.

## 4. Kunci
| Kunci | Akibat jika hilang | Akibat jika bocor |
|---|---|---|
| APP_KEY | Data terenkripsi tidak terbaca, sesi tidak valid | Data terenkripsi bisa didekripsi |
| KDMP_IDENTITY_HMAC_KEY | Duplikasi tidak terdeteksi terhadap data lama | NIK bisa ditebak via brute force (ruang NIK terbatas) |

Simpan keduanya di pengelola rahasia/brankas, terpisah dari backup database.
Rotasi kunci memerlukan prosedur re-enkripsi/re-index terencana.

## 5. Pelindungan Data Pribadi (UU No. 27 Tahun 2022)
Ringkasan kewajiban yang perlu ditindaklanjuti pengurus (bukan nasihat hukum —
konsultasikan dengan pihak yang berwenang):
- **Dasar pemrosesan & tujuan**: tetapkan dan tampilkan di formulir registrasi.
- **Persetujuan/pemberitahuan** kepada subjek data saat registrasi (Tahap 3/8).
- **Hak subjek data**: akses, koreksi (sudah direncanakan), penghapusan sesuai ketentuan.
- **Minimalisasi**: hanya kumpulkan data yang diperlukan layanan.
- **Retensi**: tetapkan masa simpan KTP/KK dan data transaksi — *perlu dikonfirmasi*.
- **Pemrosesan pihak ketiga**: bila OCR memakai layanan eksternal, wajib perjanjian
  pemrosesan data; opsi lokal (mis. Tesseract) lebih aman.
- **Insiden**: siapkan prosedur pemberitahuan kegagalan pelindungan data.

## 6. Risiko yang masih terbuka
- Halaman publik memakai CSP ketat (`script-src 'self'`). Panel admin masih mengizinkan
  `'unsafe-inline'`/`'unsafe-eval'` karena Filament/Livewire; ganti dengan nonce/hash sebelum
  produksi dan uji ulang panel.
- OCR default memakai Tesseract lokal (dokumen tidak keluar server). Jika memilih penyedia
  OCR pihak ketiga, wajib perjanjian pemrosesan data dan persetujuan subjek data.
- Belum ada 2FA untuk akun staf. Disarankan untuk Super Admin/Bendahara (Filament mendukung
  app authentication, belum diaktifkan agar alur login tidak berubah tanpa persetujuan pengurus).
- Retensi dokumen/audio dan prosedur penghapusan data pribadi masih menunggu keputusan pengurus.
- Uji penetrasi pihak ketiga belum dilakukan.

## 7. Pengembangan & pengujian
- Dilarang memakai KTP/KK/NIK asli. Gunakan nomor fiktif berawalan `9999`.
- Jangan commit `.env`, dump database, atau dokumen identitas.

## 8. Melaporkan kerentanan
Laporkan ke pengurus/pengelola sistem KDMP secara privat (kontak: *perlu diisi*).
