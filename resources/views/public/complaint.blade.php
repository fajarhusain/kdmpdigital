@extends('layouts.public', ['title' => 'Pengaduan'])

@section('content')
    <a href="{{ route('portal.account') }}" class="text-sm font-semibold text-[#2563EB]">&larr; Kembali ke akun</a>
    <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h1 class="text-xl font-bold text-[#123B70]">{{ $complaint->subject }}</h1>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold">{{ ucfirst($complaint->status) }}</span>
        </div>
        <div class="mt-1 text-xs text-slate-500">{{ $complaint->ticket_number }} · {{ $complaint->created_at->format('d M Y H:i') }}</div>
        <p class="mt-4 whitespace-pre-line text-sm text-slate-700">{{ $complaint->message }}</p>

        <div class="mt-6 space-y-3">
            @forelse ($complaint->replies as $reply)
                <div class="rounded-lg {{ $reply->user_id === $complaint->user_id ? 'bg-slate-100' : 'bg-blue-50' }} p-3">
                    <div class="text-xs font-semibold">{{ $reply->user?->name ?? 'Pengurus' }}</div>
                    <div class="mt-1 whitespace-pre-line text-sm">{{ $reply->message }}</div>
                    <div class="mt-1 text-[11px] text-slate-500">{{ $reply->created_at->format('d M Y H:i') }}</div>
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada balasan. Pengurus akan menindaklanjuti pengaduan Anda.</p>
            @endforelse
        </div>
    </div>
@endsection
