@extends('layouts.public', ['title' => 'Beranda'])

@section('content')
    <section class="rounded-2xl bg-gradient-to-br from-[#123B70] to-[#2563EB] px-6 py-12 text-white">
        <h1 class="text-3xl font-bold md:text-4xl">Satu sistem untuk seluruh layanan koperasi desa</h1>
        <p class="mt-3 max-w-2xl text-blue-100">
            Minimarket, LPG 3 kg, pupuk bersubsidi, keuangan, dan pelayanan masyarakat dalam satu sistem terpadu.
            Data hanya dapat dilihat oleh pihak yang berwenang dan pemilik data.
        </p>
        <div class="mt-6 flex flex-wrap gap-3">
            <a href="{{ route('portal.register') }}" class="rounded-lg bg-[#16A34A] px-4 py-2 font-semibold">Daftar Anggota</a>
            <a href="{{ route('portal.services') }}" class="rounded-lg bg-white px-4 py-2 font-semibold text-[#123B70]">Lihat Layanan</a>
        </div>
    </section>

    <section class="mt-8 grid gap-4 md:grid-cols-3">
        <a href="{{ route('portal.market') }}" class="rounded-xl border border-slate-200 bg-white p-5 hover:border-[#2563EB]">
            <div class="text-sm font-semibold text-[#2563EB]">Minimarket</div>
            <h2 class="mt-1 text-lg font-bold">Kebutuhan harian</h2>
            <p class="mt-2 text-sm text-slate-600">Harga dan stok tersedia langsung dari data gerai.</p>
        </a>
        <a href="{{ route('portal.lpg') }}" class="rounded-xl border border-slate-200 bg-white p-5 hover:border-[#2563EB]">
            <div class="text-sm font-semibold text-[#2563EB]">LPG 3 kg</div>
            <h2 class="mt-1 text-lg font-bold">Registrasi &amp; kuota</h2>
            <p class="mt-2 text-sm text-slate-600">Kebijakan kuota operasional koperasi yang transparan.</p>
        </a>
        <a href="{{ route('portal.fertilizer') }}" class="rounded-xl border border-slate-200 bg-white p-5 hover:border-[#2563EB]">
            <div class="text-sm font-semibold text-[#2563EB]">Pupuk Bersubsidi</div>
            <h2 class="mt-1 text-lg font-bold">Alokasi petani</h2>
            <p class="mt-2 text-sm text-slate-600">Alokasi resmi diimpor dari berkas, bukan data karangan.</p>
        </a>
    </section>

    <section class="mt-10">
        <div class="flex items-end justify-between">
            <h2 class="text-xl font-bold">Pengumuman Terbaru</h2>
            <a class="text-sm font-semibold text-[#2563EB]" href="{{ route('portal.announcements') }}">Semua pengumuman</a>
        </div>
        <div class="mt-4 grid gap-4 md:grid-cols-3">
            @forelse ($announcements as $announcement)
                <a href="{{ route('portal.announcement', $announcement) }}" class="rounded-xl border border-slate-200 bg-white p-5 hover:border-[#2563EB]">
                    <div class="text-xs text-slate-500">{{ $announcement->published_at?->format('d M Y') }}</div>
                    <h3 class="mt-1 font-semibold">{{ $announcement->title }}</h3>
                    <p class="mt-2 line-clamp-3 text-sm text-slate-600">{{ \Illuminate\Support\Str::limit(strip_tags($announcement->body), 120) }}</p>
                </a>
            @empty
                <div class="rounded-xl border border-dashed border-slate-300 p-6 text-sm text-slate-500 md:col-span-3">
                    Belum ada pengumuman yang dipublikasikan.
                </div>
            @endforelse
        </div>
    </section>

    <section class="mt-10">
        <div class="flex items-end justify-between">
            <h2 class="text-xl font-bold">Produk Minimarket</h2>
            <a class="text-sm font-semibold text-[#2563EB]" href="{{ route('portal.market') }}">Lihat katalog</a>
        </div>
        @if ($products->isEmpty())
            <div class="mt-4 rounded-xl border border-dashed border-slate-300 p-6 text-sm text-slate-500">Belum ada produk aktif.</div>
        @else
            <div class="mt-4 grid gap-4 sm:grid-cols-2 md:grid-cols-4">
                @foreach ($products as $product)
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <div class="text-sm font-semibold">{{ $product->name }}</div>
                        <div class="mt-1 text-xs text-slate-500">{{ $product->sku }}</div>
                        <div class="mt-2 font-bold text-[#123B70]">Rp {{ number_format((float) $product->sell_price, 0, ',', '.') }}</div>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
@endsection
