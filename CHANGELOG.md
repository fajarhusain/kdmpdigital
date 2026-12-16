# CHANGELOG — KDMP DIGITAL

Format mengikuti Keep a Changelog. Tanggal dalam WIB.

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

### Diverifikasi
- Lint PHP 26 file; uji mandiri logika identitas & redaksi (14/14); uji installer.

### Belum diverifikasi
- `php artisan migrate --seed` dan `php artisan test` pada Laravel 12 sungguhan — jalankan di MacBook.
