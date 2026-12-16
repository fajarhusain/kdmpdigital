@extends('layouts.public', ['title' => 'Kontak & Pengaduan'])

@section('content')
    <h1 class="text-2xl font-bold text-[#123B70]">Kontak &amp; Pengaduan</h1>
    <div class="mt-6 grid gap-4 md:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5 text-sm">
            <h2 class="font-bold">Kantor Koperasi</h2>
            <p class="mt-2">{{ $settings['address'] ?? 'Alamat belum diisi pengurus' }}</p>
            <p>{{ $settings['phone'] ?? 'Telepon belum diisi pengurus' }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 text-sm">
            <h2 class="font-bold">Pengaduan</h2>
            <p class="mt-2 text-slate-600">Pengaduan hanya dapat dikirim setelah masuk ke akun Anda agar balasan tercatat dan dapat dipantau.</p>
            <a href="{{ auth()->check() ? route('portal.account') : route('portal.login') }}" class="mt-3 inline-block rounded-lg bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white">
                {{ auth()->check() ? 'Buka Akun Saya' : 'Masuk untuk mengadu' }}
            </a>
        </div>
    </div>
@endsection
