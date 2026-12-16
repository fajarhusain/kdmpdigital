<?php

namespace App\Modules\Core\Database\Seeders;

use App\Modules\Core\Models\BusinessUnit;
use App\Modules\Core\Models\Setting;
use App\Modules\Core\Services\SettingService;
use Illuminate\Database\Seeder;

/**
 * Data referensi inti. Aman dijalankan berulang (idempotent).
 *
 * Hanya berisi fakta yang sudah diketahui dari spesifikasi proyek.
 * Data yang belum diketahui (alamat, telepon, nomor badan hukum)
 * sengaja dikosongkan dan WAJIB diisi pengurus sebelum produksi.
 */
class CoreSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            [BusinessUnit::RETAIL, 'Minimarket Koperasi', 'Gerai ritel/minimarket KDMP.'],
            [BusinessUnit::LPG, 'Agen LPG 3 Kg', 'Administrasi agen LPG 3 kg.'],
            [BusinessUnit::FERTILIZER, 'Pengecer Pupuk Bersubsidi', 'Administrasi pengecer pupuk bersubsidi.'],
            [BusinessUnit::FINANCE, 'Keuangan', 'Keuangan dan akuntansi koperasi.'],
        ];

        foreach ($units as [$code, $name, $description]) {
            BusinessUnit::query()->firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'description' => $description, 'is_active' => true],
            );
        }

        $settings = [
            // grup, kunci, nilai, tipe, deskripsi, publik
            ['organisasi', 'nama_aplikasi', 'KDMP DIGITAL', 'string', 'Nama aplikasi', true],
            ['organisasi', 'nama', 'Koperasi Desa Merah Putih Mangunrekso', 'string', 'Nama resmi koperasi', true],
            ['organisasi', 'domain', 'https://kdmp-mangunrekso.id', 'string', 'Domain utama', true],
            ['organisasi', 'alamat', null, 'string', 'WAJIB DIISI pengurus sebelum produksi', true],
            ['organisasi', 'telepon', null, 'string', 'WAJIB DIISI pengurus sebelum produksi', true],
            ['organisasi', 'nomor_badan_hukum', null, 'string', 'WAJIB DIISI sesuai akta/SK badan hukum', true],
            ['regional', 'zona_waktu', 'Asia/Jakarta', 'string', 'Zona waktu', false],
            ['regional', 'mata_uang', 'IDR', 'string', 'Mata uang', false],
            ['regional', 'bahasa', 'id', 'string', 'Bahasa antarmuka', false],
        ];

        foreach ($settings as [$group, $key, $value, $type, $description, $public]) {
            Setting::query()->firstOrCreate(
                ['group' => $group, 'key' => $key],
                [
                    'value' => Setting::serialize($value, $type),
                    'type' => $type,
                    'description' => $description,
                    'is_public' => $public,
                ],
            );
        }

        app(SettingService::class)->flush();
    }
}
