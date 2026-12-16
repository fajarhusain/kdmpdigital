<?php

namespace App\Modules\Retail\Services;

use App\Modules\Retail\Models\GoodsReceipt;
use App\Modules\Retail\Models\Product;
use App\Modules\Retail\Models\Sale;
use App\Modules\Retail\Models\SalesReturn;
use App\Modules\Retail\Models\StockBalance;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Laporan minimarket. Seluruh angka dihitung dari tabel transaksi,
 * tidak ada angka statis.
 */
class RetailReportService
{
    /** @return Collection<int, object> */
    public function dailySales(string $from, string $to): Collection
    {
        return Sale::query()
            ->selectRaw('DATE(sold_at) as tanggal, COUNT(*) as jumlah_transaksi, SUM(total) as total')
            ->whereIn('status', ['selesai', 'retur_sebagian'])
            ->whereBetween('sold_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->groupByRaw('DATE(sold_at)')
            ->orderBy('tanggal')
            ->get();
    }

    /** @return Collection<int, object> */
    public function topProducts(string $from, string $to, int $limit = 10): Collection
    {
        return DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->whereBetween('sales.sold_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->whereIn('sales.status', ['selesai', 'retur_sebagian'])
            ->selectRaw('products.name, SUM(sale_items.quantity) as qty, SUM(sale_items.subtotal) as omzet')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('qty')
            ->limit($limit)
            ->get();
    }

    /** @return Collection<int, object> */
    public function grossProfit(string $from, string $to): Collection
    {
        return DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->whereBetween('sales.sold_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->whereIn('sales.status', ['selesai', 'retur_sebagian'])
            ->selectRaw('DATE(sales.sold_at) as tanggal, SUM(sale_items.subtotal) as omzet,
                SUM(sale_items.cost_price * sale_items.quantity) as hpp')
            ->groupByRaw('DATE(sales.sold_at)')
            ->orderBy('tanggal')
            ->get();
    }

    /** @return Collection<int, StockBalance> */
    public function stockLevels(?int $warehouseId = null): Collection
    {
        return StockBalance::query()
            ->with(['product', 'warehouse'])
            ->when($warehouseId, fn ($query) => $query->where('warehouse_id', $warehouseId))
            ->orderBy('warehouse_id')
            ->get();
    }

    /** @return Collection<int, Product> */
    public function lowStock(): Collection
    {
        return Product::query()
            ->withSum('balances as total_quantity', 'quantity')
            ->where('is_active', true)
            ->get()
            ->filter(fn (Product $product): bool => bccomp((string) ($product->total_quantity ?? '0'), (string) $product->minimum_stock, 3) <= 0)
            ->values();
    }

    /** @return Collection<int, Sale> */
    public function sales(string $from, string $to): Collection
    {
        return Sale::query()
            ->with(['cashier', 'payments'])
            ->whereBetween('sold_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->orderByDesc('sold_at')
            ->get();
    }

    public function purchaseTotal(string $from, string $to): string
    {
        return (string) GoodsReceipt::query()
            ->whereBetween('received_at', [$from, $to])
            ->sum('total');
    }

    public function returnTotal(string $from, string $to): string
    {
        return (string) SalesReturn::query()
            ->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])
            ->sum('total');
    }
}
