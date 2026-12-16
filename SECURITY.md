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
| Validasi MIME & ukuran file | ⏳ Tahap 3 (batas di `config/kdmp.php`) |
| RBAC, Policy, Middleware, kepemilikan data | ⏳ Tahap 2 |
| Rate limiting login & endpoint sensitif | ⏳ Tahap 2 |
| Riwayat login | ⏳ Tahap 2 |
| Idempotency + row locking transaksi | ⏳ Tahap 4–7 |
| Backup & restore | 📄 prosedur di DEPLOYMENT.md |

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

## 6. Pengembangan & pengujian
- Dilarang memakai KTP/KK/NIK asli. Gunakan nomor fiktif berawalan `9999`.
- Jangan commit `.env`, dump database, atau dokumen identitas.

## 7. Melaporkan kerentanan
Laporkan ke pengurus/pengelola sistem KDMP secara privat (kontak: *perlu diisi*).
