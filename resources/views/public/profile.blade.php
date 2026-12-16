@extends('layouts.public', ['title' => 'Profil KDMP'])

@section('content')
    <div class="rounded-2xl border border-slate-200 bg-white p-6">
        <h1 class="text-2xl font-bold text-[#123B70]">Profil Koperasi</h1>
        <p class="mt-3 text-sm leading-relaxed text-slate-700">
            Koperasi Desa Merah Putih Mangunrekso adalah koperasi desa yang mengelola unit usaha minimarket,
            agen LPG 3 kg, pengecer pupuk bersubsidi, dan layanan keuangan koperasi.
        </p>
        <dl class="mt-6 grid gap-4 text-sm md:grid-cols-2">
            <div><dt class="font-semibold">Nama</dt><dd>Koperasi Desa Merah Putih Mangunrekso</dd></div>
            <div><dt class="font-semibold">Alamat</dt><dd>{{ $settings['address'] ?? 'Belum diisi pengurus' }}</dd></div>
            <div><dt class="font-semibold">Telepon</dt><dd>{{ $settings['phone'] ?? 'Belum diisi pengurus' }}</dd></div>
            <div><dt class="font-semibold">Badan hukum</dt><dd>{{ $settings['legal'] ?? 'Belum diisi pengurus' }}</dd></div>
        </dl>
        <p class="mt-6 rounded-lg bg-amber-50 p-3 text-xs text-amber-800">
            Aplikasi ini adalah sistem administrasi pendukung milik koperasi, bukan aplikasi resmi pemerintah.
        </p>
    </div>
@endsection
