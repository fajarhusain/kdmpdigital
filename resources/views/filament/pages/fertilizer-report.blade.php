<x-filament-panels::page>
    <style>
        .fp-card { background:#fff; border:1px solid #e2e8f0; border-radius:.75rem; padding:1rem; margin-bottom:1rem; }
        .dark .fp-card { background:#1f2937; border-color:#374151; }
        .fp-title { font-weight:600; color:#123B70; margin-bottom:.5rem; }
        .dark .fp-title { color:#93c5fd; }
        .fp-table { width:100%; border-collapse:collapse; font-size:.82rem; }
        .fp-table th, .fp-table td { border-bottom:1px solid #e2e8f0; padding:.32rem .25rem; text-align:left; }
        .fp-table .right { text-align:right; }
        .fp-input { border:1px solid #cbd5e1; border-radius:.5rem; padding:.45rem .6rem; font-size:.85rem; }
        .fp-btn { background:#2563EB; color:#fff; border-radius:.5rem; padding:.5rem .9rem; font-size:.85rem; font-weight:600; }
    </style>

    <div class="fp-card">
        <form wire:submit="apply" style="display:flex;gap:.75rem;flex-wrap:wrap;align-items:end">
            <div><div style="font-size:.8rem;color:#64748b">Dari</div><input class="fp-input" type="date" wire:model="from"></div>
            <div><div style="font-size:.8rem;color:#64748b">Sampai</div><input class="fp-input" type="date" wire:model="to"></div>
            <button class="fp-btn" type="submit">Tampilkan</button>
        </form>
    </div>

    <div class="fp-card">
        <div class="fp-title">Penebusan Harian</div>
        <table class="fp-table">
            <thead><tr><th>Tanggal</th><th class="right">Transaksi</th><th class="right">Nilai</th></tr></thead>
            <tbody>
                @forelse ($this->report['daily'] as $row)
                    <tr><td>{{ $row->tanggal }}</td><td class="right">{{ $row->transaksi }}</td><td class="right">Rp {{ number_format((float) $row->total, 0, ',', '.') }}</td></tr>
                @empty
                    <tr><td colspan="3">Belum ada penebusan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="fp-card">
        <div class="fp-title">Per Jenis Pupuk</div>
        <table class="fp-table">
            <thead><tr><th>Pupuk</th><th class="right">Jumlah</th><th class="right">Nilai</th></tr></thead>
            <tbody>
                @forelse ($this->report['fertilizers'] as $row)
                    <tr><td>{{ $row->name }}</td><td class="right">{{ $row->jumlah }} {{ $row->unit }}</td><td class="right">Rp {{ number_format((float) $row->total, 0, ',', '.') }}</td></tr>
                @empty
                    <tr><td colspan="3">Belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="fp-card">
        <div class="fp-title">Sisa Alokasi (200 terbaru)</div>
        <table class="fp-table">
            <thead><tr><th>Petani</th><th>Pupuk</th><th class="right">Alokasi</th><th class="right">Ditebus</th><th class="right">Sisa</th><th>Status</th></tr></thead>
            <tbody>
                @forelse ($this->report['allocations'] as $allocation)
                    <tr>
                        <td>{{ $allocation->farmer?->person?->name ?? '-' }}</td>
                        <td>{{ $allocation->fertilizer?->name }}</td>
                        <td class="right">{{ $allocation->allocated_quantity }}</td>
                        <td class="right">{{ $allocation->redeemed_quantity }}</td>
                        <td class="right">{{ $allocation->remaining() }}</td>
                        <td>{{ ucfirst($allocation->verification_status) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada alokasi.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="fp-card">
        <div class="fp-title">Stok Pupuk</div>
        <table class="fp-table">
            <thead><tr><th>Pupuk</th><th class="right">Stok</th></tr></thead>
            <tbody>
                @forelse ($this->report['stock'] as $fertilizer)
                    <tr><td>{{ $fertilizer->name }}</td><td class="right">{{ $fertilizer->stock_value }} {{ $fertilizer->unit }}</td></tr>
                @empty
                    <tr><td colspan="2">Belum ada produk pupuk.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
