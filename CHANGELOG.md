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
