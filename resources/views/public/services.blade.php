@extends('layouts.public', ['title' => 'Layanan'])

@section('content')
    <h1 class="text-2xl font-bold text-[#123B70]">Layanan Koperasi</h1>
    <div class="mt-6 grid gap-4 md:grid-cols-2">
        @foreach ([
            ['Minimarket', 'Belanja kebutuhan harian dengan harga transparan dan stok yang tercatat.', route('portal.market')],
            ['LPG 3 kg', 'Registrasi penerima, informasi kuota, dan riwayat pembelian.', route('portal.lpg')],
            ['Pupuk Bersubsidi', 'Informasi alokasi resmi dan penebusan petani terverifikasi.', route('portal.fertilizer')],
            ['Pengaduan Masyarakat', 'Sampaikan pengaduan dan pantau balasan pengurus.', route('portal.contact')],
        ] as [$title, $description, $link])
            <a href="{{ $link }}" class="rounded-xl border border-slate-200 bg-white p-5 hover:border-[#2563EB]">
                <h2 class="font-bold">{{ $title }}</h2>
                <p class="mt-2 text-sm text-slate-600">{{ $description }}</p>
            </a>
        @endforeach
    </div>
@endsection
