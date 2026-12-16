@extends('layouts.public', ['title' => 'Akun Saya'])

@section('content')
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-[#123B70]">Akun Saya</h1>
            <p class="text-sm text-slate-600">{{ auth()->user()->name }} · {{ auth()->user()->email }}</p>
        </div>
        <form method="post" action="{{ route('portal.logout') }}">
            @csrf
            <button class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold">Keluar</button>
        </form>
    </div>

    <div class="mt-6 grid gap-4 md:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-bold">Profil &amp; Identitas</h2>
            @if ($person)
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between"><dt>Nama data</dt><dd class="font-medium">{{ $person->name }}</dd></div>
                    <div class="flex justify-between"><dt>NIK</dt><dd class="font-mono">{{ $person->maskedNik() }}</dd></div>
                    <div class="flex justify-between"><dt>Telepon</dt><dd>{{ $person->phone ?? '-' }}</dd></div>
                    <div class="flex justify-between"><dt>Status verifikasi</dt><dd>{{ ucfirst($person->verification_status) }}</dd></div>
                </dl>
            @else
                <p class="mt-2 text-sm text-slate-600">Data kependudukan belum terhubung. Hubungi pengurus untuk verifikasi NIK/KK.</p>
            @endif
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-bold">Data Keluarga</h2>
            @php($family = $person?->families->first())
            @if ($family)
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between"><dt>Nomor KK</dt><dd class="font-mono">{{ $family->maskedKk() }}</dd></div>
                    <div class="flex justify-between"><dt>Alamat</dt><dd>{{ $family->address ?? '-' }}</dd></div>
                    <div class="flex justify-between"><dt>Status</dt><dd>{{ ucfirst($family->verification_status) }}</dd></div>
                </dl>
            @else
                <p class="mt-2 text-sm text-slate-600">Belum ada data keluarga terhubung.</p>
            @endif
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-bold">LPG 3 kg</h2>
            @if ($registration)
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between"><dt>Nomor registrasi</dt><dd>{{ $registration->number }}</dd></div>
                    <div class="flex justify-between"><dt>Status</dt><dd>{{ str_replace('_', ' ', ucfirst($registration->status)) }}</dd></div>
                    <div class="flex justify-between"><dt>Kebijakan kuota</dt><dd>{{ $quotaPolicy ? $quotaPolicy->max_cylinders.' tabung / '.$quotaPolicy->period_days.' hari' : 'Belum ada' }}</dd></div>
                    <div class="flex justify-between"><dt>Perkiraan boleh membeli lagi</dt><dd>{{ $nextAllowed?->format('d M Y') ?? '-' }}</dd></div>
                </dl>
                <div class="mt-4">
                    <h3 class="text-xs font-semibold uppercase text-slate-500">Riwayat pembelian</h3>
                    <div class="mt-2 divide-y divide-slate-100 text-sm">
                        @forelse ($lpgHistory as $history)
                            <div class="flex justify-between py-2">
                                <span>{{ $history->distributed_at->format('d M Y H:i') }}</span>
                                <span>{{ $history->quantity }} tabung · {{ ucfirst($history->status) }}</span>
                            </div>
                        @empty
                            <p class="py-2 text-slate-500">Belum ada riwayat.</p>
                        @endforelse
                    </div>
                </div>
            @else
                <p class="mt-2 text-sm text-slate-600">Belum ada registrasi LPG atas nama Anda.</p>
            @endif
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-bold">Pupuk Bersubsidi</h2>
            @if ($farmer)
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between"><dt>Status petani</dt><dd>{{ ucfirst($farmer->verification_status) }}</dd></div>
                    <div class="flex justify-between"><dt>Referensi e-RDKK</dt><dd>{{ $farmer->erdkk_reference ?? '-' }}</dd></div>
                </dl>
                <div class="mt-4">
                    <h3 class="text-xs font-semibold uppercase text-slate-500">Alokasi</h3>
                    <div class="mt-2 divide-y divide-slate-100 text-sm">
                        @forelse ($allocations as $allocation)
                            <div class="flex justify-between py-2">
                                <span>{{ $allocation->fertilizer?->name }}</span>
                                <span>{{ $allocation->remaining() }} {{ $allocation->fertilizer?->unit }} sisa</span>
                            </div>
                        @empty
                            <p class="py-2 text-slate-500">Belum ada alokasi.</p>
                        @endforelse
                    </div>
                </div>
            @else
                <p class="mt-2 text-sm text-slate-600">Anda belum terdaftar sebagai petani penerima alokasi.</p>
            @endif
        </div>
    </div>

    <div class="mt-6 grid gap-4 md:grid-cols-2">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-bold">Ajukan Pengaduan</h2>
            <form method="post" action="{{ route('portal.complaint.store') }}" class="mt-3 space-y-3">
                @csrf
                <div>
                    <label class="text-sm font-medium" for="subject">Subjek</label>
                    <input id="subject" name="subject" required maxlength="150" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="text-sm font-medium" for="message">Isi pengaduan</label>
                    <textarea id="message" name="message" rows="4" required maxlength="2000" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <button class="rounded-lg bg-[#2563EB] px-4 py-2 text-sm font-semibold text-white">Kirim Pengaduan</button>
            </form>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-bold">Pengaduan Saya</h2>
            <div class="mt-3 divide-y divide-slate-100 text-sm">
                @forelse ($complaints as $complaint)
                    <a href="{{ route('portal.complaint', $complaint) }}" class="block py-2 hover:text-[#2563EB]">
                        <div class="flex justify-between">
                            <span class="font-medium">{{ $complaint->subject }}</span>
                            <span class="text-xs">{{ ucfirst($complaint->status) }}</span>
                        </div>
                        <div class="text-xs text-slate-500">{{ $complaint->ticket_number }} · {{ $complaint->created_at->format('d M Y') }}</div>
                    </a>
                @empty
                    <p class="py-2 text-slate-500">Belum ada pengaduan.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="mt-6 rounded-xl border border-slate-200 bg-white p-5">
        <h2 class="font-bold">Pengumuman</h2>
        <div class="mt-3 divide-y divide-slate-100 text-sm">
            @forelse ($announcements as $announcement)
                <a href="{{ route('portal.announcement', $announcement) }}" class="block py-2 hover:text-[#2563EB]">
                    <div class="font-medium">{{ $announcement->title }}</div>
                    <div class="text-xs text-slate-500">{{ $announcement->published_at?->format('d M Y') }}</div>
                </a>
            @empty
                <p class="py-2 text-slate-500">Belum ada pengumuman.</p>
            @endforelse
        </div>
    </div>
@endsection
