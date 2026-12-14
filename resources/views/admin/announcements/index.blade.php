@extends('layouts.admin')

@section('title', 'Berita & Edukasi')
@section('page-title', 'Berita & Edukasi Parenting')
@section('page-subtitle', 'Kelola artikel dan pengumuman yang tampil di menu Berita Orang Tua')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Form Terbitkan Berita --}}
    <div class="card space-y-4 h-fit">
        <h3 class="panel-title">Tulis Berita / Edukasi</h3>
        <form action="{{ route('admin.announcements.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <div>
                <label class="label">Judul Artikel</label>
                <input type="text" name="title" required placeholder="Contoh: Tips Memantau Detak Jantung Anak" class="input text-sm">
            </div>
            <div>
                <label class="label">Kategori</label>
                <select name="category" required class="input text-sm">
                    <option value="Parenting">Parenting</option>
                    <option value="Kesehatan Anak">Kesehatan Anak</option>
                    <option value="Keamanan IoT">Keamanan IoT</option>
                    <option value="Pengumuman PT">Pengumuman PT</option>
                </select>
            </div>
            <div>
                <label class="label">Isi Artikel</label>
                <textarea name="content" rows="5" required minlength="10" placeholder="Tulis informasi bermanfaat untuk orang tua..." class="input text-sm"></textarea>
            </div>
            <div>
                <label class="label">Gambar Cover (Opsional)</label>
                <input type="file" name="image" accept="image/*" class="input text-xs py-1.5 bg-gray-50">
            </div>
            <button type="submit" class="w-full btn-primary py-2.5 text-xs font-bold">
                <i class="fas fa-paper-plane mr-1"></i> Terbitkan Berita
            </button>
        </form>
    </div>

    {{-- Daftar Artikel --}}
    <div class="lg:col-span-2 card space-y-4">
        <h3 class="panel-title">Daftar Artikel &amp; Pengumuman</h3>
        <div class="space-y-3">
            @forelse($announcements as $item)
                <div class="p-4 rounded-2xl border border-purple-100 bg-purple-50/30 flex items-start justify-between gap-3">
                    <div class="space-y-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $item->is_published ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600' }}">
                                {{ $item->is_published ? 'Terbit' : 'Draft' }}
                            </span>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-purple-100 text-siaga">{{ $item->category }}</span>
                            <span class="text-[10px] text-gray-400">{{ $item->created_at->format('d M Y') }}</span>
                        </div>
                        <h4 class="font-bold text-sm text-gray-900">{{ $item->title }}</h4>
                        <p class="text-xs text-gray-600 line-clamp-2">{{ $item->content }}</p>
                    </div>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <form action="{{ route('admin.announcements.toggle', $item->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn-outline text-xs py-1 px-2.5">
                                {{ $item->is_published ? 'Sembunyikan' : 'Terbitkan' }}
                            </button>
                        </form>
                        <form action="{{ route('admin.announcements.destroy', $item->id) }}" method="POST" data-confirm="Hapus berita ini?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-red-500 hover:text-red-700 p-1.5 rounded-lg hover:bg-red-50 text-xs">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="py-8 text-center text-gray-400 text-sm">Belum ada berita atau artikel parenting yang diterbitkan.</div>
            @endforelse
        </div>

        <div class="mt-4">{{ $announcements->links() }}</div>
    </div>
</div>
@endsection
