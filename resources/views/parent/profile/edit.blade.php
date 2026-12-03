@extends('layouts.parent')

@section('title', 'Profil Saya')
@section('page-title', 'Profil Akun Orang Tua')
@section('page-subtitle', 'Kelola foto profil, kontak WhatsApp & keamanan akun')

@section('content')
<div class="space-y-4">
    <div class="bg-white rounded-3xl p-4 border border-purple-100 shadow-xs">
        <form action="{{ route('parent.profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
            @csrf
            @method('PUT')

            {{-- Foto Profil + Live Preview --}}
            <div class="flex flex-col items-center text-center gap-3 pb-3 border-b border-gray-100">
                <div class="relative">
                    @if($user->foto)
                        <img id="parentFotoPreview" src="{{ asset('storage/' . $user->foto) }}" alt="{{ $user->name }}"
                             class="w-20 h-20 rounded-full object-cover border-4 border-purple-100 shadow">
                    @else
                        <div id="parentFotoFallback" class="w-20 h-20 rounded-full bg-purple-100 text-siaga flex items-center justify-center font-bold text-2xl border-4 border-purple-50 shadow">
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        </div>
                        <img id="parentFotoPreview" src="" alt="Preview" class="hidden w-20 h-20 rounded-full object-cover border-4 border-purple-100 shadow">
                    @endif
                </div>
                <label class="cursor-pointer inline-flex items-center gap-1.5 bg-purple-50 hover:bg-purple-100 text-siaga text-xs font-bold px-3.5 py-1.5 rounded-full transition">
                    <i class="fa-solid fa-camera"></i> Ganti Foto Profil
                    <input type="file" name="foto" id="parentFotoInput" accept="image/*" class="hidden">
                </label>
            </div>

            <div>
                <label class="label">Nama Lengkap</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="input text-sm">
            </div>

            <div>
                <label class="label">Email (Tidak dapat diubah)</label>
                <input type="email" value="{{ $user->email }}" disabled class="input text-sm bg-gray-50 text-gray-500">
            </div>

            <div>
                <label class="label">Nomor WhatsApp / HP</label>
                <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" required class="input text-sm">
            </div>

            <div class="pt-2 border-t border-gray-100 space-y-3">
                <p class="text-xs font-bold text-gray-600 uppercase">Ubah Kata Sandi (Opsional)</p>
                <div>
                    <label class="label">Kata Sandi Baru</label>
                    <input type="password" name="password" minlength="6" placeholder="Kosongkan jika tidak ingin mengubah" class="input text-sm">
                </div>
                <div>
                    <label class="label">Konfirmasi Kata Sandi Baru</label>
                    <input type="password" name="password_confirmation" minlength="6" class="input text-sm">
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="w-full btn-primary py-3 rounded-2xl font-bold shadow-lg shadow-purple-500/30">
                    Simpan Perubahan Profil
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('parentFotoInput')?.addEventListener('change', function (e) {
    const file = e.target.files?.[0];
    if (!file) return;
    const preview = document.getElementById('parentFotoPreview');
    const fallback = document.getElementById('parentFotoFallback');
    const reader = new FileReader();
    reader.onload = (ev) => {
        if (preview) {
            preview.src = ev.target.result;
            preview.classList.remove('hidden');
        }
        fallback?.classList.add('hidden');
    };
    reader.readAsDataURL(file);
});
</script>
@endpush
