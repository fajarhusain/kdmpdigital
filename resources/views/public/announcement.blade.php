@extends('layouts.public', ['title' => $announcement->title])

@section('content')
    <article class="rounded-2xl border border-slate-200 bg-white p-6">
        <div class="text-xs text-slate-500">{{ $announcement->published_at?->format('d M Y H:i') }}</div>
        <h1 class="mt-1 text-2xl font-bold text-[#123B70]">{{ $announcement->title }}</h1>
        <div class="prose prose-sm mt-4 max-w-none text-slate-700">{!! nl2br(e($announcement->body)) !!}</div>
    </article>
    <a href="{{ route('portal.announcements') }}" class="mt-4 inline-block text-sm font-semibold text-[#2563EB]">&larr; Kembali</a>
@endsection
