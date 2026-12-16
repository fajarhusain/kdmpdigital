<?php

/**
 * Uji konkurensi penjualan stok terakhir pada MySQL/MariaDB.
 *
 * Jalankan setelah database uji dimigrasi:
 *   DB_CONNECTION=mysql DB_DATABASE=kdmp_concurrency php artisan migrate:fresh --force
 *   DB_CONNECTION=mysql DB_DATABASE=kdmp_concurrency php tests/Concurrency/sale_concurrency.php
 *
 * Dua proses anak mencoba menjual satu-satunya stok pada saat yang sama.
 * Hasil yang benar: tepat satu berhasil, stok akhir 0, tidak pernah negatif.
 */

use App\Models\User;
use App\Modules\Core\Database\Seeders\AccessSeeder;
use App\Modules\Retail\Models\Product;
use App\Modules\Retail\Models\ProductCategory;
use App\Modules\Retail\Models\Sale;
use App\Modules\Retail\Models\StockBalance;
use App\Modules\Retail\Models\Unit;
use App\Modules\Retail\Models\Warehouse;
use App\Modules\Retail\Services\InventoryService;
use App\Modules\Retail\Services\SaleService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
    fwrite(STDERR, "Uji ini memerlukan MySQL/MariaDB (SELECT ... FOR UPDATE).\n");

    exit(2);
}

DB::statement('SET FOREIGN_KEY_CHECKS=0');
foreach (['sale_payments', 'sale_items', 'sales', 'stock_movements', 'stock_balances', 'purchase_order_items', 'purchase_orders', 'goods_receipt_items', 'goods_receipts', 'products', 'product_categories', 'units', 'warehouses', 'model_has_roles', 'model_has_permissions', 'role_has_permissions', 'roles', 'permissions', 'login_histories', 'audit_logs', 'people', 'settings', 'user_units', 'business_units', 'users'] as $table) {
    try {
        DB::table($table)->truncate();
    } catch (Throwable) {
        // tabel boleh belum ada pada basis data baru
    }
}
DB::statement('SET FOREIGN_KEY_CHECKS=1');

$app->make(Kernel::class)->call('db:seed', ['--class' => AccessSeeder::class]);

$category = ProductCategory::create(['name' => 'Uji']);
$unit = Unit::create(['name' => 'Pcs', 'symbol' => 'pcs']);
$warehouse = Warehouse::create(['code' => 'GD-C', 'name' => 'Gudang Uji']);
$product = Product::create([
    'category_id' => $category->id,
    'unit_id' => $unit->id,
    'sku' => 'CONC-001',
    'name' => 'Barang Terakhir',
    'cost_price' => '1000',
    'sell_price' => '2000',
]);

$cashier = User::create([
    'name' => 'Kasir Uji',
    'email' => 'kasir-concurrency@example.test',
    'password' => 'rahasia-konkkuren-123',
]);
$cashier->assignRole('kasir_minimarket');

app(InventoryService::class)->receive($warehouse->id, $product->id, '1', '1000', 'seed', null, $cashier->id);

$resultFiles = [];

foreach ([1, 2] as $process) {
    $resultFiles[$process] = tempnam(sys_get_temp_dir(), 'kdmp-conc-');
}

$pids = [];

foreach ([1, 2] as $process) {
    $pid = pcntl_fork();

    if ($pid === -1) {
        fwrite(STDERR, "Gagal fork.\n");
        exit(1);
    }

    if ($pid === 0) {
        DB::disconnect();
        DB::reconnect();

        try {
            app(SaleService::class)->create(
                $warehouse->id,
                [['product_id' => $product->id, 'quantity' => '1']],
                [['method' => 'tunai', 'amount' => '2000']],
                'concurrency-'.$process,
                User::query()->findOrFail($cashier->id),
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

$saleCount = Sale::query()->count();
$finalStock = (string) StockBalance::query()->firstOrFail()->quantity;

echo 'Hasil proses: '.implode(' | ', $results).PHP_EOL;
echo 'Jumlah penjualan: '.$saleCount.PHP_EOL;
echo 'Stok akhir: '.$finalStock.PHP_EOL;

$successCount = count(array_filter($results, fn (string $result): bool => $result === 'success'));

if ($successCount !== 1 || $saleCount !== 1 || bccomp($finalStock, '0', 3) !== 0) {
    fwrite(STDERR, "GAGAL: konkurensi tidak aman.\n");
    exit(1);
}

echo "LULUS: hanya satu penjualan berhasil, stok tidak negatif.\n";
exit(0);
