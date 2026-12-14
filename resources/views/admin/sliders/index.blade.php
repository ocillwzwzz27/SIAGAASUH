@extends('layouts.admin')

@section('title', 'Banner & Slider Beranda')
@section('page-title', 'Banner / Slider Beranda')
@section('page-subtitle', 'Kelola banner promo yang tampil di bagian atas Beranda Orang Tua')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    {{-- Form Tambah Slider --}}
    <div class="card space-y-4 h-fit">
        <h3 class="panel-title">Tambah Banner Baru</h3>
        <form action="{{ route('admin.sliders.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <div>
                <label class="label">Judul Banner</label>
                <input type="text" name="title" required placeholder="Contoh: Butuh Pengasuh Hari Ini?" class="input text-sm">
            </div>
            <div>
                <label class="label">Subjudul / Deskripsi Singkat</label>
                <input type="text" name="subtitle" placeholder="Contoh: Temukan pengasuh terpercaya dengan cepat." class="input text-sm">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label">Badge (Opsional)</label>
                    <input type="text" name="badge_text" value="Terverifikasi" class="input text-sm">
                </div>
                <div>
                    <label class="label">Urutan</label>
                    <input type="number" name="sort_order" value="1" min="0" class="input text-sm">
                </div>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label">Teks Tombol</label>
                    <input type="text" name="cta_label" value="Pesan Sekarang" required class="input text-sm">
                </div>
                <div>
                    <label class="label">Link Tujuan</label>
                    <input type="text" name="cta_url" placeholder="/parent/caregivers" class="input text-sm">
                </div>
            </div>
            <div>
                <label class="label">Gambar Ilustrasi (Opsional)</label>
                <input type="file" name="image" accept="image/*" class="input text-xs py-1.5 bg-gray-50">
            </div>
            <button type="submit" class="w-full btn-primary py-2.5 text-xs font-bold">
                <i class="fas fa-plus mr-1"></i> Tambah Banner
            </button>
        </form>
    </div>

    {{-- Daftar Slider --}}
    <div class="lg:col-span-2 card space-y-4">
        <h3 class="panel-title">Daftar Banner Aktif</h3>
        <div class="space-y-3">
            @forelse($sliders as $sl)
                <div class="p-4 rounded-2xl border border-purple-100 bg-purple-50/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="space-y-1 min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full {{ $sl->is_active ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600' }}">
                                {{ $sl->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                            @if($sl->badge_text)
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-purple-100 text-siaga">{{ $sl->badge_text }}</span>
                            @endif
                            <span class="text-[10px] text-gray-400">Urutan #{{ $sl->sort_order }}</span>
                        </div>
                        <h4 class="font-bold text-sm text-gray-900">{{ $sl->title }}</h4>
                        @if($sl->subtitle)
                            <p class="text-xs text-gray-600">{{ $sl->subtitle }}</p>
                        @endif
                    </div>

                    <div class="flex items-center gap-2 flex-shrink-0">
                        <form action="{{ route('admin.sliders.toggle', $sl->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn-outline text-xs py-1 px-2.5">
                                {{ $sl->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>
                        <form action="{{ route('admin.sliders.destroy', $sl->id) }}" method="POST" data-confirm="Hapus banner ini?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-red-500 hover:text-red-700 p-1.5 rounded-lg hover:bg-red-50 text-xs">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="py-8 text-center text-gray-400 text-sm">
                    Belum ada banner kustom (Beranda Orang Tua menampilkan banner default SiagaAsuh).
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection
