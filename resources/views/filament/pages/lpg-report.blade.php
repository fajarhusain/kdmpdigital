<x-filament-panels::page>
    <style>
        .lp-card { background:#fff; border:1px solid #e2e8f0; border-radius:.75rem; padding:1rem; margin-bottom:1rem; }
        .dark .lp-card { background:#1f2937; border-color:#374151; }
        .lp-title { font-weight:600; color:#123B70; margin-bottom:.5rem; }
        .dark .lp-title { color:#93c5fd; }
        .lp-table { width:100%; border-collapse:collapse; font-size:.85rem; }
        .lp-table th, .lp-table td { border-bottom:1px solid #e2e8f0; padding:.375rem .25rem; text-align:left; }
        .lp-table .right { text-align:right; }
        .lp-input { border:1px solid #cbd5e1; border-radius:.5rem; padding:.45rem .6rem; font-size:.85rem; }
        .lp-btn { background:#2563EB; color:#fff; border-radius:.5rem; padding:.5rem .9rem; font-size:.85rem; font-weight:600; }
        .lp-row { display:flex; gap:.75rem; flex-wrap:wrap; align-items:end; }
    </style>

    <div class="lp-card">
        <form wire:submit="apply" class="lp-row">
            <div>
                <div style="font-size:.8rem;color:#64748b">Dari tanggal</div>
                <input class="lp-input" type="date" wire:model="from">
            </div>
            <div>
                <div style="font-size:.8rem;color:#64748b">Sampai tanggal</div>
                <input class="lp-input" type="date" wire:model="to">
            </div>
            <button class="lp-btn" type="submit">Tampilkan</button>
            <div style="font-size:.8rem;color:#64748b">Distribusi dibatalkan: <strong>{{ $this->report['cancelled'] }}</strong></div>
        </form>
        <div style="margin-top:.5rem;font-size:.75rem;color:#64748b">
            Kebijakan kuota yang berlaku adalah kebijakan operasional koperasi, bukan ketentuan pemerintah.
        </div>
    </div>

    <div class="lp-card">
        <div class="lp-title">Distribusi Harian</div>
        <table class="lp-table">
            <thead><tr><th>Tanggal</th><th class="right">Transaksi</th><th class="right">Tabung</th><th class="right">Nilai</th></tr></thead>
            <tbody>
                @forelse ($this->report['daily'] as $row)
                    <tr><td>{{ $row->tanggal }}</td><td class="right">{{ $row->transaksi }}</td><td class="right">{{ $row->tabung }}</td><td class="right">Rp {{ number_format((float) $row->total, 0, ',', '.') }}</td></tr>
                @empty
                    <tr><td colspan="4">Belum ada distribusi pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="lp-card">
        <div class="lp-title">Per Produk</div>
        <table class="lp-table">
            <thead><tr><th>Produk</th><th class="right">Tabung</th><th class="right">Nilai</th></tr></thead>
            <tbody>
                @forelse ($this->report['products'] as $row)
                    <tr><td>{{ $row->name }}</td><td class="right">{{ $row->tabung }}</td><td class="right">Rp {{ number_format((float) $row->total, 0, ',', '.') }}</td></tr>
                @empty
                    <tr><td colspan="3">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="lp-card">
        <div class="lp-title">Penggunaan Kuota per Keluarga</div>
        <table class="lp-table">
            <thead><tr><th>Kepala keluarga</th><th class="right">Tabung</th></tr></thead>
            <tbody>
                @forelse ($this->report['families'] as $row)
                    <tr><td>{{ $row->kepala }}</td><td class="right">{{ $row->tabung }}</td></tr>
                @empty
                    <tr><td colspan="2">Belum ada penggunaan kuota.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="lp-card">
        <div class="lp-title">Stok LPG Saat Ini</div>
        <table class="lp-table">
            <thead><tr><th>Produk</th><th class="right">Tabung tersedia</th></tr></thead>
            <tbody>
                @forelse ($this->report['stock'] as $product)
                    <tr><td>{{ $product->name }}</td><td class="right">{{ $product->stock_tabung }}</td></tr>
                @empty
                    <tr><td colspan="2">Belum ada produk LPG.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
