@extends('layouts.public', ['title' => 'LPG 3 kg'])

@section('content')
    <h1 class="text-2xl font-bold text-[#123B70]">Layanan LPG 3 kg</h1>
    <p class="mt-2 text-sm text-slate-600">
        Koperasi berperan sebagai agen LPG. Registrasi diverifikasi manual oleh petugas; sistem tidak menganggap
        semua warga otomatis berhak atas LPG bersubsidi.
    </p>

    <div class="mt-6 grid gap-4 md:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-bold">Kebijakan kuota yang berlaku</h2>
            @if ($policy)
                <p class="mt-2 text-sm">Maksimal <strong>{{ $policy->max_cylinders }} tabung</strong> per KK dalam periode <strong>{{ $policy->period_days }} hari</strong>.</p>
                <p class="mt-2 text-xs text-slate-500">Berlaku mulai {{ $policy->starts_at->format('d M Y') }}{{ $policy->ends_at ? ' sampai '.$policy->ends_at->format('d M Y') : '' }}.</p>
            @else
                <p class="mt-2 text-sm text-slate-600">Belum ada kebijakan aktif. Hubungi pengurus koperasi.</p>
            @endif
            <p class="mt-3 rounded-lg bg-amber-50 p-3 text-xs text-amber-800">
                Ini kebijakan operasional koperasi, bukan ketentuan pemerintah.
            </p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-bold">Produk &amp; harga</h2>
            @forelse ($products as $product)
                <div class="mt-2 flex justify-between border-b border-slate-100 py-2 text-sm">
                    <span>{{ $product->name }}</span>
                    <span class="font-semibold">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</span>
                </div>
            @empty
                <p class="mt-2 text-sm text-slate-500">Belum ada produk LPG aktif.</p>
            @endforelse
        </div>
    </div>

    <div class="mt-6 rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="font-bold">Cara registrasi</h2>
        <ol class="mt-2 list-inside list-decimal space-y-1 text-sm text-slate-700">
            <li>Buat akun masyarakat dan lengkapi data diri.</li>
            <li>Ajukan registrasi LPG dengan membawa/mengunggah KTP dan KK (dokumen disimpan privat).</li>
            <li>Petugas memverifikasi data secara manual. OCR hanya membantu membaca, bukan menyetujui.</li>
            <li>Setelah terverifikasi, pembelian tercatat dan kuota dihitung dari transaksi sah.</li>
        </ol>
        <a href="{{ route('portal.register') }}" class="mt-4 inline-block rounded-lg bg-[#16A34A] px-4 py-2 text-sm font-semibold text-white">Daftar sekarang</a>
    </div>
@endsection
