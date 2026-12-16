@extends('layouts.public', ['title' => 'Minimarket'])

@section('content')
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-[#123B70]">Katalog Minimarket</h1>
            <p class="mt-1 text-sm text-slate-600">Harga aktual dari data gerai. Ketersediaan akhir dicek di kasir.</p>
        </div>
        <form method="get" class="flex gap-2">
            <input name="q" value="{{ $search }}" placeholder="Cari produk" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <button class="rounded-lg bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white">Cari</button>
        </form>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2 md:grid-cols-4">
        @forelse ($products as $product)
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <div class="font-semibold">{{ $product->name }}</div>
                <div class="mt-1 text-xs text-slate-500">{{ $product->sku }}</div>
                <div class="mt-2 font-bold text-[#123B70]">Rp {{ number_format((float) $product->sell_price, 0, ',', '.') }}</div>
            </div>
        @empty
            <div class="rounded-xl border border-dashed border-slate-300 p-6 text-sm text-slate-500 sm:col-span-2 md:col-span-4">
                Produk tidak ditemukan.
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $products->links() }}</div>
@endsection
