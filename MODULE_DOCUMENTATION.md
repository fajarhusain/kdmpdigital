# MODULE_DOCUMENTATION — KDMP DIGITAL

## Struktur

```
app/
├── Models/User.php                     # + Auditable, unit usaha, status aktif
├── Providers/ModuleServiceProvider.php # mendaftarkan modul dari config/kdmp.php
├── Modules/
│   ├── Core/                           # ✅ Tahap 1
│   │   ├── Concerns/Auditable.php
│   │   ├── Console/Commands/{CheckEnvironmentCommand,GenerateIdentityKeyCommand}.php
│   │   ├── Database/Migrations/        # 5 migration inti
│   │   ├── Database/Seeders/CoreSeeder.php
│   │   ├── Models/{AuditLog,BusinessUnit,Setting}.php
│   │   ├── Providers/CoreServiceProvider.php
│   │   └── Services/{AuditLogger,IdentityProtector,SettingService}.php
│   ├── Retail/ LPG/ Fertilizer/ Finance/ PublicPortal/ Reporting/ Integration/   # ⏳ README rencana
└── Services/{Inventory,Quota,OCR,Finance,Reporting}/                             # ⏳ layanan lintas modul
config/kdmp.php
```

## Menambah modul baru

1. Buat `app/Modules/<Nama>/Providers/<Nama>ServiceProvider.php` yang memanggil
   `loadMigrationsFrom`, `loadRoutesFrom`, `loadViewsFrom` sesuai kebutuhan.
2. Tambahkan provider ke `config/kdmp.php` → `modules` setelah tes lulus.
3. Tambahkan tes di `tests/Feature/<Nama>/`.

## Modul Core

### IdentityProtector
| Metode | Fungsi |
|---|---|
| `normalize($type, $value)` | Buang spasi/titik/strip; wajib 16 digit |
| `isValid($type, $value)` | Validasi tanpa exception |
| `encrypt($type, $value)` / `decrypt($cipher)` | Enkripsi dengan APP_KEY |
| `blindIndex($type, $value)` | HMAC-SHA256 hex 64; `$type` = `nik` atau `kk` |
| `mask($value)` | `9999********0001` |

### AuditLogger
`log($event, ?Model, $old, $new, ?$description, ?$userId)` → baris `audit_logs`.
Menyamarkan kunci di `kdmp.audit.redacted_keys` dan akhiran `_encrypted`, `_hash`,
`_token`, `_secret` secara rekursif. Mencatat IP, user agent, URL.

### Auditable (trait)
Model yang memakai trait ini otomatis mencatat `<model>.created|updated|deleted`.
Kolom dikecualikan lewat `protected array $auditExclude`.
Dipakai oleh: `User`, `BusinessUnit`.

### SettingService
`get('grup.kunci', $default)`, `set('grup.kunci', $nilai, ?$tipe, ?$deskripsi)`,
`all()`, `flush()`. Nilai bertipe; disimpan di cache selamanya dan dihapus saat
berubah; perubahan diaudit dalam transaksi dengan row lock.

### Perintah Artisan
| Perintah | Fungsi |
|---|---|
| `kdmp:check-environment` | Periksa PHP, ekstensi, zona waktu, bahasa, APP_KEY, kunci HMAC, database, disk privat, queue. Exit code ≠ 0 bila ada masalah kritis |
| `kdmp:identity-key [--force]` | Tulis `KDMP_IDENTITY_HMAC_KEY` ke `.env` tanpa menampilkannya |

## Modul berikutnya
Lihat README di tiap folder modul dan PROJECT_SPEC.md §7.
