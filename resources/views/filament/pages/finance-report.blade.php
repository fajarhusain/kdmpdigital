<x-filament-panels::page>
    <style>
        .fin-card { background:#fff; border:1px solid #e2e8f0; border-radius:.75rem; padding:1rem; margin-bottom:1rem; }
        .dark .fin-card { background:#1f2937; border-color:#374151; }
        .fin-title { font-weight:600; color:#123B70; margin-bottom:.5rem; }
        .dark .fin-title { color:#93c5fd; }
        .fin-table { width:100%; border-collapse:collapse; font-size:.82rem; }
        .fin-table th, .fin-table td { border-bottom:1px solid #e2e8f0; padding:.32rem .25rem; text-align:left; }
        .fin-table .right { text-align:right; }
        .fin-input { border:1px solid #cbd5e1; border-radius:.5rem; padding:.45rem .6rem; font-size:.85rem; }
        .fin-btn { background:#2563EB; color:#fff; border-radius:.5rem; padding:.5rem .9rem; font-size:.85rem; font-weight:600; }
        .fin-link { border:1px solid #cbd5e1; border-radius:.5rem; padding:.45rem .8rem; font-size:.82rem; font-weight:600; }
    </style>

    <div class="fin-card">
        <form wire:submit="apply" style="display:flex;gap:.75rem;flex-wrap:wrap;align-items:end">
            <div><div style="font-size:.8rem;color:#64748b">Dari</div><input class="fin-input" type="date" wire:model="from"></div>
            <div><div style="font-size:.8rem;color:#64748b">Sampai</div><input class="fin-input" type="date" wire:model="to"></div>
            <button class="fin-btn" type="submit">Tampilkan</button>
            <a class="fin-link" target="_blank" href="{{ route('finance.export.pdf', ['from' => $from, 'to' => $to, 'report' => 'trial']) }}">PDF Neraca Saldo</a>
            <a class="fin-link" target="_blank" href="{{ route('finance.export.excel', ['from' => $from, 'to' => $to, 'report' => 'trial']) }}">Excel Neraca Saldo</a>
            <a class="fin-link" target="_blank" href="{{ route('finance.export.pdf', ['from' => $from, 'to' => $to, 'report' => 'income']) }}">PDF Laba Rugi</a>
            <a class="fin-link" target="_blank" href="{{ route('finance.export.excel', ['from' => $from, 'to' => $to, 'report' => 'cash']) }}">Excel Arus Kas</a>
        </form>
    </div>

    <div class="fin-card">
        <div class="fin-title">Neraca Saldo</div>
        <table class="fin-table">
            <thead><tr><th>Kode</th><th>Akun</th><th>Tipe</th><th class="right">Debit</th><th class="right">Kredit</th></tr></thead>
            <tbody>
                @forelse ($this->report['trial'] as $row)
                    <tr>
                        <td>{{ $row->code }}</td><td>{{ $row->name }}</td><td>{{ ucfirst($row->type) }}</td>
                        <td class="right">{{ number_format((float) $row->debit, 2, ',', '.') }}</td>
                        <td class="right">{{ number_format((float) $row->credit, 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">Belum ada jurnal pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="fin-card">
        <div class="fin-title">Laba Rugi</div>
        <table class="fin-table">
            <thead><tr><th>Akun</th><th class="right">Jumlah</th></tr></thead>
            <tbody>
                @foreach ($this->report['income']['revenue'] as $row)
                    <tr><td>{{ $row->code }} — {{ $row->name }}</td><td class="right">{{ number_format((float) bcsub((string) $row->credit, (string) $row->debit, 2), 2, ',', '.') }}</td></tr>
                @endforeach
                <tr><td><strong>Total Pendapatan</strong></td><td class="right"><strong>{{ number_format((float) $this->report['income']['total_revenue'], 2, ',', '.') }}</strong></td></tr>
                @foreach ($this->report['income']['expenses'] as $row)
                    <tr><td>{{ $row->code }} — {{ $row->name }}</td><td class="right">{{ number_format((float) bcsub((string) $row->debit, (string) $row->credit, 2), 2, ',', '.') }}</td></tr>
                @endforeach
                <tr><td><strong>Total Beban</strong></td><td class="right"><strong>{{ number_format((float) $this->report['income']['total_expense'], 2, ',', '.') }}</strong></td></tr>
                <tr><td><strong>Laba/Rugi</strong></td><td class="right"><strong>{{ number_format((float) $this->report['income']['net'], 2, ',', '.') }}</strong></td></tr>
            </tbody>
        </table>
    </div>

    <div class="fin-card">
        <div class="fin-title">Arus Kas</div>
        <table class="fin-table">
            <thead><tr><th>Keterangan</th><th class="right">Jumlah</th></tr></thead>
            <tbody>
                <tr><td>Saldo awal</td><td class="right">{{ number_format((float) $this->report['cash']['beginning'], 2, ',', '.') }}</td></tr>
                <tr><td>Kas masuk</td><td class="right">{{ number_format((float) $this->report['cash']['inflow'], 2, ',', '.') }}</td></tr>
                <tr><td>Kas keluar</td><td class="right">{{ number_format((float) $this->report['cash']['outflow'], 2, ',', '.') }}</td></tr>
                <tr><td><strong>Saldo akhir</strong></td><td class="right"><strong>{{ number_format((float) $this->report['cash']['ending'], 2, ',', '.') }}</strong></td></tr>
            </tbody>
        </table>
    </div>
</x-filament-panels::page>
