@extends('layouts.public', ['title' => 'Masuk'])

@section('content')
    <div class="mx-auto max-w-md rounded-2xl border border-slate-200 bg-white p-6">
        <h1 class="text-2xl font-bold text-[#123B70]">Masuk</h1>
        <p class="mt-1 text-sm text-slate-600">Gunakan akun masyarakat yang sudah terdaftar.</p>
        <form method="post" action="{{ route('portal.login.store') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label class="text-sm font-medium" for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="text-sm font-medium" for="password">Password</label>
                <input id="password" name="password" type="password" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div class="flex items-center justify-between text-sm">
                <label class="flex items-center gap-2"><input type="checkbox" name="remember" value="1"> Ingat saya</label>
                <a class="font-semibold text-[#2563EB]" href="{{ route('portal.password.request') }}">Lupa password?</a>
            </div>
            <button class="w-full rounded-lg bg-[#2563EB] px-4 py-2 font-semibold text-white">Masuk</button>
        </form>
        <p class="mt-4 text-sm text-slate-600">Belum punya akun? <a class="font-semibold text-[#2563EB]" href="{{ route('portal.register') }}">Daftar</a></p>
    </div>
@endsection
