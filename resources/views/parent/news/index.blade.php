@extends('layouts.parent')

@section('title', 'Berita & Edukasi')
@section('page-title', 'Berita & Edukasi')
@section('page-subtitle', 'Informasi parenting & pengumuman resmi SiagaAsuh')

@section('content')
<div class="space-y-3.5">
    @forelse($articles as $art)
        <article class="bg-white rounded-3xl p-4 border border-purple-100 shadow-xs space-y-2.5">
            @if($art->image_path)
                <img src="{{ asset('storage/' . $art->image_path) }}" alt="{{ $art->title }}"
                     class="w-full h-40 object-cover rounded-2xl border border-purple-50">
            @endif
            <div class="flex items-center justify-between gap-2">
                <span class="bg-purple-100 text-siaga text-[10px] font-bold px-2.5 py-0.5 rounded-full">
                    {{ $art->category }}
                </span>
                <span class="text-[11px] text-gray-400">
                    {{ ($art->published_at ?? $art->created_at)->format('d M Y') }}
                </span>
            </div>
            <h3 class="font-bold text-sm text-gray-900 leading-snug">{{ $art->title }}</h3>
            <p class="text-xs text-gray-600 leading-relaxed whitespace-pre-line">{{ $art->content }}</p>
        </article>
    @empty
        <div class="empty-card">
            <div class="empty-card__icon"><i class="fa-solid fa-newspaper"></i></div>
            <h3 class="empty-card__title">Belum Ada Berita</h3>
            <p class="empty-card__text">Artikel parenting dan pengumuman resmi dari PT SiagaAsuh akan tampil di sini.</p>
        </div>
    @endforelse

    @if(method_exists($articles, 'links'))
        <div>{{ $articles->links() }}</div>
    @endif
</div>
@endsection
