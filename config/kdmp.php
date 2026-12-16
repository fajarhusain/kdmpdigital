<?php

use App\Modules\Core\Providers\CoreServiceProvider;
use App\Modules\Fertilizer\Providers\FertilizerServiceProvider;
use App\Modules\Finance\Providers\FinanceServiceProvider;
use App\Modules\LPG\Providers\LpgServiceProvider;
use App\Modules\PublicPortal\Providers\PublicPortalServiceProvider;
use App\Modules\Retail\Providers\RetailServiceProvider;

/*
|--------------------------------------------------------------------------
| Konfigurasi KDMP DIGITAL
|--------------------------------------------------------------------------
|
| Konfigurasi aplikasi yang khusus untuk KDMP DIGITAL Mangunrekso.
| Nilai rahasia (kunci HMAC identitas) WAJIB berasal dari .env dan
| tidak boleh ditulis di file ini atau di repository.
|
*/

return [

    'name' => env('KDMP_APP_NAME', 'KDMP DIGITAL'),

    'organization' => 'Koperasi Desa Merah Putih Mangunrekso',

    'currency' => 'IDR',

    /*
    | Modul yang aktif. Setiap modul mendaftarkan ServiceProvider sendiri.
    | Modul baru ditambahkan ke daftar ini hanya setelah tahapnya selesai
    | dan lulus pengujian, agar tidak ada modul/menu palsu.
    */
    'modules' => [
        CoreServiceProvider::class,
        RetailServiceProvider::class,
        LpgServiceProvider::class,
        FertilizerServiceProvider::class,
        PublicPortalServiceProvider::class,
        FinanceServiceProvider::class,
        // Tahap 9: App\Modules\Reporting\Providers\ReportingServiceProvider::class,
    ],

    /*
    | Perlindungan data identitas (NIK, nomor KK).
    | - Nilai asli dienkripsi dengan APP_KEY (Laravel Encrypter, AES-256-CBC + MAC).
    | - Deteksi duplikasi memakai HMAC-SHA256 dengan kunci TERPISAH dari APP_KEY.
    | Kunci dibuat dengan: php artisan kdmp:identity-key
    | PERINGATAN: mengganti kunci HMAC membuat seluruh blind index lama tidak cocok.
    */
    'identity' => [
        'hmac_key' => env('KDMP_IDENTITY_HMAC_KEY'),
        'min_key_bytes' => 32,
    ],

    /*
    | Dokumen pribadi (KTP, KK) disimpan di disk privat.
    | Disk 'local' Laravel 11+ berakar di storage/app/private (tidak publik).
    */
    'documents' => [
        'disk' => env('KDMP_DOCUMENT_DISK', 'local'),
        'directory' => 'identity-documents',
        'max_kb' => (int) env('KDMP_DOCUMENT_MAX_KB', 4096),
        'mimes' => ['jpg', 'jpeg', 'png', 'pdf'],
        'temporary_url_minutes' => 5,
    ],

    /*
    | Kebijakan awal LPG (kebijakan operasional koperasi, BUKAN ketentuan
    | pemerintah). Dapat diubah Super Admin lewat tabel lpg_quota_policies.
    */
    'lpg' => [
        'default_max_cylinders' => (int) env('KDMP_LPG_MAX_CYLINDERS', 1),
        'default_period_days' => (int) env('KDMP_LPG_PERIOD_DAYS', 7),
    ],

    /*
    | Backup terenkripsi (perintah kdmp:backup / kdmp:restore).
    */
    'backup' => [
        'retention_days' => (int) env('KDMP_BACKUP_RETENTION_DAYS', 14),
    ],

    /*
    | Pemetaan akun untuk jurnal otomatis (kode pada chart_of_accounts).
    */
    'finance' => [
        'mapping' => [
            'cash' => '1-1001',
            'inventory_retail' => '1-1101',
            'inventory_lpg' => '1-1102',
            'inventory_fertilizer' => '1-1103',
            'payable' => '2-1001',
            'sales_retail' => '4-1001',
            'sales_lpg' => '4-1002',
            'sales_fertilizer' => '4-1003',
            'sales_discount' => '4-2001',
            'cogs_retail' => '5-1001',
            'cogs_lpg' => '5-1002',
            'cogs_fertilizer' => '5-1003',
            'other_income' => '7-1001',
        ],
    ],

    /*
    | OCR dokumen identitas. Default memakai Tesseract lokal agar dokumen
    | tidak dikirim ke pihak ketiga. 'fake' hanya untuk pengembangan/tes.
    */
    'ocr' => [
        'driver' => env('KDMP_OCR_DRIVER', 'tesseract'),
        'tesseract_binary' => env('KDMP_TESSERACT_BINARY', 'tesseract'),
        'tesseract_language' => env('KDMP_TESSERACT_LANGUAGE', 'ind'),
        'timeout' => (int) env('KDMP_OCR_TIMEOUT', 60),
        'fake_fields' => [],
    ],

    /*
    | Kunci yang selalu disamarkan di audit log (dibandingkan tanpa
    | membedakan huruf besar/kecil). Akhiran _encrypted dan _hash juga
    | selalu disamarkan.
    */
    'audit' => [
        'redacted_keys' => [
            'password',
            'password_confirmation',
            'remember_token',
            'token',
            'api_key',
            'secret',
            'nik',
            'kk_number',
            'no_kk',
            'nomor_kk',
        ],
        'redacted_suffixes' => ['_encrypted', '_hash', '_token', '_secret'],
    ],

];
