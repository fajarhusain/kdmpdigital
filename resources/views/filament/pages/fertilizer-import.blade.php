<x-filament-panels::page>
    <style>
        .imp-card { background:#fff; border:1px solid #e2e8f0; border-radius:.75rem; padding:1rem; margin-bottom:1rem; }
        .dark .imp-card { background:#1f2937; border-color:#374151; }
        .imp-title { font-weight:600; color:#123B70; margin-bottom:.5rem; }
        .dark .imp-title { color:#93c5fd; }
        .imp-table { width:100%; border-collapse:collapse; font-size:.8rem; }
        .imp-table th, .imp-table td { border-bottom:1px solid #e2e8f0; padding:.3rem .25rem; text-align:left; }
        .imp-btn { background:#2563EB; color:#fff; border-radius:.5rem; padding:.5rem .9rem; font-size:.85rem; font-weight:600; }
        .imp-btn-muted { background:#e2e8f0; color:#1e293b; }
        .imp-input { border:1px solid #cbd5e1; border-radius:.5rem; padding:.45rem .6rem; font-size:.85rem; width:100%; }
        .ok { color:#16A34A; font-weight:600; }
        .err { color:#dc2626; font-weight:600; }
    </style>

    <div class="imp-card">
        <div class="imp-title">Unggah berkas alokasi resmi</div>
        <p style="font-size:.8rem;color:#64748b;margin:.25rem 0 .75rem">
            Kolom wajib: nik, nama, pupuk, jumlah, periode_mulai, periode_selesai.
            Kolom opsional: kelompok_tani, komoditas, referensi. Berkas hanya diproses setelah pratinjau.
            Sistem tidak terhubung API e-RDKK; ini impor berkas resmi yang Anda terima.
        </p>
        <div style="display:grid;gap:.75rem;grid-template-columns:repeat(auto-fit,minmax(220px,1fr))">
            <div>
                <div style="font-size:.8rem;color:#64748b">Berkas CSV</div>
                <input class="imp-input" type="file" wire:model="file" accept=".csv,text/csv">
                @error('file') <div class="err" style="font-size:.75rem">{{ $message }}</div> @enderror
            </div>
            <div>
                <div style="font-size:.8rem;color:#64748b">Sumber data (wajib)</div>
                <input class="imp-input" type="text" wire:model="source" placeholder="mis. e-RDKK Kecamatan, diimpor dari berkas resmi">
                @error('source') <div class="err" style="font-size:.75rem">{{ $message }}</div> @enderror
            </div>
        </div>
        <div style="display:flex;gap:.5rem;margin-top:.75rem;flex-wrap:wrap">
            <button class="imp-btn" type="button" wire:click="preview" wire:loading.attr="disabled">Pratinjau</button>
            @if ($previewData)
                <button class="imp-btn" type="button" wire:click="commit" wire:loading.attr="disabled">Simpan Baris Valid</button>
                <button class="imp-btn imp-btn-muted" type="button" wire:click="downloadFailed">Simpan Laporan Baris Gagal</button>
            @endif
        </div>
    </div>

    @if ($previewData)
        <div class="imp-card">
            <div class="imp-title">
                Pratinjau — total {{ $previewData['total'] }} baris,
                <span class="ok">{{ $previewData['ok'] }} valid</span>,
                <span class="err">{{ $previewData['failed'] }} gagal</span>
            </div>
            <div style="max-height:26rem;overflow:auto">
                <table class="imp-table">
                    <thead><tr><th>Baris</th><th>NIK</th><th>Nama</th><th>Pupuk</th><th>Jumlah</th><th>Periode</th><th>Status</th><th>Pesan</th></tr></thead>
                    <tbody>
                        @foreach ($previewData['rows'] as $row)
                            <tr>
                                <td>{{ $row['line'] }}</td>
                                <td>{{ $row['data']['nik'] ?? '' }}</td>
                                <td>{{ $row['data']['nama'] ?? '' }}</td>
                                <td>{{ $row['data']['pupuk'] ?? '' }}</td>
                                <td>{{ $row['data']['jumlah'] ?? '' }}</td>
                                <td>{{ $row['data']['periode_mulai'] ?? '' }} – {{ $row['data']['periode_selesai'] ?? '' }}</td>
                                <td class="{{ $row['status'] === 'ok' ? 'ok' : 'err' }}">{{ $row['status'] === 'ok' ? 'Valid' : 'Gagal' }}</td>
                                <td style="font-size:.75rem">{{ implode(' | ', $row['messages']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</x-filament-panels::page>
