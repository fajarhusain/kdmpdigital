<x-filament-panels::page>
    <style>
        .rep-card { background: #fff; border: 1px solid #e2e8f0; border-radius: .75rem; padding: 1rem; margin-bottom: 1rem; }
        .dark .rep-card { background: #1f2937; border-color: #374151; }
        .rep-title { font-weight: 600; color: #123B70; margin-bottom: .5rem; }
        .dark .rep-title { color: #93c5fd; }
        .rep-table { width: 100%; border-collapse: collapse; font-size: .85rem; }
        .rep-table th, .rep-table td { border-bottom: 1px solid #e2e8f0; padding: .375rem .25rem; text-align: left; }
        .rep-table .right { text-align: right; }
        .rep-row { display: flex; gap: .75rem; flex-wrap: wrap; align-items: end; }
        .rep-input { border: 1px solid #cbd5e1; border-radius: .5rem; padding: .45rem .6rem; font-size: .85rem; }
        .rep-btn { background: #2563EB; color: #fff; border-radius: .5rem; padding: .5rem .9rem; font-size: .85rem; font-weight: 600; }
    </style>

    <div class="rep-card">
        <form wire:submit="apply" class="rep-row">
            <div>
                <div style="font-size:.8rem;color:#64748b">Dari tanggal</div>
                <input class="rep-input" type="date" wire:model="from">
            </div>
            <div>
                <div style="font-size:.8rem;color:#64748b">Sampai tanggal</div>
                <input class="rep-input" type="date" wire:model="to">
            </div>
            <button class="rep-btn" type="submit">Tampilkan</button>
            <div style="font-size:.8rem;color:#64748b">
                Pembelian: <strong>Rp {{ number_format((float) $this->report['purchases'], 0, ',', '.') }}</strong> ·
                Retur: <strong>Rp {{ number_format((float) $this->report['returns'], 0, ',', '.') }}</strong>
            </div>
        </form>
    </div>

    <div class="rep-card">
        <div class="rep-title">Penjualan Harian</div>
        <table class="rep-table">
            <thead><tr><th>Tanggal</th><th class="right">Transaksi</th><th class="right">Total</th></tr></thead>
            <tbody>
                @forelse ($this->report['daily'] as $row)
                    <tr><td>{{ $row->tanggal }}</td><td class="right">{{ $row->jumlah_transaksi }}</td><td class="right">Rp {{ number_format((float) $row->total, 0, ',', '.') }}</td></tr>
                @empty
                    <tr><td colspan="3">Belum ada penjualan pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="rep-card">
        <div class="rep-title">Produk Terlaris</div>
        <table class="rep-table">
            <thead><tr><th>Produk</th><th class="right">Qty</th><th class="right">Omzet</th></tr></thead>
            <tbody>
                @forelse ($this->report['top'] as $row)
                    <tr><td>{{ $row->name }}</td><td class="right">{{ rtrim(rtrim($row->qty, '0'), '.') }}</td><td class="right">Rp {{ number_format((float) $row->omzet, 0, ',', '.') }}</td></tr>
                @empty
                    <tr><td colspan="3">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="rep-card">
        <div class="rep-title">Laba Kotor (memakai harga pokok saat penjualan)</div>
        <table class="rep-table">
            <thead><tr><th>Tanggal</th><th class="right">Omzet</th><th class="right">HPP</th><th class="right">Laba kotor</th></tr></thead>
            <tbody>
                @forelse ($this->report['profit'] as $row)
                    <tr>
                        <td>{{ $row->tanggal }}</td>
                        <td class="right">Rp {{ number_format((float) $row->omzet, 0, ',', '.') }}</td>
                        <td class="right">Rp {{ number_format((float) $row->hpp, 0, ',', '.') }}</td>
                        <td class="right">Rp {{ number_format((float) bcsub((string) $row->omzet, (string) $row->hpp, 2), 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="rep-card">
        <div class="rep-title">Stok Menipis (≤ stok minimum)</div>
        <table class="rep-table">
            <thead><tr><th>SKU</th><th>Produk</th><th class="right">Stok</th><th class="right">Minimum</th></tr></thead>
            <tbody>
                @forelse ($this->report['low'] as $product)
                    <tr>
                        <td>{{ $product->sku }}</td>
                        <td>{{ $product->name }}</td>
                        <td class="right">{{ $product->total_quantity ?? '0' }}</td>
                        <td class="right">{{ $product->minimum_stock }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">Semua stok di atas minimum.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
