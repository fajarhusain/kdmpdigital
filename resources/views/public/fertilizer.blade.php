@extends('layouts.public', ['title' => 'Pupuk Bersubsidi'])

@section('content')
    <h1 class="text-2xl font-bold text-[#123B70]">Pupuk Bersubsidi</h1>
    <p class="mt-2 text-sm text-slate-600">
        Data alokasi petani berasal dari berkas resmi yang diimpor pengurus, lengkap dengan sumber, tanggal impor,
        dan riwayat. Sistem tidak terhubung API e-RDKK/i-Pubers dan tidak menggantikan sistem resmi pemerintah.
    </p>

    <div class="mt-6 rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="font-bold">Jenis pupuk</h2>
        @forelse ($fertilizers as $fertilizer)
            <div class="mt-2 flex justify-between border-b border-slate-100 py-2 text-sm">
                <span>{{ $fertilizer->name }}</span>
                <span class="font-semibold">Rp {{ number_format((float) $fertilizer->price, 0, ',', '.') }} / {{ $fertilizer->unit }}</span>
            </div>
        @empty
            <p class="mt-2 text-sm text-slate-500">Belum ada produk pupuk aktif.</p>
        @endforelse
    </div>

    <div class="mt-6 rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="font-bold">Ketentuan penebusan</h2>
        <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-slate-700">
            <li>Petani harus terdaftar dan terverifikasi pengurus.</li>
            <li>Alokasi per petani harus sudah diverifikasi.</li>
            <li>Penebusan tidak boleh melebihi sisa alokasi dan stok yang tersedia.</li>
        </ul>
    </div>
@endsection
