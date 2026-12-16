@extends('layouts.public', ['title' => 'Pengumuman'])

@section('content')
    <h1 class="text-2xl font-bold text-[#123B70]">Pengumuman</h1>
    <div class="mt-6 space-y-4">
        @forelse ($announcements as $announcement)
            <a href="{{ route('portal.announcement', $announcement) }}" class="block rounded-xl border border-slate-200 bg-white p-5 hover:border-[#2563EB]">
                <div class="text-xs text-slate-500">{{ $announcement->published_at?->format('d M Y H:i') }}</div>
                <h2 class="mt-1 text-lg font-semibold">{{ $announcement->title }}</h2>
                <p class="mt-2 text-sm text-slate-600">{{ \Illuminate\Support\Str::limit(strip_tags($announcement->body), 200) }}</p>
            </a>
        @empty
            <div class="rounded-xl border border-dashed border-slate-300 p-6 text-sm text-slate-500">Belum ada pengumuman.</div>
        @endforelse
    </div>
    <div class="mt-6">{{ $announcements->links() }}</div>
@endsection
