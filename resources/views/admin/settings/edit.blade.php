@extends('layouts.admin')

@section('title', 'Pengaturan Situs & Logo')
@section('page-title', 'Pengaturan Situs & Branding')
@section('page-subtitle', 'Kelola nama aplikasi, logo resmi, rekening pembayaran PT, dan parameter IoT')

@section('content')
<div class="max-w-4xl space-y-6">
    <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf
        @method('PUT')

        {{-- 1. Identitas & Logo Brand --}}
        <div class="card space-y-5">
            <div class="flex items-center gap-2.5 border-b border-gray-100 pb-3">
                <div class="icon-box icon-box--brand"><i class="fas fa-palette"></i></div>
                <div>
                    <h3 class="panel-title">Identitas &amp; Logo Brand</h3>
                    <p class="panel-subtitle">Logo yang diunggah langsung tampil di Login, Register, Sidebar, dan Favicon</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="label">Nama Aplikasi</label>
                    <input type="text" name="app_name" value="{{ old('app_name', $settings['app_name']) }}" required class="input text-sm">
                </div>
                <div>
                    <label class="label">Tagline / Slogan</label>
                    <input type="text" name="app_tagline" value="{{ old('app_tagline', $settings['app_tagline']) }}" required class="input text-sm">
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2">
                {{-- Logo Horizontal --}}
                <div class="p-4 rounded-2xl bg-purple-50/40 border border-purple-100 space-y-3">
                    <p class="text-xs font-bold text-gray-800">1. Logo Horizontal</p>
                    <div class="h-20 bg-white rounded-xl border border-purple-100 flex items-center justify-center p-2 overflow-hidden">
                        <img src="{{ \App\Models\Setting::logoUrl('logo_full', 'images/logo-full.png') }}" alt="Logo Horizontal" class="max-h-full object-contain">
                    </div>
                    <input type="file" name="logo_full" accept="image/*" class="input text-xs py-1.5 bg-white">
                </div>

                {{-- Logo App Card --}}
                <div class="p-4 rounded-2xl bg-purple-50/40 border border-purple-100 space-y-3">
                    <p class="text-xs font-bold text-gray-800">2. Logo App Card (Login/Daftar)</p>
                    <div class="h-20 bg-white rounded-xl border border-purple-100 flex items-center justify-center p-2 overflow-hidden">
                        <img src="{{ \App\Models\Setting::logoUrl('logo_card', 'images/logo-card.png') }}" alt="Logo Card" class="max-h-full object-contain">
                    </div>
                    <input type="file" name="logo_card" accept="image/*" class="input text-xs py-1.5 bg-white">
                </div>

                {{-- Logomark / Favicon --}}
                <div class="p-4 rounded-2xl bg-purple-50/40 border border-purple-100 space-y-3">
                    <p class="text-xs font-bold text-gray-800">3. Ikon / Favicon</p>
                    <div class="h-20 bg-white rounded-xl border border-purple-100 flex items-center justify-center p-2 overflow-hidden">
                        <img src="{{ \App\Models\Setting::logoUrl('logo_icon', 'images/logo-icon.png') }}" alt="Logo Icon" class="max-h-full object-contain">
                    </div>
                    <input type="file" name="logo_icon" accept="image/*" class="input text-xs py-1.5 bg-white">
                </div>
            </div>
        </div>

        {{-- 2. Kontak CS & Pembayaran PT --}}
        <div class="card space-y-4">
            <div class="flex items-center gap-2.5 border-b border-gray-100 pb-3">
                <div class="icon-box icon-box--success"><i class="fas fa-wallet"></i></div>
                <div>
                    <h3 class="panel-title">Kontak CS &amp; Pembayaran Resmi PT</h3>
                    <p class="panel-subtitle">Ditampilkan pada halaman pembayaran orang tua</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="label">WhatsApp Customer Service PT</label>
                    <input type="text" name="cs_whatsapp" value="{{ old('cs_whatsapp', $settings['cs_whatsapp']) }}" required class="input text-sm">
                </div>
                <div>
                    <label class="label">Info Rekening Resmi PT SiagaAsuh</label>
                    <input type="text" name="bank_info" value="{{ old('bank_info', $settings['bank_info']) }}" required class="input text-sm">
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-gray-50 border border-gray-200 flex flex-wrap items-center gap-4">
                <div class="w-20 h-20 rounded-xl bg-white border border-purple-100 flex items-center justify-center overflow-hidden flex-shrink-0">
                    @if($settings['qris_image'])
                        <img src="{{ asset('storage/' . $settings['qris_image']) }}" alt="QRIS PT" class="w-full h-full object-cover">
                    @else
                        <i class="fas fa-qrcode text-3xl text-siaga"></i>
                    @endif
                </div>
                <div class="flex-1 min-w-[200px] space-y-1.5">
                    <label class="label mb-0">Upload Gambar QRIS Resmi PT (Opsional)</label>
                    <input type="file" name="qris_image" accept="image/*" class="input text-xs py-1.5 bg-white">
                </div>
            </div>
        </div>

        {{-- 3. Ambang Batas IoT --}}
        <div class="card space-y-4">
            <div class="flex items-center gap-2.5 border-b border-gray-100 pb-3">
                <div class="icon-box icon-box--warning"><i class="fas fa-microchip"></i></div>
                <div>
                    <h3 class="panel-title">Parameter Ambang Batas IoT</h3>
                    <p class="panel-subtitle">Batas normal detak jantung (BPM) anak pada sistem pemantauan</p>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="label">Batas Minimum BPM Normal</label>
                    <input type="number" name="bpm_min" value="{{ old('bpm_min', $settings['bpm_min']) }}" min="30" max="100" required class="input text-sm">
                </div>
                <div>
                    <label class="label">Batas Maksimum BPM Normal</label>
                    <input type="number" name="bpm_max" value="{{ old('bpm_max', $settings['bpm_max']) }}" min="100" max="220" required class="input text-sm">
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn-primary py-3 px-6 text-sm font-bold shadow-lg shadow-purple-500/25">
                <i class="fas fa-save mr-1.5"></i> Simpan Pengaturan Situs
            </button>
        </div>
    </form>
</div>
@endsection
