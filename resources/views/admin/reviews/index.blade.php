@extends('layouts.admin')

@section('title', 'Rating & Ulasan')
@section('page-title', 'Rating & Ulasan Layanan')
@section('page-subtitle', 'Pantau penilaian orang tua terhadap kinerja mitra pengasuh')

@section('content')
<div class="space-y-6">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 max-w-2xl">
        <div class="stat-card stat-card--warning">
            <div class="stat-card__bg-icon"><i class="fas fa-star"></i></div>
            <p class="stat-card__label">Rata-Rata Rating Platform</p>
            <h3 class="stat-card__value">{{ $avgRating > 0 ? number_format($avgRating, 1) : '-' }} ★</h3>
            <p class="stat-card__meta">Dari {{ $totalReviews }} ulasan masuk</p>
        </div>
        <div class="stat-card stat-card--primary">
            <div class="stat-card__bg-icon"><i class="fas fa-comments"></i></div>
            <p class="stat-card__label">Total Ulasan Terverifikasi</p>
            <h3 class="stat-card__value">{{ $totalReviews }}</h3>
            <p class="stat-card__meta">Hanya dari sesi yang telah selesai</p>
        </div>
    </div>

    <div class="card space-y-4">
        <form method="GET" action="{{ route('admin.reviews.index') }}" class="flex flex-wrap items-center gap-3">
            <select name="rating" class="input text-sm py-2 max-w-[200px]">
                <option value="">Semua Bintang</option>
                @for($star = 5; $star >= 1; $star--)
                    <option value="{{ $star }}" @selected((int) request('rating') === $star)>{{ $star }} Bintang</option>
                @endfor
            </select>
            <button type="submit" class="btn-primary text-xs py-2.5 px-4">Filter</button>
            @if(request('rating'))
                <a href="{{ route('admin.reviews.index') }}" class="text-xs text-gray-500 underline">Reset</a>
            @endif
        </form>

        <div class="space-y-3">
            @forelse($reviews as $rev)
                <div class="p-4 rounded-2xl bg-purple-50/30 border border-purple-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 text-xs">
                            <span class="font-bold text-gray-900">{{ $rev->parent?->name ?? '-' }}</span>
                            <span class="text-gray-400">&rarr;</span>
                            <span class="font-bold text-siaga">{{ $rev->caregiver?->name ?? '-' }}</span>
                            <span class="text-gray-400">({{ $rev->child?->nama ?? '-' }})</span>
                        </div>
                        <div class="text-amber-500 text-xs font-bold">
                            @for($i = 1; $i <= 5; $i++)
                                <i class="fas fa-star {{ $i <= round($rev->rating) ? 'text-amber-400' : 'text-gray-300' }}"></i>
                            @endfor
                            <span class="text-gray-700 ml-1">{{ number_format($rev->rating, 1) }}</span>
                        </div>
                        @if($rev->ulasan)
                            <p class="text-sm text-gray-700">"{{ $rev->ulasan }}"</p>
                        @endif
                    </div>
                    <a href="{{ route('admin.sessions.show', $rev->id) }}" class="btn-outline text-xs py-1.5 px-3 flex-shrink-0">
                        Detail Sesi
                    </a>
                </div>
            @empty
                <div class="py-8 text-center text-gray-400 text-sm">Belum ada rating atau ulasan masuk.</div>
            @endforelse
        </div>

        <div class="mt-4">{{ $reviews->links() }}</div>
    </div>
</div>
@endsection
