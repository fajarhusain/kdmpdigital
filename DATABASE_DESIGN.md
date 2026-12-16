# DATABASE_DESIGN — KDMP DIGITAL

Database produksi: `kdmp_mangunrekso` (MySQL 8 / MariaDB 10.6+, `utf8mb4_unicode_ci`).
Tes: SQLite in-memory.

Konvensi:
- PK `id` BIGINT auto increment; FK `<tabel_tunggal>_id` dengan constraint.
- Uang: `DECIMAL(15,2)`. Kuantitas: `DECIMAL(12,3)` (pupuk kg) atau `INT` (tabung, pcs).
- Identitas: `nik_encrypted TEXT` + `nik_hash CHAR(64)` (blind index, UNIQUE bila wajib unik). Sama untuk `kk_*`.
- Transaksi bernilai hukum/keuangan: **tanpa soft delete**; dibatalkan lewat kolom status + tabel koreksi.
- Master data: soft delete bila sesuai.
- Setiap transaksi kritis punya `idempotency_key` UNIQUE.

Legenda status: ✅ dibuat di Tahap 1 · 🟦 bawaan Laravel · ⏳ rencana (kolom final ditetapkan saat tahapnya).

## 1. CORE

### users 🟦 + ✅ (kolom tambahan)
| Kolom | Tipe | Catatan |
|---|---|---|
| id, name, email (unique), email_verified_at, password, remember_token, timestamps | bawaan | |
| phone | varchar(20) null | |
| is_active | bool default true, index | Aktivasi/nonaktif akun |
| deactivated_at | timestamp null | |
| last_login_at | timestamp null | Tidak diaudit (terlalu sering) |

### business_units ✅
`id, code varchar(30) UNIQUE, name, description null, is_active, timestamps, deleted_at`
Seed: RETAIL, LPG, FERTILIZER, FINANCE.

### user_units ✅
`id, user_id FK→users cascade, business_unit_id FK→business_units restrict, is_primary, timestamps`
UNIQUE(user_id, business_unit_id).

### settings ✅
`id, group varchar(50), key varchar(100), value text null, type (string|int|decimal|bool|json), description, is_public, updated_by FK→users null, timestamps`
UNIQUE(group, key).

### audit_logs ✅ (append-only)
`id, user_id FK→users null, event varchar(100) idx, auditable_type/auditable_id (nullable morph, idx), old_values json, new_values json, description, ip_address varchar(45), user_agent varchar(255), url varchar(500), created_at idx`

### Tahap 2 ⏳
- `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` (spatie/laravel-permission).
- `login_histories`: user_id, ip, user_agent, successful, failure_reason, created_at.

```mermaid
erDiagram
  users ||--o{ user_units : ""
  business_units ||--o{ user_units : ""
  users ||--o{ audit_logs : "melakukan"
  users ||--o{ settings : "mengubah"
```

## 2. DATA MASYARAKAT ⏳ (Tahap 3)

| Tabel | Kolom kunci | Constraint |
|---|---|---|
| people | user_id null FK, nik_encrypted, nik_hash, full_name, birth_place, birth_date, gender, phone, address, village, district, regency, province, verification_status | UNIQUE(nik_hash) |
| families | kk_encrypted, kk_hash, head_person_id FK→people, address, verification_status, verified_by, verified_at | UNIQUE(kk_hash) |
| family_members | family_id FK, person_id FK, relationship | UNIQUE(family_id, person_id); satu orang satu KK aktif |
| documents | documentable morph, type (KTP/KK), disk, path, mime, size, sha256, uploaded_by | file di disk privat; UNIQUE(sha256, type) untuk deteksi unggahan ganda |
| ocr_results | document_id FK, status, engine, extracted json (terenkripsi), confidence decimal(5,2), reviewed_by, reviewed_at, corrected json | OCR tidak mengubah status verifikasi |
| person_change_logs | person_id, field, old/new (tersamar), reason, changed_by | Koreksi data |

## 3. MINIMARKET ⏳ (Tahap 4)

| Tabel | Kolom kunci |
|---|---|
| product_categories | name, parent_id, soft delete |
| units | code, name |
| products | category_id, unit_id, sku UNIQUE, barcode UNIQUE null, name, purchase_price, selling_price, min_stock, is_active, soft delete |
| suppliers | name, phone, address, soft delete |
| warehouses | code UNIQUE, name, business_unit_id |
| stock_balances | warehouse_id, product_id, quantity (CHECK ≥ 0), UNIQUE(warehouse_id, product_id) — baris yang dikunci saat mutasi |
| stock_movements | warehouse_id, product_id, type (in/out/transfer/adjust/sale/return), quantity, balance_after, reference morph, created_by |
| purchase_orders / purchase_order_items | supplier_id, number UNIQUE, status, total |
| goods_receipts / goods_receipt_items | purchase_order_id, number UNIQUE, received_by |
| sales / sale_items / sale_payments | number UNIQUE, idempotency_key UNIQUE, cashier_id, subtotal, discount, discount_approved_by, total, status; item: price & cost snapshot |
| sales_returns / sales_return_items | sale_id, approved_by |
| stock_opnames / stock_opname_items | system_qty, counted_qty, difference |

## 4. LPG ⏳ (Tahap 5–6)

| Tabel | Kolom kunci |
|---|---|
| lpg_registrations | registration_number UNIQUE, family_id FK, applicant_person_id, status (draft/submitted/verified/rejected/suspended), verified_by, verified_at, rejection_reason |
| lpg_quota_policies | name, max_cylinders (default 1), period_days (default 7), starts_at, ends_at null, is_active, created_by — hanya satu aktif pada satu waktu |
| lpg_quota_usage | family_id, policy_id, window_start, used — baris yang dikunci saat distribusi |
| lpg_products | name, unit_price, is_active |
| lpg_stock_movements | type, quantity, balance_after, reference morph |
| lpg_distributions | number UNIQUE, idempotency_key UNIQUE, registration_id, family_id, quantity, unit_price, total, officer_id, status (valid/cancelled), distributed_at |
| lpg_distribution_corrections | distribution_id, action, reason, approved_by — tidak ada penghapusan |

## 5. PUPUK ⏳ (Tahap 7)

| Tabel | Kolom kunci |
|---|---|
| farmer_groups | name, village, leader_name |
| farmers | person_id FK, farmer_group_id, registration_number, erdkk_reference, verification_status |
| farmer_lands | farmer_id, area_ha decimal(8,4), location, commodity_id, planting_period |
| commodities | name |
| fertilizers | name, unit, unit_price, supplier_id |
| allocation_periods | name, starts_on, ends_on, source_reference |
| farmer_allocations | farmer_id, fertilizer_id, period_id, allocated_qty, redeemed_qty, source_reference, import_batch_id, verification_status; UNIQUE(farmer_id, fertilizer_id, period_id); CHECK redeemed ≤ allocated |
| fertilizer_distributions / _items | number UNIQUE, idempotency_key UNIQUE, farmer_id, officer_id, status |
| fertilizer_stock_movements | fertilizer_id, type, quantity, balance_after |

## 6. KEUANGAN ⏳ (Tahap 9)

| Tabel | Kolom kunci |
|---|---|
| chart_of_accounts | code UNIQUE, name, type (asset/liability/equity/revenue/expense), normal_balance |
| cash_accounts | account_id, name, type (cash/bank), bank_name, account_number_masked |
| journal_entries | number UNIQUE, date, source morph, description, status (posted/reversed), posted_by |
| journal_lines | journal_entry_id, account_id, debit, credit (salah satu > 0) — total entri wajib seimbang, diperiksa di service + tes |
| expenses | date, category, amount, cash_account_id, journal_entry_id |
| payments | payable morph, amount, method, cash_account_id |

## 7. PORTAL ⏳ (Tahap 8)
`announcements`, `complaints` (user_id, subject, body, status), `complaint_replies`, `notifications` (bawaan Laravel).

## 8. INTEGRASI ⏳
`external_references` (source, external_id, referenceable morph), `integration_logs` (source, direction, status, summary tanpa data pribadi), `sync_jobs`, `import_batches` (source, file_sha256, imported_by, rows_total/valid/invalid, status).

## 9. Urutan migration

Migration dipisah per tabel dan diberi awalan tanggal sesuai ketergantungan:
Core (users → business_units → user_units → settings → audit_logs) →
Data masyarakat → Minimarket → LPG → Pupuk → Keuangan → Portal → Integrasi.
