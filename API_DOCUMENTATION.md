# API_DOCUMENTATION — KDMP DIGITAL

Status Tahap 1: **belum ada endpoint API**. Aplikasi saat ini hanya memiliki
fondasi (layanan Core, migration, perintah Artisan).

## Rencana
- Prefix `/api/v1`, autentikasi Laravel Sanctum (token per perangkat), rate limiting per pengguna.
- Respons memakai API Resource; NIK/KK selalu tersamar.
- Endpoint transaksi (POS, distribusi LPG, penebusan pupuk) wajib header
  `Idempotency-Key`; permintaan berulang dengan kunci sama mengembalikan hasil pertama.
- Endpoint publik terbatas: cek status registrasi/kuota hanya untuk pemilik akun
  yang login — tidak ada pencarian publik berdasarkan NIK/KK.

## Integrasi eksternal
Tidak ada integrasi dengan sistem pemerintah (e-RDKK, i-Pubers, atau lainnya).
Adaptor hanya dibuat bila akses dan dokumentasi resmi tersedia. Sebelum itu,
data resmi masuk lewat impor CSV/Excel yang divalidasi dan dilacak sumbernya.

Dokumen ini diperbarui setiap kali endpoint ditambahkan.
