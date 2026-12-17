@extends('layouts.public', ['title' => 'Lupa Password'])

@section('content')
    <div class="mx-auto max-w-md rounded-2xl border border-slate-200 bg-white p-6">
        <h1 class="text-2xl font-bold text-[#123B70]">Lupa Password</h1>
        <p class="mt-1 text-sm text-slate-600">Masukkan email akun. Tautan reset akan dikirim jika email terdaftar.</p>
        <form method="post" action="{{ route('portal.password.email') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label class="text-sm font-medium" for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button class="w-full rounded-lg bg-[#2563EB] px-4 py-2 font-semibold text-white">Kirim Tautan Reset</button>
        </form>
        <p class="mt-4 text-sm"><a class="font-semibold text-[#2563EB]" href="{{ route('portal.login') }}">Kembali ke login</a></p>
    </div>
@endsection
