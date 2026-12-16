<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'KDMP DIGITAL' }} — Koperasi Desa Merah Putih Mangunrekso</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#F8FAFC] text-[#1E293B]">
    @if (\App\Modules\Core\Models\Setting::query()->where('group', 'demo')->where('key', 'active')->value('value') === '1')
        <div class="bg-amber-100 px-4 py-2 text-center text-xs font-semibold text-amber-900">
            DATA SIMULASI — bukan data operasional nyata.
        </div>
    @endif
    <header class="bg-[#123B70] text-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4">
            <a href="{{ route('portal.home') }}" class="flex items-center gap-3">
                <span class="grid h-10 w-10 place-items-center rounded-lg bg-[#2563EB] font-bold">K</span>
                <span>
                    <span class="block text-lg font-bold tracking-wide">KDMP DIGITAL</span>
                    <span class="block text-xs text-blue-200">Koperasi Desa Merah Putih Mangunrekso</span>
                </span>
            </a>
            <nav class="hidden items-center gap-5 text-sm md:flex">
                <a class="hover:text-blue-200" href="{{ route('portal.profile') }}">Profil</a>
                <a class="hover:text-blue-200" href="{{ route('portal.services') }}">Layanan</a>
                <a class="hover:text-blue-200" href="{{ route('portal.market') }}">Minimarket</a>
                <a class="hover:text-blue-200" href="{{ route('portal.lpg') }}">LPG</a>
                <a class="hover:text-blue-200" href="{{ route('portal.fertilizer') }}">Pupuk</a>
                <a class="hover:text-blue-200" href="{{ route('portal.announcements') }}">Pengumuman</a>
                <a class="hover:text-blue-200" href="{{ route('portal.contact') }}">Kontak</a>
                @auth
                    <a class="rounded-lg bg-[#16A34A] px-3 py-2 font-semibold" href="{{ route('portal.account') }}">Akun Saya</a>
                @else
                    <a class="rounded-lg bg-[#2563EB] px-3 py-2 font-semibold" href="{{ route('portal.login') }}">Masuk</a>
                @endauth
            </nav>
            <a class="rounded-lg bg-[#2563EB] px-3 py-2 text-sm font-semibold md:hidden" href="{{ auth()->check() ? route('portal.account') : route('portal.login') }}">
                {{ auth()->check() ? 'Akun' : 'Masuk' }}
            </a>
        </div>
        <div class="border-t border-blue-900/40 px-4 py-2 md:hidden">
            <div class="mx-auto flex max-w-6xl gap-4 overflow-x-auto text-xs whitespace-nowrap">
                <a href="{{ route('portal.profile') }}">Profil</a>
                <a href="{{ route('portal.services') }}">Layanan</a>
                <a href="{{ route('portal.market') }}">Minimarket</a>
                <a href="{{ route('portal.lpg') }}">LPG</a>
                <a href="{{ route('portal.fertilizer') }}">Pupuk</a>
                <a href="{{ route('portal.announcements') }}">Pengumuman</a>
                <a href="{{ route('portal.contact') }}">Kontak</a>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-8">
        @if (session('status'))
            <div class="mb-6 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="mt-12 bg-[#123B70] py-8 text-sm text-blue-100">
        <div class="mx-auto grid max-w-6xl gap-6 px-4 md:grid-cols-3">
            <div>
                <div class="text-base font-bold text-white">KDMP DIGITAL</div>
                <p class="mt-2 text-xs leading-relaxed text-blue-200">
                    Sistem administrasi pendukung Koperasi Desa Merah Putih Mangunrekso.
                    Bukan aplikasi resmi pemerintah dan tidak terintegrasi dengan sistem pemerintah.
                </p>
            </div>
            <div class="text-xs leading-relaxed">
                <div class="font-semibold text-white">Alamat &amp; Kontak</div>
                <p>{{ $settings['address'] ?? 'Alamat belum diisi pengurus' }}</p>
                <p>{{ $settings['phone'] ?? 'Telepon belum diisi pengurus' }}</p>
                <p>{{ $settings['legal'] ?? '' }}</p>
            </div>
            <div class="text-xs leading-relaxed">
                <div class="font-semibold text-white">Tautan</div>
                <div class="mt-1 flex flex-col gap-1">
                    <a class="hover:text-white" href="{{ route('portal.announcements') }}">Pengumuman</a>
                    <a class="hover:text-white" href="{{ route('portal.contact') }}">Pengaduan &amp; Kontak</a>
                    <a class="hover:text-white" href="{{ route('portal.login') }}">Masuk / Daftar</a>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
