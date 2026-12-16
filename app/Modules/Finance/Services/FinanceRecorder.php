<?php

namespace App\Modules\Finance\Services;

use App\Models\User;
use App\Modules\Fertilizer\Models\FertilizerDistribution;
use App\Modules\Finance\Models\JournalEntry;
use App\Modules\LPG\Models\LpgDistribution;
use App\Modules\Retail\Models\GoodsReceipt;
use App\Modules\Retail\Models\Sale;

/**
 * Menghubungkan transaksi modul operasional ke jurnal double-entry.
 * Akun tujuan diambil dari config('kdmp.finance.mapping').
 */
class FinanceRecorder
{
    public function __construct(private readonly JournalService $journals) {}

    public function recordSale(Sale $sale): ?JournalEntry
    {
        $sale->loadMissing('items');

        $mapping = $this->mapping();
        $lines = [
            ['account' => $mapping['cash'], 'debit' => (string) $sale->total, 'description' => 'Kas penjualan '.$sale->number],
            ['account' => $mapping['sales_retail'], 'credit' => (string) $sale->subtotal, 'description' => 'Penjualan '.$sale->number],
        ];

        if (bccomp((string) $sale->discount_total, '0', 2) > 0) {
            $lines[] = ['account' => $mapping['sales_discount'], 'debit' => (string) $sale->discount_total, 'description' => 'Diskon '.$sale->number];
        }

        $costTotal = '0.00';

        foreach ($sale->items as $item) {
            $costTotal = bcadd($costTotal, bcmul((string) $item->cost_price, (string) $item->quantity, 2), 2);
        }

        if (bccomp($costTotal, '0', 2) > 0) {
            $lines[] = ['account' => $mapping['cogs_retail'], 'debit' => $costTotal, 'description' => 'HPP '.$sale->number];
            $lines[] = ['account' => $mapping['inventory_retail'], 'credit' => $costTotal, 'description' => 'Persediaan keluar '.$sale->number];
        }

        return $this->journals->post(
            $lines,
            $sale->sold_at->toDateString(),
            'Penjualan minimarket '.$sale->number,
            'sale',
            $sale->getKey(),
            $this->user($sale->cashier_id),
        );
    }

    public function reverseSale(Sale $sale, string $reason): ?JournalEntry
    {
        return $this->reverse('sale', $sale->getKey(), $reason, $this->user($sale->cashier_id));
    }

    public function recordPurchase(GoodsReceipt $receipt): ?JournalEntry
    {
        $mapping = $this->mapping();

        return $this->journals->post([
            ['account' => $mapping['inventory_retail'], 'debit' => (string) $receipt->total, 'description' => 'Penerimaan barang '.$receipt->number],
            ['account' => $mapping['payable'], 'credit' => (string) $receipt->total, 'description' => 'Utang pembelian '.$receipt->number],
        ], $receipt->received_at->toDateString(), 'Penerimaan barang '.$receipt->number, 'goods_receipt', $receipt->getKey(), $this->user($receipt->received_by));
    }

    public function recordLpg(LpgDistribution $distribution): ?JournalEntry
    {
        $distribution->loadMissing('product');
        $mapping = $this->mapping();

        $lines = [
            ['account' => $mapping['cash'], 'debit' => (string) $distribution->total, 'description' => 'Kas LPG '.$distribution->number],
            ['account' => $mapping['sales_lpg'], 'credit' => (string) $distribution->total, 'description' => 'Penjualan LPG '.$distribution->number],
        ];

        $cost = $distribution->product?->cost_price;

        if ($cost !== null) {
            $costTotal = bcmul((string) $cost, (string) $distribution->quantity, 2);

            if (bccomp($costTotal, '0', 2) > 0) {
                $lines[] = ['account' => $mapping['cogs_lpg'], 'debit' => $costTotal, 'description' => 'HPP LPG '.$distribution->number];
                $lines[] = ['account' => $mapping['inventory_lpg'], 'credit' => $costTotal, 'description' => 'Persediaan LPG keluar '.$distribution->number];
            }
        }

        return $this->journals->post(
            $lines,
            $distribution->distributed_at->toDateString(),
            'Distribusi LPG '.$distribution->number,
            'lpg_distribution',
            $distribution->getKey(),
            $this->user($distribution->distributed_by),
        );
    }

    public function reverseLpg(LpgDistribution $distribution, string $reason): ?JournalEntry
    {
        return $this->reverse('lpg_distribution', $distribution->getKey(), $reason, null);
    }

    public function recordFertilizer(FertilizerDistribution $distribution): ?JournalEntry
    {
        $distribution->loadMissing('items.fertilizer');
        $mapping = $this->mapping();

        $lines = [
            ['account' => $mapping['cash'], 'debit' => (string) $distribution->total, 'description' => 'Kas pupuk '.$distribution->number],
            ['account' => $mapping['sales_fertilizer'], 'credit' => (string) $distribution->total, 'description' => 'Penjualan pupuk '.$distribution->number],
        ];

        $costTotal = '0.00';

        foreach ($distribution->items as $item) {
            $cost = $item->fertilizer?->cost_price;

            if ($cost !== null) {
                $costTotal = bcadd($costTotal, bcmul((string) $cost, (string) $item->quantity, 2), 2);
            }
        }

        if (bccomp($costTotal, '0', 2) > 0) {
            $lines[] = ['account' => $mapping['cogs_fertilizer'], 'debit' => $costTotal, 'description' => 'HPP pupuk '.$distribution->number];
            $lines[] = ['account' => $mapping['inventory_fertilizer'], 'credit' => $costTotal, 'description' => 'Persediaan pupuk keluar '.$distribution->number];
        }

        return $this->journals->post(
            $lines,
            $distribution->distributed_at->toDateString(),
            'Penebusan pupuk '.$distribution->number,
            'fertilizer_distribution',
            $distribution->getKey(),
            $this->user($distribution->distributed_by),
        );
    }

    public function reverseFertilizer(FertilizerDistribution $distribution, string $reason): ?JournalEntry
    {
        return $this->reverse('fertilizer_distribution', $distribution->getKey(), $reason, null);
    }

    private function reverse(string $sourceType, int $sourceId, string $reason, ?User $user): ?JournalEntry
    {
        $entry = JournalEntry::query()
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('status', 'posted')
            ->first();

        if ($entry === null) {
            return null;
        }

        return $this->journals->reverse($entry, $reason, $user);
    }

    /**
     * @return array<string, string>
     */
    private function mapping(): array
    {
        $mapping = (array) config('kdmp.finance.mapping', []);

        foreach ([
            'cash', 'inventory_retail', 'inventory_lpg', 'inventory_fertilizer', 'payable',
            'sales_retail', 'sales_lpg', 'sales_fertilizer', 'sales_discount',
            'cogs_retail', 'cogs_lpg', 'cogs_fertilizer',
        ] as $key) {
            if (empty($mapping[$key])) {
                throw new \RuntimeException("Pemetaan akun keuangan belum lengkap: {$key}");
            }
        }

        return $mapping;
    }

    private function user(?int $id): ?User
    {
        return $id === null ? null : User::query()->find($id);
    }
}
