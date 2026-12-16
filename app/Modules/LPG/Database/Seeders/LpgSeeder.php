<?php

namespace App\Modules\LPG\Database\Seeders;

use App\Modules\LPG\Models\LpgProduct;
use App\Modules\LPG\Models\LpgQuotaPolicy;
use Illuminate\Database\Seeder;

/**
 * Data referensi LPG: satu produk 3 kg dan kebijakan kuota awal koperasi.
 * Kebijakan ini operasional koperasi (maks 1 tabung/KK/7 hari), bukan
 * ketentuan pemerintah, dan dapat diubah Super Admin.
 */
class LpgSeeder extends Seeder
{
    public function run(): void
    {
        LpgProduct::query()->firstOrCreate(
            ['name' => 'LPG 3 Kg', 'size_kg' => 3],
            ['price' => 18000, 'is_active' => true],
        );

        if (! LpgQuotaPolicy::query()->where('is_active', true)->exists()) {
            LpgQuotaPolicy::create([
                'name' => 'Kebijakan awal koperasi',
                'max_cylinders' => (int) config('kdmp.lpg.default_max_cylinders', 1),
                'period_days' => (int) config('kdmp.lpg.default_period_days', 7),
                'starts_at' => now()->toDateString(),
                'is_active' => true,
                'notes' => 'Kebijakan operasional koperasi, bukan ketentuan pemerintah. Dapat diubah Super Admin.',
            ]);
        }
    }
}
