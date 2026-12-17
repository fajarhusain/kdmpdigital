@extends('layouts.public', ['title' => 'Daftar'])

@section('content')
    <div class="mx-auto max-w-md rounded-2xl border border-slate-200 bg-white p-6">
        <h1 class="text-2xl font-bold text-[#123B70]">Daftar Akun Masyarakat</h1>
        <p class="mt-1 text-sm text-slate-600">Akun ini untuk melihat data pribadi dan mengajukan layanan.</p>
        <form method="post" action="{{ route('portal.register.store') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label class="text-sm font-medium" for="name">Nama lengkap</label>
                <input id="name" name="name" value="{{ old('name') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="text-sm font-medium" for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="text-sm font-medium" for="phone">Nomor telepon</label>
                <input id="phone" name="phone" value="{{ old('phone') }}" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="text-sm font-medium" for="password">Password (minimal 12 karakter)</label>
                <input id="password" name="password" type="password" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="text-sm font-medium" for="password_confirmation">Ulangi password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <label class="flex items-start gap-2 text-xs text-slate-600">
                <input type="checkbox" name="privacy_consent" value="1" required class="mt-0.5">
                <span>Saya menyetujui data pribadi saya diproses untuk layanan koperasi sesuai
                UU No. 27 Tahun 2022 tentang Pelindungan Data Pribadi. Data sensitif disimpan
                terenkripsi dan hanya diakses pihak berwenang.</span>
            </label>
            <button class="w-full rounded-lg bg-[#16A34A] px-4 py-2 font-semibold text-white">Daftar</button>
        </form>
        <p class="mt-4 text-sm text-slate-600">Sudah punya akun? <a class="font-semibold text-[#2563EB]" href="{{ route('portal.login') }}">Masuk</a></p>
    </div>
@endsection
