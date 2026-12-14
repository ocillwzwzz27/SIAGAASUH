@extends('layouts.admin')

@section('title', 'Dashboard Admin')
@section('page-title', 'Dashboard Administrator')
@section('page-subtitle', 'Ringkasan operasional, keuangan, dan pemantauan IoT SiagaAsuh')

@section('content')
<div class="space-y-6">

    {{-- Quick Action Toolbar --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="text-xs text-gray-500">
            Update terakhir: <strong class="text-gray-700">{{ now()->format('d M Y, H:i') }} WIB</strong>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.caregiver.index', ['status' => 'menunggu']) }}" class="btn-outline text-xs py-2 px-3 inline-flex items-center gap-1.5">
                <i class="fas fa-user-check"></i> Verifikasi Mitra ({{ $stats['pengasuh_menunggu'] }})
            </a>
            <a href="{{ route('admin.users.create') }}" class="btn-outline text-xs py-2 px-3 inline-flex items-center gap-1.5">
                <i class="fas fa-user-plus"></i> Tambah Pengguna
            </a>
            <a href="{{ route('admin.export.sessions') }}" class="btn-primary text-xs py-2 px-3.5 inline-flex items-center gap-1.5">
                <i class="fas fa-file-csv"></i> Export Laporan CSV
            </a>
        </div>
    </div>

    {{-- Grid Statistik (5 Kartu) --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">

        {{-- Total Pengguna --}}
        <div class="stat-card stat-card--primary">
            <div class="stat-card__bg-icon"><i class="fas fa-users"></i></div>
            <p class="stat-card__label">Total Pengguna</p>
            <h3 class="stat-card__value">{{ $stats['total_pengguna'] }}</h3>
            <p class="stat-card__meta">{{ $stats['total_orang_tua'] }} Ortu &middot; {{ $stats['total_pengasuh'] }} Pengasuh</p>
            <div class="stat-card__chip">
                <i class="fas fa-arrow-up stat-card__chip-icon"></i> Aktif di platform
            </div>
        </div>

        {{-- Menunggu Verifikasi --}}
        <div class="stat-card stat-card--warning">
            <div class="stat-card__bg-icon"><i class="fas fa-user-clock"></i></div>
            <p class="stat-card__label">Menunggu Verifikasi</p>
            <h3 class="stat-card__value">{{ $stats['pengasuh_menunggu'] }}</h3>
            @if($stats['pengasuh_menunggu'] > 0)
                <a href="{{ route('admin.caregiver.index', ['status' => 'menunggu']) }}" class="stat-card__link">
                    <i class="fas fa-arrow-right"></i> Tinjau sekarang
                </a>
            @else
                <p class="stat-card__meta stat-card__meta--ok"><i class="fas fa-check"></i> Semua selesai</p>
            @endif
        </div>

        {{-- Pengasuh Terverifikasi --}}
        <div class="stat-card stat-card--success">
            <div class="stat-card__bg-icon"><i class="fas fa-user-check"></i></div>
            <p class="stat-card__label">Mitra Terverifikasi</p>
            <h3 class="stat-card__value">{{ $stats['pengasuh_terverifikasi'] }}</h3>
            <p class="stat-card__meta stat-card__meta--ok"><i class="fas fa-check-circle"></i> Siap Melayani</p>
        </div>

        {{-- Sesi Aktif --}}
        <div class="stat-card stat-card--danger">
            <div class="stat-card__bg-icon"><i class="fas fa-heartbeat"></i></div>
            <p class="stat-card__label">Sesi Berjalan</p>
            <h3 class="stat-card__value">{{ $stats['sesi_aktif'] }}</h3>
            <p class="stat-card__meta">Dari total {{ $stats['total_sesi'] }} sesi</p>
            @if($stats['sesi_aktif'] > 0)
                <a href="{{ route('admin.sessions.index', ['status' => 'berjalan']) }}" class="stat-card__chip stat-card__chip--link">
                    <i class="fas fa-eye"></i> Pantau Live
                </a>
            @endif
        </div>

        {{-- Pendapatan Lunas --}}
        <div class="stat-card stat-card--success">
            <div class="stat-card__bg-icon"><i class="fas fa-wallet"></i></div>
            <p class="stat-card__label">Pendapatan Lunas</p>
            <h3 class="stat-card__value text-xl sm:text-2xl">Rp {{ number_format((float) $stats['total_pemasukan'], 0, ',', '.') }}</h3>
            <p class="stat-card__meta stat-card__meta--ok">
                <i class="fas fa-receipt"></i> {{ $stats['sesi_lunas'] }} transaksi lunas
            </p>
        </div>
    </div>

    {{-- Grafik Tren 7 Hari + Peringatan IoT Kritis Terbaru --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Grafik Tren 7 Hari --}}
        <div class="card space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="panel-title">Tren Sesi 7 Hari Terakhir</h3>
                    <p class="panel-subtitle">Aktivitas pemesanan harian di platform</p>
                </div>
                <span class="text-xs font-bold text-siaga bg-purple-50 px-2.5 py-1 rounded-full">
                    {{ $chartDays->sum('sessions') }} Sesi / 7 Hari
                </span>
            </div>

            @php
                $maxSessions = max(1, $chartDays->max('sessions'));
            @endphp
            <div class="grid grid-cols-7 gap-2 items-end h-40 pt-4 pb-1 px-2 bg-purple-50/30 rounded-2xl border border-purple-100/60">
                @foreach($chartDays as $day)
                    @php
                        $heightPct = $day['sessions'] > 0 ? max(18, round(($day['sessions'] / $maxSessions) * 100)) : 6;
                    @endphp
                    <div class="flex flex-col items-center justify-end h-full gap-1.5" title="{{ $day['date'] }}: {{ $day['sessions'] }} sesi (Rp {{ number_format($day['revenue'], 0, ',', '.') }})">
                        <span class="text-[10px] font-bold text-siaga">{{ $day['sessions'] }}</span>
                        <div class="w-full max-w-[28px] rounded-t-lg transition-all {{ $day['sessions'] > 0 ? 'bg-gradient-to-t from-purple-700 to-purple-400' : 'bg-gray-200' }}"
                             style="height: {{ $heightPct }}%"></div>
                        <span class="text-[10px] text-gray-500 font-semibold">{{ $day['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Peringatan IoT Kritis Terbaru --}}
        <div class="card space-y-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="icon-box bg-red-100 text-red-600"><i class="fas fa-triangle-exclamation"></i></div>
                    <div>
                        <h3 class="panel-title">Peringatan IoT Kritis</h3>
                        <p class="panel-subtitle">5 deteksi anomali BPM atau Sensor Pintu terbaru</p>
                    </div>
                </div>
                <a href="{{ route('admin.sessions.index') }}" class="panel-link">Semua Sesi →</a>
            </div>

            @if($alert_kritis->isEmpty())
                <div class="empty-state">
                    <div class="empty-state__icon"><i class="fas fa-shield-heart"></i></div>
                    <p class="empty-state__text">Semua kondisi sensor anak terpantau aman!</p>
                </div>
            @else
                <div class="space-y-2">
                    @foreach($alert_kritis as $al)
                        <div class="p-3 rounded-xl bg-red-50/60 border border-red-100 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-gray-900 truncate">
                                    {{ $al->session?->child?->nama ?? 'Anak' }}
                                    <span class="font-normal text-gray-500">({{ $al->session?->caregiver?->name ?? '-' }})</span>
                                </div>
                                <div class="text-[11px] text-red-700 font-semibold mt-0.5">
                                    @if($al->bpm < 60 || $al->bpm > 140)
                                        ❤️ {{ $al->bpm }} BPM
                                    @endif
                                    @if($al->reed_status)
                                        {{ ($al->bpm < 60 || $al->bpm > 140) ? ' · ' : '' }}🚨 Pintu Terbuka
                                    @endif
                                    <span class="text-gray-400 font-normal ml-1">&middot; {{ $al->recorded_at->diffForHumans() }}</span>
                                </div>
                            </div>
                            @if($al->session_id)
                                <a href="{{ route('admin.sessions.show', $al->session_id) }}" class="btn-outline text-[11px] py-1 px-2.5 flex-shrink-0">
                                    Cek Sesi
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Konten Utama 2 Kolom --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

        {{-- Pengasuh Perlu Verifikasi --}}
        <div class="card">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2.5">
                    <div class="icon-box icon-box--warning"><i class="fas fa-user-clock"></i></div>
                    <div>
                        <h3 class="panel-title">Pengasuh Perlu Verifikasi</h3>
                        @if(!$pengasuh_menunggu->isEmpty())
                            <p class="panel-subtitle panel-subtitle--warning">{{ $pengasuh_menunggu->count() }} menunggu tindakan</p>
                        @endif
                    </div>
                </div>
                <a href="{{ route('admin.caregiver.index') }}" class="panel-link">Lihat Semua →</a>
            </div>

            @if($pengasuh_menunggu->isEmpty())
                <div class="empty-state">
                    <div class="empty-state__icon"><i class="fas fa-check-double"></i></div>
                    <p class="empty-state__text">Semua pengasuh sudah ditinjau!</p>
                </div>
            @else
                <div>
                    @foreach($pengasuh_menunggu as $item)
                        <div class="list-row">
                            <div class="list-row__main">
                                <div class="avatar">{{ strtoupper(substr($item->user->name, 0, 1)) }}</div>
                                <div>
                                    <h4 class="list-row__title">{{ $item->user->name }}</h4>
                                    <p class="list-row__meta">NIK: {{ $item->nik ?? '-' }} &middot; {{ $item->user->phone }}</p>
                                </div>
                            </div>
                            <a href="{{ route('admin.caregiver.show', $item->id) }}" class="btn-chip">
                                <i class="fas fa-eye"></i> Tinjau
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Sesi Pengasuhan Terkini --}}
        <div class="card">
            <div class="flex items-center justify-between mb-4">
                <div class="flex items-center gap-2.5">
                    <div class="icon-box icon-box--brand"><i class="fas fa-heartbeat"></i></div>
                    <div>
                        <h3 class="panel-title">Sesi Pengasuhan Terkini</h3>
                        <p class="panel-subtitle">5 aktivitas terakhir</p>
                    </div>
                </div>
                <a href="{{ route('admin.sessions.index') }}" class="panel-link">Monitor Semua →</a>
            </div>

            @if($sesi_terbaru->isEmpty())
                <div class="empty-state">
                    <div class="empty-state__glyph"><i class="fas fa-calendar-times"></i></div>
                    <p class="empty-state__text">Belum ada riwayat sesi.</p>
                </div>
            @else
                <div>
                    @foreach($sesi_terbaru as $s)
                        @php
                            $pill = in_array($s->status, ['berjalan', 'selesai', 'menunggu'], true) ? $s->status : 'default';
                        @endphp
                        <div class="list-row">
                            <div>
                                <div class="list-row__title-line">
                                    <h4 class="list-row__title">{{ $s->child->nama }}</h4>
                                    <span class="status-pill status-pill--{{ $pill }}">{{ $s->status }}</span>
                                </div>
                                <p class="list-row__meta">{{ $s->parent->name }} &rsaquo; {{ $s->caregiver->name }}</p>
                            </div>
                            <a href="{{ route('admin.sessions.show', $s->id) }}" class="list-row__chevron">
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Info Cards bawah --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="info-card info-card--success">
            <div class="info-card__head">
                <i class="fas fa-shield-alt info-card__icon"></i>
                <h4 class="info-card__title">Sistem Aman</h4>
            </div>
            <p class="info-card__text">Semua data dienkripsi dan sistem berjalan normal.</p>
        </div>
        <div class="info-card info-card--warning">
            <div class="info-card__head">
                <i class="fas fa-microchip info-card__icon"></i>
                <h4 class="info-card__title">IoT Gateway</h4>
            </div>
            <p class="info-card__text">Endpoint <code>POST /api/v1/sensor</code> aktif menerima data perangkat.</p>
        </div>
        <div class="info-card info-card--brand">
            <div class="info-card__head">
                <i class="fas fa-wallet info-card__icon"></i>
                <h4 class="info-card__title">Transaksi &amp; Database</h4>
            </div>
            <p class="info-card__text">
                {{ $stats['sesi_lunas'] }} transaksi lunas (<strong>Rp {{ number_format((float) $stats['total_pemasukan'], 0, ',', '.') }}</strong>) &middot; 12 tabel aktif.
            </p>
        </div>
    </div>

</div>
@endsection
