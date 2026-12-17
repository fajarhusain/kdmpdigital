@extends('layouts.public', ['title' => 'Reset Password'])

@section('content')
    <div class="mx-auto max-w-md rounded-2xl border border-slate-200 bg-white p-6">
        <h1 class="text-2xl font-bold text-[#123B70]">Reset Password</h1>
        <form method="post" action="{{ route('portal.password.store') }}" class="mt-6 space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div>
                <label class="text-sm font-medium" for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ $email }}" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="text-sm font-medium" for="password">Password baru (minimal 12 karakter)</label>
                <input id="password" name="password" type="password" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <div>
                <label class="text-sm font-medium" for="password_confirmation">Ulangi password baru</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            </div>
            <button class="w-full rounded-lg bg-[#2563EB] px-4 py-2 font-semibold text-white">Simpan Password</button>
        </form>
    </div>
@endsection
