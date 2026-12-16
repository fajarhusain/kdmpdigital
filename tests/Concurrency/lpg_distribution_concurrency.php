<?php

/**
 * Uji konkurensi kuota LPG (MySQL): dua petugas mendistribusikan LPG untuk
 * KK yang sama pada saat bersamaan. Hanya satu yang boleh berhasil.
 *
 *   DB_CONNECTION=mysql DB_DATABASE=kdmp_concurrency php artisan migrate:fresh --force
 *   DB_CONNECTION=mysql DB_DATABASE=kdmp_concurrency php tests/Concurrency/lpg_distribution_concurrency.php
 */

use App\Models\User;
use App\Modules\Core\Database\Seeders\AccessSeeder;
use App\Modules\LPG\Database\Seeders\LpgSeeder;
use App\Modules\LPG\Models\LpgDistribution;
use App\Modules\LPG\Models\LpgProduct;
use App\Modules\LPG\Models\LpgQuotaUsage;
use App\Modules\LPG\Services\DistributionService;
use App\Modules\LPG\Services\LpgStockService;
use App\Modules\LPG\Services\RegistrationService;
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
foreach (['lpg_quota_usage', 'lpg_distribution_corrections', 'lpg_distributions', 'lpg_stock_movements', 'lpg_registrations', 'lpg_quota_policies', 'lpg_products', 'family_members', 'families', 'people', 'model_has_roles', 'model_has_permissions', 'role_has_permissions', 'roles', 'permissions', 'audit_logs', 'login_histories', 'settings', 'user_units', 'business_units', 'users'] as $table) {
    try {
        DB::table($table)->truncate();
    } catch (Throwable) {
    }
}
DB::statement('SET FOREIGN_KEY_CHECKS=1');

$app->make(Kernel::class)->call('db:seed', ['--class' => AccessSeeder::class]);
$app->make(Kernel::class)->call('db:seed', ['--class' => LpgSeeder::class]);

$petugas = User::create([
    'name' => 'Petugas LPG Uji',
    'email' => 'petugas-lpg-concurrency@example.test',
    'password' => 'rahasia-konkkuren-123',
]);
$petugas->assignRole('petugas_lpg');

$registration = app(RegistrationService::class)->register([
    'nik' => '9999000000000301',
    'kk_number' => '9999000000000302',
    'name' => 'KK Konkurensi LPG',
    'address' => 'Dusun Uji',
], $petugas);

app(RegistrationService::class)->verify($registration, $petugas);
$registration->refresh();

$product = LpgProduct::query()->firstOrFail();
app(LpgStockService::class)->receive($product, 5, $petugas);

$resultFiles = [1 => tempnam(sys_get_temp_dir(), 'lpg-conc-'), 2 => tempnam(sys_get_temp_dir(), 'lpg-conc-')];
$pids = [];

foreach ([1, 2] as $process) {
    $pid = pcntl_fork();

    if ($pid === 0) {
        DB::disconnect();
        DB::reconnect();

        try {
            app(DistributionService::class)->distribute(
                $registration,
                $product,
                1,
                'lpg-concurrency-'.$process,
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
$distributionCount = LpgDistribution::query()->count();
$usage = (int) LpgQuotaUsage::query()->whereNull('cancelled_at')->sum('quantity');
$stock = app(LpgStockService::class)->stock($product->fresh());

echo 'Hasil proses: '.implode(' | ', $results).PHP_EOL;
echo 'Distribusi: '.$distributionCount.', kuota terpakai: '.$usage.', stok: '.$stock.PHP_EOL;

if ($successCount !== 1 || $distributionCount !== 1 || $usage !== 1 || $stock !== 4) {
    fwrite(STDERR, "GAGAL: kuota tidak aman terhadap konkurensi.\n");
    exit(1);
}

echo "LULUS: hanya satu distribusi berhasil, kuota dan stok konsisten.\n";
exit(0);
