<?php

namespace Database\Seeders;

use App\Modules\Core\Database\Seeders\AccessSeeder;
use App\Modules\Core\Database\Seeders\CoreSeeder;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Hanya data referensi. Tidak ada akun default dengan password
     * bawaan dan tidak ada data masyarakat/transaksi palsu.
     * Akun Super Admin dibuat lewat perintah khusus pada Tahap 2.
     */
    public function run(): void
    {
        $this->call([
            CoreSeeder::class,
            AccessSeeder::class,
        ]);
    }
}
