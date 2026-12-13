@extends('layouts.admin')

@section('title', 'Detail Sesi #' . $session->id)
@section('page-title', 'Detail Sesi Pengasuhan #' . $session->id)
@section('page-subtitle', 'Pemantauan sensor BPM, pintu, GPS, foto kondisi anak, dan pembayaran')

@section('content')
@php
    $latest = $session->latestReading;
    $gpsLat = $session->caregiver_lat ?? $latest?->latitude;
    $gpsLng = $session->caregiver_lng ?? $latest?->longitude;
    $hasCoords = $gpsLat !== null && $gpsLng !== null;
    $mapEmbedUrl = $hasCoords
        ? sprintf(
            'https://www.openstreetmap.org/export/embed.html?bbox=%f,%f,%f,%f&layer=mapnik&marker=%f,%f',
            $gpsLng - 0.004, $gpsLat - 0.004, $gpsLng + 0.004, $gpsLat + 0.004,
            $gpsLat, $gpsLng
        )
        : '';
@endphp

<div class="space-y-6">
    <div class="flex items-center justify-between gap-3">
        <a href="{{ route('admin.sessions.index') }}" class="inline-flex items-center gap-2 text-sm text-siaga font-semibold hover:underline">
            <i class="fas fa-arrow-left"></i> Kembali ke Daftar Sesi
        </a>
        @if($session->status === 'berjalan')
            <button type="button" onclick="location.reload()" class="btn-outline text-xs py-1.5 px-3 inline-flex items-center gap-1.5">
                <i class="fas fa-rotate"></i> Refresh Data Live
            </button>
        @endif
    </div>

    {{-- Ringkasan Sesi --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="card">
            <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Informasi Anak</h4>
            <div class="text-base font-bold text-gray-800">{{ $session->child->nama }}</div>
            <p class="text-xs text-gray-500 mt-1">Usia: {{ $session->child->umur }}</p>
            <p class="text-xs text-gray-500">Catatan: {{ $session->child->catatan_kesehatan ?? '-' }}</p>
        </div>

        <div class="card">
            <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Orang Tua &amp; Pengasuh</h4>
            <div class="text-xs text-gray-500">Orang Tua:</div>
            <div class="text-sm font-semibold text-gray-800">{{ $session->parent->name }} ({{ $session->parent->phone }})</div>
            <div class="text-xs text-gray-500 mt-2">Mitra Pengasuh:</div>
            <div class="text-sm font-semibold text-purple-700">{{ $session->caregiver->name }} ({{ $session->caregiver->phone }})</div>
        </div>

        <div class="card">
            <h4 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-2">Status &amp; Pembayaran</h4>
            <span class="text-xs font-bold px-3 py-1 rounded-full inline-block
                @if($session->status === 'berjalan') bg-blue-100 text-blue-700
                @elseif($session->status === 'selesai') bg-green-100 text-green-700
                @elseif($session->status === 'menunggu') bg-yellow-100 text-yellow-700
                @else bg-gray-100 text-gray-700 @endif">
                STATUS: {{ strtoupper($session->status) }}
            </span>
            <p class="text-xs text-gray-500 mt-2">Mulai: {{ $session->started_at ? $session->started_at->format('d M Y H:i') : '-' }}</p>
            <p class="text-xs text-gray-500">Selesai: {{ $session->ended_at ? $session->ended_at->format('d M Y H:i') : '-' }}</p>
            <div class="mt-2 pt-2 border-t border-gray-100 flex items-center justify-between text-xs">
                <span class="font-bold text-gray-700">Rp {{ number_format((float) ($session->total_biaya ?? 0), 0, ',', '.') }}</span>
                <span class="px-2 py-0.5 rounded-full font-bold text-[10px] {{ $session->status_pembayaran === 'lunas' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' }}">
                    {{ $session->status_pembayaran === 'lunas' ? 'LUNAS' : 'BELUM BAYAR' }}
                </span>
            </div>
        </div>
    </div>

    {{-- Ringkasan Sesi dari Pengasuh + Rating Orang Tua --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        @if($session->ringkasan)
            <div class="card bg-purple-50/50 border-purple-200">
                <h4 class="text-xs font-bold text-purple-800 uppercase tracking-wider mb-1">Catatan Akhir Sesi dari Pengasuh</h4>
                <p class="text-sm text-gray-700 leading-relaxed">{{ $session->ringkasan }}</p>
            </div>
        @endif

        @if($session->rating !== null)
            <div class="card bg-amber-50/50 border-amber-200">
                <h4 class="text-xs font-bold text-amber-800 uppercase tracking-wider mb-1">Rating &amp; Ulasan Orang Tua</h4>
                <div class="flex items-center gap-1.5 text-amber-500 text-sm mb-1">
                    @for($i = 1; $i <= 5; $i++)
                        <i class="fas fa-star {{ $i <= round($session->rating) ? 'text-amber-400' : 'text-gray-300' }}"></i>
                    @endfor
                    <span class="font-bold text-gray-800 text-xs ml-1">{{ number_format($session->rating, 1) }} / 5.0</span>
                </div>
                @if($session->ulasan)
                    <p class="text-sm text-gray-700 leading-relaxed">"{{ $session->ulasan }}"</p>
                @endif
            </div>
        @endif
    </div>

    {{-- Live Lokasi GPS & Foto Check-In 1 Jam --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Lokasi GPS Terakhir --}}
        <div class="card space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-gray-800 flex items-center gap-2 text-sm">
                    <i class="fas fa-map-marker-alt text-siaga"></i> Lokasi GPS Perangkat Terakhir
                </h3>
                @if($hasCoords)
                    <a href="https://www.google.com/maps?q={{ $gpsLat }},{{ $gpsLng }}" target="_blank" class="text-xs text-siaga font-semibold hover:underline">
                        Buka Google Maps &rarr;
                    </a>
                @endif
            </div>

            @if($hasCoords)
                <div class="rounded-xl overflow-hidden border border-purple-100">
                    <iframe src="{{ $mapEmbedUrl }}" class="w-full h-56 border-0" loading="lazy" title="Peta Lokasi Anak"></iframe>
                </div>
                <div class="flex items-center justify-between text-xs text-gray-500">
                    <span>{{ $session->caregiver_lat !== null ? 'Lokasi Live Pengasuh' : ($latest?->location_name ?? 'Titik GPS aktif') }}</span>
                    <span class="font-mono">{{ number_format($gpsLat, 5) }}, {{ number_format($gpsLng, 5) }}</span>
                </div>
            @else
                <div class="p-8 rounded-xl bg-gray-50 border border-dashed border-gray-200 text-center text-xs text-gray-400">
                    Belum ada koordinat GPS yang dikirim perangkat pada sesi ini.
                </div>
            @endif
        </div>

        {{-- Galeri Foto Kondisi Anak (Check-In 1 Jam) --}}
        <div class="card space-y-3">
            <h3 class="font-bold text-gray-800 flex items-center gap-2 text-sm">
                <i class="fas fa-camera text-siaga"></i> Verifikasi Foto Kondisi Anak ({{ $session->checkins->count() }})
            </h3>

            @if($session->checkins->isNotEmpty())
                <div class="grid grid-cols-2 gap-3 max-h-64 overflow-y-auto pr-1">
                    @foreach($session->checkins as $ci)
                        <div class="p-2 rounded-xl bg-purple-50/40 border border-purple-100 space-y-1.5">
                            <a href="{{ asset('storage/' . $ci->foto_path) }}" target="_blank" class="block rounded-lg overflow-hidden">
                                <img src="{{ asset('storage/' . $ci->foto_path) }}" alt="Check-in {{ $session->child->nama }}" class="w-full h-28 object-cover">
                            </a>
                            <div class="text-[11px] font-bold text-siaga">{{ $ci->checked_in_at->format('H:i') }} WIB</div>
                            @if($ci->catatan)
                                <p class="text-[11px] text-gray-600 line-clamp-2">{{ $ci->catatan }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="p-8 rounded-xl bg-gray-50 border border-dashed border-gray-200 text-center text-xs text-gray-400">
                    Belum ada foto check-in kondisi anak dari pengasuh pada sesi ini.
                </div>
            @endif
        </div>
    </div>

    {{-- Log Sensor IoT (Tanpa SpO2) --}}
    <div class="card space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <i class="fas fa-heartbeat text-siaga"></i>
                <h3 class="font-bold text-gray-800">Riwayat Pembacaan Sensor Perangkat IoT</h3>
            </div>
            <span class="text-xs text-gray-400">Maks. 50 data terbaru</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-200 text-xs font-semibold text-gray-500 uppercase">
                        <th class="py-2.5 px-3">Waktu Rekam</th>
                        <th class="py-2.5 px-3">BPM (Detak Jantung)</th>
                        <th class="py-2.5 px-3">Status Sensor Pintu</th>
                        <th class="py-2.5 px-3">Kondisi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-xs font-mono">
                    @forelse($session->sensorReadings as $r)
                        @php $isAlert = (($r->bpm > 0 && $r->bpm < 60) || $r->bpm > 140 || $r->reed_status); @endphp
                        <tr class="{{ $isAlert ? 'bg-red-50 text-red-700 font-bold' : '' }}">
                            <td class="py-2.5 px-3 font-sans">{{ $r->recorded_at->format('H:i:s - d M Y') }}</td>
                            <td class="py-2.5 px-3">{{ $r->bpm > 0 ? $r->bpm . ' bpm' : 'No Signal (0)' }}</td>
                            <td class="py-2.5 px-3">
                                @if($r->reed_status)
                                    <span class="text-red-600 font-bold font-sans">🚨 Pintu Terbuka / Terlewati</span>
                                @else
                                    <span class="text-green-600 font-sans">✓ Pintu Aman</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 font-sans">
                                @if($isAlert)
                                    <span class="bg-red-200 text-red-800 px-2 py-0.5 rounded text-[10px]">Waspada/Alert</span>
                                @else
                                    <span class="text-green-600 text-[10px]">Normal</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-6 text-center text-gray-400 font-sans">Belum ada transmisi data dari perangkat IoT untuk sesi ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
