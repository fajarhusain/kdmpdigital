<?php

/**
 * Uji konkurensi penebusan pupuk (MySQL): dua proses menebus alokasi sisa 1 kg
 * pada saat bersamaan. Hanya satu yang boleh berhasil.
 *
 *   DB_CONNECTION=mysql DB_DATABASE=kdmp_concurrency php artisan migrate:fresh --force
 *   DB_CONNECTION=mysql DB_DATABASE=kdmp_concurrency php tests/Concurrency/fertilizer_redemption_concurrency.php
 */

use App\Models\User;
use App\Modules\Core\Database\Seeders\AccessSeeder;
use App\Modules\Fertilizer\Models\AllocationPeriod;
use App\Modules\Fertilizer\Models\Farmer;
use App\Modules\Fertilizer\Models\FarmerAllocation;
use App\Modules\Fertilizer\Models\Fertilizer;
use App\Modules\Fertilizer\Models\FertilizerDistribution;
use App\Modules\Fertilizer\Services\FarmerService;
use App\Modules\Fertilizer\Services\FertilizerStockService;
use App\Modules\Fertilizer\Services\RedemptionService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
    fwrite(STDERR, "Uji ini memerlukan MySQL/MariaDB.\n");
    exit(2);
}

DB::statement('SET FOREIGN_KEY_CHECKS=0');
foreach (['fertilizer_distribution_items', 'fertilizer_distributions', 'fertilizer_stock_movements', 'farmer_allocations', 'allocation_periods', 'farmer_lands', 'farmers', 'fertilizers', 'commodities', 'farmer_groups', 'import_batches', 'family_members', 'families', 'people', 'model_has_roles', 'model_has_permissions', 'role_has_permissions', 'roles', 'permissions', 'audit_logs', 'login_histories', 'settings', 'user_units', 'business_units', 'users'] as $table) {
    try {
        DB::table($table)->truncate();
    } catch (Throwable) {
    }
}
DB::statement('SET FOREIGN_KEY_CHECKS=1');

$app->make(Kernel::class)->call('db:seed', ['--class' => AccessSeeder::class]);

$petugas = User::create([
    'name' => 'Petugas Pupuk Uji',
    'email' => 'petugas-pupuk-concurrency@example.test',
    'password' => 'rahasia-konkkuren-123',
]);
$petugas->assignRole('petugas_pupuk');

$fertilizer = Fertilizer::create(['name' => 'Urea', 'unit' => 'kg', 'price' => '2500']);
$farmer = app(FarmerService::class)->create(['nik' => '9999000000000501', 'name' => 'Petani Konkurensi'], $petugas);
app(FarmerService::class)->verify($farmer, $petugas);
$farmer->refresh();

$period = AllocationPeriod::create(['name' => 'Periode Uji', 'starts_at' => now()->toDateString(), 'ends_at' => now()->addMonths(3)->toDateString(), 'is_active' => true]);
$allocation = FarmerAllocation::create([
    'allocation_period_id' => $period->id,
    'farmer_id' => $farmer->id,
    'fertilizer_id' => $fertilizer->id,
    'allocated_quantity' => '1',
    'redeemed_quantity' => '0',
    'verification_status' => 'terverifikasi',
]);

app(FertilizerStockService::class)->receive($fertilizer, '10', $petugas);

$resultFiles = [1 => tempnam(sys_get_temp_dir(), 'pupuk-conc-'), 2 => tempnam(sys_get_temp_dir(), 'pupuk-conc-')];
$pids = [];

foreach ([1, 2] as $process) {
    $pid = pcntl_fork();

    if ($pid === 0) {
        DB::disconnect();
        DB::reconnect();

        try {
            app(RedemptionService::class)->redeem(
                Farmer::query()->findOrFail($farmer->id),
                [['allocation_id' => $allocation->id, 'quantity' => '1']],
                'pupuk-concurrency-'.$process,
                User::query()->findOrFail($petugas->id),
            );
            file_put_contents($resultFiles[$process], 'success');
        } catch (Throwable $e) {
            file_put_contents($resultFiles[$process], 'failed: '.$e->getMessage());
        }

        exit(0);
    }

    $pids[] = $pid;
}

foreach ($pids as $pid) {
    pcntl_waitpid($pid, $status);
}

$results = [];
foreach ($resultFiles as $file) {
    $results[] = trim((string) file_get_contents($file));
    @unlink($file);
}

$successCount = count(array_filter($results, fn (string $result): bool => $result === 'success'));
$distributionCount = FertilizerDistribution::query()->count();
$remaining = $allocation->fresh()->remaining();
$stock = $fertilizer->fresh()->stock();

echo 'Hasil proses: '.implode(' | ', $results).PHP_EOL;
echo 'Penebusan: '.$distributionCount.', sisa alokasi: '.$remaining.', stok: '.$stock.PHP_EOL;

if ($successCount !== 1 || $distributionCount !== 1 || bccomp($remaining, '0', 3) !== 0 || bccomp($stock, '9', 3) !== 0) {
    fwrite(STDERR, "GAGAL: penebusan tidak aman terhadap konkurensi.\n");
    exit(1);
}

echo "LULUS: hanya satu penebusan berhasil, alokasi dan stok konsisten.\n";
exit(0);
