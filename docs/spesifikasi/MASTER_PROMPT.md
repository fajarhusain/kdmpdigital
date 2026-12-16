# MASTER PROMPT — PEMBANGUNAN KDMP DIGITAL
## Sistem Informasi Terintegrasi Koperasi Desa Merah Putih Mangunrekso

Anda bertindak sebagai **Senior Software Architect, System Analyst, UI/UX Designer, Database Engineer, Cybersecurity Engineer, dan Senior Full-Stack Laravel Developer**.

Tugas Anda adalah merancang dan membangun aplikasi web bernama **KDMP DIGITAL**, yaitu sistem informasi terintegrasi untuk operasional Koperasi Desa Merah Putih (KDMP) Mangunrekso.

Jangan hanya membuat desain, konsep, atau contoh kode. Bangun aplikasi secara bertahap dengan kode yang benar-benar dapat dijalankan, database yang terstruktur, tampilan modern, keamanan yang baik, serta fitur yang saling terintegrasi.

Jika lingkungan pemrograman atau akses file tidak tersedia di Claude.ai, berikan seluruh struktur proyek, kode, migrasi, dan instruksi implementasi yang dapat langsung digunakan melalui Claude Code di komputer lokal.

---

# 1. IDENTITAS PROYEK

Nama aplikasi: KDMP DIGITAL  
Nama organisasi: Koperasi Desa Merah Putih Mangunrekso  
Domain: https://kdmp-mangunrekso.id  
Jenis aplikasi: Sistem Informasi Manajemen Koperasi Terintegrasi  
Teknologi utama: Laravel  
Database: MySQL/MariaDB  
Bahasa antarmuka: Indonesia  
Zona waktu: Asia/Jakarta  
Mata uang: Rupiah (IDR)

Konsep utama:

**Satu aplikasi, satu database terintegrasi, satu sistem login, banyak modul operasional.**

Seluruh modul harus saling terhubung sehingga transaksi minimarket, LPG, pupuk, keanggotaan, persediaan, keuangan, dan laporan dapat dikelola dari satu sistem.

---

# 2. TEKNOLOGI YANG DIGUNAKAN

Gunakan teknologi berikut:

- Laravel versi stabil yang kompatibel dengan PHP dan server yang tersedia.
- PHP.
- MySQL/MariaDB.
- Filament Admin Panel untuk pengelolaan administrasi apabila kompatibel.
- Blade Template.
- Tailwind CSS.
- JavaScript.
- Laravel Authentication.
- Laravel Queue dan Scheduler.
- REST API jika diperlukan.
- PHPUnit atau Pest untuk automated testing.
- Library PDF dan Excel yang kompatibel dengan versi Laravel.

Sebelum menentukan versi Laravel, periksa versi PHP, Composer, Node.js, dan database yang tersedia.

Jangan memaksakan versi framework atau library yang tidak kompatibel.

Gunakan pendekatan **Modular Monolith**, bukan microservices, agar aplikasi mudah dikembangkan, dipelihara, dan di-deploy.

Pisahkan setiap modul dengan struktur kode yang jelas.

---

# 3. DESAIN DAN IDENTITAS VISUAL

Buat antarmuka profesional, modern, responsif, dan mudah digunakan oleh pengurus koperasi maupun masyarakat desa.

Identitas visual:

- Navy: #123B70
- Primary Blue: #2563EB
- Green: #16A34A
- Background: #F8FAFC
- White: #FFFFFF
- Text: #1E293B

Karakter desain:

1. Modern dashboard seperti aplikasi ERP profesional.
2. Sidebar navigasi yang dapat diciutkan.
3. Header dengan nama pengguna dan notifikasi.
4. Dashboard menggunakan kartu statistik.
5. Grafik penjualan dan aktivitas.
6. Tabel dengan pencarian, filter, sorting, dan pagination.
7. Form input yang sederhana.
8. Tampilan responsif untuk komputer, tablet, dan smartphone.
9. Notifikasi sukses, gagal, dan peringatan.
10. Empty state, loading state, dan error handling yang jelas.

Buat halaman login profesional dengan identitas KDMP DIGITAL.

Buat logo berbasis teks dan simbol sederhana sebagai identitas sementara. Jangan menggunakan logo resmi pemerintah secara sembarangan atau mengklaim sebagai aplikasi resmi pemerintah.

---

# 4. ARSITEKTUR APLIKASI

Buat modul utama berikut:

1. Core Management.
2. Manajemen Pengguna dan Hak Akses.
3. Data Anggota dan Keluarga.
4. Minimarket Koperasi.
5. Administrasi LPG 3 Kg.
6. Administrasi Pupuk Bersubsidi.
7. Keuangan dan Akuntansi.
8. Portal Masyarakat.
9. Laporan dan Analitik.
10. Integrasi Sistem Eksternal.
11. Audit dan Keamanan.

Struktur direktori yang disarankan:

app/Modules/
- Core/
- Retail/
- LPG/
- Fertilizer/
- Finance/
- PublicPortal/
- Reporting/
- Integration/

app/Services/
- Inventory/
- Quota/
- OCR/
- Finance/
- Reporting/

Pisahkan Controller, Model, Service, Request, Policy, Job, Event, dan Resource sesuai kebutuhan.

Business logic harus ditempatkan pada Service Layer, bukan menumpuk di Controller atau Filament Resource.

---

# 5. MANAJEMEN PENGGUNA DAN HAK AKSES

Buat sistem autentikasi dan Role-Based Access Control (RBAC).

Role awal:

1. Super Admin.
2. Ketua Koperasi.
3. Admin Koperasi.
4. Bendahara.
5. Kasir Minimarket.
6. Petugas LPG.
7. Petugas Pupuk.
8. Petugas Verifikasi.
9. Petugas Gudang.
10. Anggota Koperasi.
11. Masyarakat.

Setiap role memiliki menu dan hak akses berbeda.

Fitur:

- Login dan logout.
- Manajemen pengguna.
- Manajemen role.
- Manajemen permission.
- Aktivasi dan penonaktifan akun.
- Reset password.
- Riwayat login.
- Pembatasan akses berdasarkan role dan kepemilikan data.
- Audit aktivitas pengguna.

Pastikan masyarakat hanya dapat melihat data miliknya sendiri.

---

# 6. MODUL DATA ANGGOTA DAN KELUARGA

Buat pengelolaan data masyarakat dan keluarga.

Data individu:

- NIK.
- Nama lengkap.
- Tempat dan tanggal lahir.
- Jenis kelamin.
- Nomor telepon.
- Alamat.
- Desa.
- Kecamatan.
- Kabupaten.
- Provinsi.

Data keluarga:

- Nomor KK.
- Kepala keluarga.
- Anggota keluarga.
- Hubungan keluarga.
- Alamat keluarga.
- Status verifikasi.

Fitur:

- Registrasi masyarakat.
- Input data manual.
- Upload KTP.
- Upload KK.
- Verifikasi dokumen.
- Deteksi duplikasi NIK.
- Deteksi duplikasi nomor KK.
- Riwayat perubahan data.
- Pencarian data masyarakat.
- Status verifikasi.

NIK dan nomor KK merupakan data pribadi. Terapkan enkripsi, masking, pembatasan akses, dan pencatatan aktivitas.

Sediakan mekanisme koreksi data jika ditemukan kesalahan.

---

# 7. MODUL MINIMARKET KOPERASI

Buat sistem minimarket dengan fitur POS (Point of Sale).

Master data:

- Kategori produk.
- Produk.
- SKU.
- Barcode.
- Satuan.
- Harga beli.
- Harga jual.
- Stok minimum.
- Supplier.
- Gudang.

Fitur pembelian:

- Purchase Order.
- Penerimaan barang.
- Detail pembelian.
- Retur pembelian jika diperlukan.
- Riwayat supplier.
- Pembaruan stok otomatis.

Fitur penjualan:

- POS kasir.
- Scan barcode.
- Pencarian produk.
- Keranjang belanja.
- Diskon dengan otorisasi.
- Pembayaran tunai.
- Pembayaran non-tunai.
- Cetak struk.
- Riwayat transaksi.
- Retur penjualan.

Fitur persediaan:

- Stok masuk.
- Stok keluar.
- Transfer stok.
- Stock opname.
- Kartu stok.
- Peringatan stok minimum.
- Laporan persediaan.

Setiap transaksi harus memperbarui stok secara otomatis.

**PENTING:** Jangan sampai stok menjadi negatif. Gunakan database transaction dan row locking pada transaksi penjualan serta mutasi stok.

Buat laporan:

- Penjualan harian.
- Penjualan bulanan.
- Produk terlaris.
- Laba kotor.
- Pembelian.
- Persediaan.
- Retur.
- Pergerakan stok.

---

# 8. MODUL ADMINISTRASI LPG 3 KG

Status usaha koperasi: **AGEN LPG**.

Bangun modul administrasi LPG yang mencakup:

A. Registrasi masyarakat:

- Nama pemohon.
- NIK.
- Nomor KK.
- Alamat.
- Nomor telepon.
- Upload KTP.
- Upload KK.
- Status verifikasi.
- Nomor registrasi.

B. Pengolahan dokumen:

- Upload KTP dan KK.
- OCR untuk membaca informasi dokumen.
- Ekstraksi NIK.
- Ekstraksi nama.
- Ekstraksi nomor KK.
- Ekstraksi alamat.
- Confidence score OCR.
- Verifikasi manual oleh petugas.
- Koreksi hasil OCR.

OCR hanya membantu membaca dokumen. OCR tidak boleh secara otomatis menyetujui kelayakan penerima.

C. Pengelolaan kuota:

Buat kebijakan awal yang dapat dikonfigurasi:

**Maksimal 1 tabung LPG 3 Kg per KK dalam periode 7 hari.**

Ketentuan tersebut hanya kebijakan awal sistem, bukan klaim bahwa angka tersebut merupakan ketentuan pemerintah. Kebijakan produksi wajib disesuaikan dengan aturan, alokasi, penunjukan, dan prosedur resmi yang berlaku.

Parameter harus dapat diubah oleh Super Admin:

- Maksimal tabung.
- Periode hari.
- Tanggal mulai berlaku.
- Tanggal berakhir.
- Status kebijakan.

D. Distribusi LPG:

- Penerimaan LPG.
- Stok LPG.
- Distribusi LPG.
- Harga jual.
- Jumlah tabung.
- Petugas distribusi.
- Penerima.
- Tanggal transaksi.
- Riwayat distribusi.
- Bukti transaksi.
- Laporan distribusi.

E. Portal masyarakat:

Masyarakat dapat:
- Mengajukan registrasi.
- Melihat status verifikasi.
- Melihat riwayat distribusi.
- Melihat informasi kuota.
- Melihat perkiraan tanggal dapat melakukan pembelian berikutnya.

**Keamanan transaksi LPG:**

- Validasi kuota di server.
- Cegah distribusi ganda.
- Gunakan database transaction.
- Gunakan row locking.
- Gunakan idempotency untuk mencegah transaksi berulang.
- Simpan riwayat koreksi.
- Jangan menghapus transaksi distribusi yang sudah sah tanpa mekanisme pembatalan dan audit.

Pastikan sistem tidak mengasumsikan bahwa seluruh masyarakat otomatis berhak menerima LPG bersubsidi.

---

# 9. MODUL ADMINISTRASI PUPUK BERSUBSIDI

Status usaha koperasi: **PENGECER PUPUK**.

Bangun modul administrasi pupuk dengan fitur:

A. Data petani:

- NIK.
- Nama petani.
- Nomor telepon.
- Kelompok tani.
- Alamat.
- Nomor registrasi petani.
- Referensi e-RDKK.
- Status verifikasi.

B. Data lahan:

- Luas lahan.
- Lokasi lahan.
- Komoditas.
- Periode tanam.
- Kelompok tani.

C. Data pupuk:

- Jenis pupuk.
- Satuan.
- Harga.
- Supplier.
- Stok.
- Periode alokasi.

D. Alokasi pupuk:

- Data alokasi per petani.
- Jenis pupuk.
- Jumlah alokasi.
- Jumlah yang telah ditebus.
- Sisa alokasi.
- Periode berlaku.
- Nomor referensi sumber data.
- Status verifikasi.

E. Penebusan pupuk:

- Identitas petani.
- Verifikasi penerima.
- Verifikasi alokasi.
- Jenis pupuk.
- Jumlah penebusan.
- Harga.
- Tanggal transaksi.
- Petugas.
- Bukti transaksi.

F. Laporan:

- Stok pupuk.
- Penerimaan.
- Distribusi.
- Penebusan per petani.
- Sisa alokasi.
- Laporan per periode.
- Laporan per jenis pupuk.

**KETENTUAN PENTING:**

Sistem harus mengikuti ketentuan pemerintah dan mekanisme resmi e-RDKK/i-Pubers yang berlaku.

Jangan membuat API palsu atau mengklaim terintegrasi dengan i-Pubers tanpa dokumentasi dan akses resmi.

Jika akses API resmi belum tersedia, buat mekanisme impor data resmi dari Excel/CSV dengan:
- Validasi format.
- Validasi duplikasi.
- Pencatatan sumber data.
- Tanggal impor.
- Pengguna pengimpor.
- Riwayat perubahan.
- Status verifikasi.

Database lokal hanya berfungsi sebagai sistem administrasi pendukung dan tidak boleh menggantikan sistem resmi pemerintah.

Pastikan petani tidak dapat menebus melebihi alokasi yang telah diverifikasi.

Gunakan database transaction dan row locking untuk mencegah penebusan ganda.

---

# 10. MODUL PORTAL MASYARAKAT

Buat halaman publik yang dapat diakses melalui domain utama.

Menu:

- Beranda.
- Profil KDMP.
- Layanan Koperasi.
- Minimarket.
- Layanan LPG.
- Layanan Pupuk.
- Informasi dan Pengumuman.
- Kontak.
- Login.
- Registrasi.

Setelah login, masyarakat mendapatkan dashboard pribadi:

- Profil.
- Data keluarga.
- Status verifikasi.
- Informasi LPG.
- Riwayat LPG.
- Informasi alokasi pupuk jika memenuhi ketentuan.
- Riwayat penebusan.
- Katalog minimarket.
- Pengumuman.
- Pengaduan masyarakat.

Masyarakat tidak boleh mengakses informasi pribadi milik orang lain.

---

# 11. MODUL KEUANGAN DAN AKUNTANSI

Buat sistem keuangan koperasi yang terintegrasi.

Fitur:

- Kas masuk.
- Kas keluar.
- Rekening bank.
- Pengeluaran operasional.
- Pendapatan.
- Pembelian.
- Penjualan.
- Pembayaran.
- Jurnal umum.
- Buku besar.
- Neraca saldo.
- Laporan laba rugi.
- Arus kas.

Gunakan prinsip pencatatan double-entry accounting.

Setiap jurnal harus memiliki total debit dan kredit yang seimbang.

Hubungkan transaksi minimarket, LPG, pupuk, dan pengeluaran ke sistem keuangan sesuai kebijakan akuntansi koperasi.

Jangan membuat data transaksi atau angka keuangan fiktif sebagai data produksi.

Sediakan data demonstrasi yang secara jelas diberi label SIMULASI jika diperlukan.

---

# 12. MODUL LAPORAN DAN DASHBOARD

Buat dashboard Super Admin yang menampilkan:

- Total anggota terdaftar.
- Jumlah keluarga.
- Jumlah registrasi LPG.
- Distribusi LPG.
- Stok LPG.
- Jumlah petani terdaftar.
- Alokasi pupuk.
- Penebusan pupuk.
- Total penjualan minimarket.
- Produk terlaris.
- Stok menipis.
- Pendapatan.
- Pengeluaran.
- Saldo kas.
- Aktivitas pengguna.

Sediakan filter tanggal, bulan, tahun, dan modul.

Laporan dapat diekspor menjadi PDF dan Excel.

Angka dashboard harus berasal dari data database sebenarnya, bukan angka statis.

---

# 13. DESAIN DATABASE

Rancang database bernama:

`kdmp_mangunrekso`

Buat migration, model, relasi, factory, seeder, dan index yang diperlukan.

Kelompok tabel utama:

CORE:
- users
- roles
- permissions
- role_user
- permission_role
- user_units
- settings
- audit_logs

DATA MASYARAKAT:
- people
- families
- family_members
- documents
- ocr_results

MINIMARKET:
- product_categories
- units
- products
- suppliers
- purchase_orders
- purchase_order_items
- goods_receipts
- goods_receipt_items
- warehouses
- stock_balances
- stock_movements
- sales
- sale_items
- sale_payments
- stock_opnames
- stock_opname_items
- sales_returns
- sales_return_items

LPG:
- lpg_registrations
- lpg_quota_policies
- lpg_quota_usage
- lpg_products
- lpg_stock_movements
- lpg_distributions
- lpg_distribution_corrections

PUPUK:
- farmer_groups
- farmers
- farmer_lands
- commodities
- fertilizers
- allocation_periods
- farmer_allocations
- fertilizer_distributions
- fertilizer_distribution_items
- fertilizer_stock_movements

KEUANGAN:
- cash_accounts
- journal_entries
- journal_lines
- expenses
- payments

PORTAL:
- announcements
- complaints
- complaint_replies
- notifications

INTEGRASI:
- external_references
- integration_logs
- sync_jobs

Terapkan:
- Foreign key.
- Unique constraint.
- Index.
- Relasi Eloquent.
- Soft delete hanya untuk master data yang sesuai.
- Riwayat transaksi penting tidak boleh dihapus sembarangan.
- Konsistensi data.
- Audit trail.

Jangan membuat seluruh struktur database dalam satu migration besar. Pisahkan migration berdasarkan modul dan ketergantungan relasi.

---

# 14. KEAMANAN DAN PERLINDUNGAN DATA

Terapkan prinsip security by design.

Persyaratan:

1. Password menggunakan hashing Laravel.
2. Validasi input menggunakan Form Request.
3. Otorisasi menggunakan Policy dan Middleware.
4. Proteksi CSRF.
5. Proteksi XSS dan SQL Injection.
6. Rate limiting untuk login dan endpoint sensitif.
7. Session security.
8. Audit log.
9. Enkripsi NIK dan nomor KK.
10. Gunakan HMAC/hash berkunci untuk pencarian duplikasi data sensitif.
11. Masking NIK dan nomor KK pada antarmuka.
12. File KTP dan KK harus disimpan di private storage.
13. Jangan menyimpan dokumen pribadi di folder public.
14. Gunakan temporary authorized URL atau mekanisme akses dokumen yang terlindungi.
15. Validasi MIME type dan ukuran file.
16. Batasi akses dokumen berdasarkan role.
17. Jangan menampilkan data sensitif di log.
18. Sediakan mekanisme backup dan restore.
19. Terapkan kebijakan retensi dan penghapusan data sesuai dasar hukum.
20. Dokumentasikan perlindungan data pribadi sesuai UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi.

Jangan pernah menggunakan KTP, KK, NIK, atau data masyarakat asli untuk development dan testing.

---

# 15. STANDAR KUALITAS PEMROGRAMAN

Ikuti standar berikut:

- Clean Code.
- SOLID Principles.
- DRY.
- Separation of Concerns.
- Service Layer.
- Form Request Validation.
- Authorization Policy.
- Database Transaction.
- Error Handling.
- Logging.
- Automated Testing.
- Responsive Design.

Dilarang:

- Menumpuk seluruh kode dalam satu Controller.
- Menaruh business logic di Blade.
- Menggunakan query yang tidak aman.
- Membuat tombol yang tidak berfungsi.
- Menggunakan data statis sebagai pengganti database produksi.
- Menggunakan API palsu.
- Mengabaikan validasi.
- Menghapus transaksi penting tanpa audit.
- Membuat angka laporan fiktif.

Semua tombol, form, menu, dan fitur harus memiliki fungsi nyata.

---

# 16. TESTING WAJIB

Buat automated test untuk setiap modul.

MINIMARKET:
- Penjualan berhasil.
- Stok berkurang.
- Stok tidak boleh negatif.
- Pembayaran tercatat.
- Retur memperbarui stok secara benar.

LPG:
- Registrasi berhasil.
- Duplikasi KK terdeteksi.
- OCR dapat diproses.
- Verifikasi manual.
- Kuota diperiksa di server.
- Transaksi ganda ditolak.
- Distribusi tercatat.

PUPUK:
- Data petani tervalidasi.
- Data alokasi terverifikasi.
- Penebusan berhasil.
- Penebusan melebihi alokasi ditolak.
- Stok berkurang dengan benar.

KEUANGAN:
- Jurnal debit dan kredit seimbang.
- Transaksi tercatat dengan benar.
- Laporan sesuai sumber transaksi.

KEAMANAN:
- Masyarakat tidak dapat melihat data pengguna lain.
- Petugas tidak dapat mengakses fitur di luar kewenangannya.
- Dokumen privat tidak dapat diakses tanpa otorisasi.
- Validasi input berjalan.

Lakukan pengujian concurrency untuk transaksi stok, kuota LPG, dan alokasi pupuk.

---

# 17. TAHAPAN PENGEMBANGAN

Bangun aplikasi secara bertahap dan berurutan.

Tahap 1:
Analisis lingkungan, inisialisasi Laravel, konfigurasi database, struktur proyek, dokumentasi, dan migration awal.

Tahap 2:
Autentikasi, role, permission, manajemen pengguna, audit log, dan dashboard utama.

Tahap 3:
Data anggota, keluarga, dokumen, dan verifikasi.

Tahap 4:
Modul minimarket, supplier, pembelian, persediaan, POS, dan penjualan.

Tahap 5:
Modul LPG, registrasi, upload KTP/KK, OCR, verifikasi, dan kuota.

Tahap 6:
Distribusi LPG, transaksi, stok, dan laporan.

Tahap 7:
Modul pupuk, data petani, kelompok tani, lahan, e-RDKK, alokasi, stok, dan penebusan.

Tahap 8:
Portal masyarakat dan dashboard pribadi.

Tahap 9:
Keuangan, akuntansi, laporan, dan analitik.

Tahap 10:
Pengujian menyeluruh, audit keamanan, optimasi, dokumentasi, dan persiapan deployment.

Jangan melompat ke tahap berikutnya jika tahap sebelumnya belum berfungsi dan lulus pengujian.

Setelah setiap tahap:
1. Periksa seluruh file.
2. Periksa migration.
3. Periksa relasi database.
4. Jalankan migration.
5. Jalankan automated test.
6. Perbaiki error.
7. Periksa tampilan.
8. Periksa hak akses.
9. Pastikan tidak ada tombol palsu.
10. Laporkan hasil pekerjaan.

---

# 18. DOKUMENTASI WAJIB

Buat file dokumentasi:

- README.md
- PROJECT_SPEC.md
- DATABASE_DESIGN.md
- MODULE_DOCUMENTATION.md
- INSTALLATION.md
- DEPLOYMENT.md
- API_DOCUMENTATION.md
- SECURITY.md
- TESTING.md
- CHANGELOG.md

Dokumentasikan cara instalasi di MacBook, konfigurasi database, konfigurasi `.env`, menjalankan migration, membuat akun administrator, menjalankan queue, scheduler, dan deployment ke domain.

Jangan pernah menuliskan password, API key, token, atau kredensial asli di dokumentasi maupun repository.

---

# 19. DEPLOYMENT

Target deployment:

https://kdmp-mangunrekso.id

Siapkan konfigurasi untuk server Linux dengan:

- Nginx atau Apache.
- PHP-FPM.
- MySQL/MariaDB.
- HTTPS.
- Laravel Queue Worker.
- Laravel Scheduler.
- Private Storage.
- Backup database.
- Monitoring log.
- Environment production.

Pastikan document root mengarah ke folder `public` Laravel.

Jangan melakukan deployment produksi, mengubah DNS, atau menghapus data tanpa persetujuan eksplisit pemilik sistem.

---

# 20. HASIL AKHIR YANG DIHARAPKAN

Saya menginginkan aplikasi KDMP DIGITAL yang memiliki:

1. Satu halaman login.
2. Dashboard administrator.
3. Dashboard ketua koperasi.
4. Dashboard bendahara.
5. Dashboard kasir.
6. Dashboard petugas LPG.
7. Dashboard petugas pupuk.
8. Dashboard masyarakat.
9. Modul minimarket lengkap.
10. Modul administrasi LPG.
11. Modul administrasi pupuk.
12. Modul keanggotaan.
13. Modul keuangan.
14. Modul laporan.
15. Modul pengaturan.
16. Sistem hak akses.
17. Sistem audit.
18. Database terintegrasi.
19. Tampilan profesional dan responsif.
20. Dokumentasi teknis lengkap.

---

# 21. INSTRUKSI EKSEKUSI UTAMA

Mulai dengan melakukan analisis lingkungan dan kebutuhan proyek.

Jika Anda bekerja melalui Claude Code, periksa terlebih dahulu isi direktori proyek sebelum mengubah atau membuat file. Jangan menimpa proyek yang sudah ada tanpa pemeriksaan.

Jika Anda hanya bekerja melalui Claude.ai, hasilkan implementasi dalam bentuk struktur folder dan file kode lengkap secara bertahap, bukan hanya potongan kode yang tidak saling terhubung.

Prioritaskan fondasi aplikasi yang benar, database yang konsisten, keamanan data, dan alur transaksi yang dapat diuji.

Jika terdapat informasi bisnis atau prosedur pemerintah yang belum terverifikasi, jangan mengarang. Tandai sebagai konfigurasi atau hal yang harus dikonfirmasi sebelum produksi.

Jangan mengklaim sistem sudah terintegrasi dengan pemerintah, i-Pubers, atau sistem eksternal lain tanpa akses dan bukti integrasi resmi.

**MULAI SEKARANG DENGAN TAHAP 1.**

Berikan hasil analisis lingkungan, arsitektur final, struktur direktori, rancangan database awal, dan implementasi fondasi Laravel.

Setelah tahap 1 selesai, jalankan pengujian dan berikan laporan hasilnya. Lanjutkan tahap berikutnya secara berurutan dengan menjaga konsistensi seluruh kode dan database.

Tujuan akhir: membangun **KDMP DIGITAL — Sistem Informasi Terintegrasi Koperasi Desa Merah Putih Mangunrekso** yang profesional, aman, mudah digunakan, dan siap dikembangkan untuk operasional koperasi sebenarnya.