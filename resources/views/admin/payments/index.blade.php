@extends('layouts.admin')

@section('title', 'Transaksi & Pembayaran')
@section('page-title', 'Rekap Transaksi Pembayaran')
@section('page-subtitle', 'Pantau seluruh pembayaran sesi layanan dan konfirmasi transaksi')

@section('content')
<div class="space-y-6">
    {{-- Ringkasan Keuangan --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
        <div class="stat-card stat-card--success">
            <div class="stat-card__bg-icon"><i class="fas fa-wallet"></i></div>
            <p class="stat-card__label">Total Pemasukan Lunas</p>
            <h3 class="stat-card__value text-2xl">Rp {{ number_format($summary['total_lunas'], 0, ',', '.') }}</h3>
            <p class="stat-card__meta stat-card__meta--ok">{{ $summary['count_lunas'] }} transaksi lunas</p>
        </div>
        <div class="stat-card stat-card--warning">
            <div class="stat-card__bg-icon"><i class="fas fa-clock"></i></div>
            <p class="stat-card__label">Menunggu Pembayaran</p>
            <h3 class="stat-card__value">{{ $summary['count_belum'] }}</h3>
            <p class="stat-card__meta">Sesi belum dilunasi</p>
        </div>
        <div class="stat-card stat-card--primary">
            <div class="stat-card__bg-icon"><i class="fas fa-file-csv"></i></div>
            <p class="stat-card__label">Unduh Laporan</p>
            <p class="stat-card__meta mt-1">Export seluruh data transaksi &amp; sesi</p>
            <a href="{{ route('admin.export.sessions') }}" class="stat-card__link mt-2 inline-block">
                <i class="fas fa-download"></i> Export CSV Sekarang
            </a>
        </div>
    </div>

    {{-- Tabel Transaksi --}}
    <div class="card space-y-4">
        <form method="GET" action="{{ route('admin.payments.index') }}" class="flex flex-wrap items-center gap-3">
            <div class="flex-1 min-w-[200px]">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari Order ID, nama orang tua, atau pengasuh..." class="input text-sm">
            </div>
            <div>
                <select name="status" class="input text-sm py-2.5">
                    <option value="">Semua Status Bayar</option>
                    <option value="lunas" @selected(request('status') === 'lunas')>Lunas</option>
                    <option value="belum_bayar" @selected(request('status') === 'belum_bayar')>Belum Bayar</option>
                    <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                </select>
            </div>
            <button type="submit" class="btn-primary text-xs py-2.5 px-4 inline-flex items-center gap-1.5">
                <i class="fas fa-filter"></i> Filter
            </button>
            @if(request()->hasAny(['q', 'status']))
                <a href="{{ route('admin.payments.index') }}" class="text-xs text-gray-500 hover:text-red-500 underline">Reset</a>
            @endif
        </form>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-200 text-xs font-semibold text-gray-500 uppercase">
                        <th class="py-3 px-4">Order ID</th>
                        <th class="py-3 px-4">Orang Tua &amp; Pengasuh</th>
                        <th class="py-3 px-4">Layanan</th>
                        <th class="py-3 px-4">Nominal</th>
                        <th class="py-3 px-4">Metode</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-sm">
                    @forelse($transactions as $tx)
                        <tr class="hover:bg-purple-50/30 transition">
                            <td class="py-3.5 px-4 font-mono text-xs text-gray-600">
                                <div>{{ $tx->order_id ?? 'SGA-' . $tx->id }}</div>
                                <div class="text-[10px] text-gray-400">{{ $tx->created_at->format('d M Y, H:i') }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-xs">
                                <div class="font-semibold text-gray-800">Ortu: {{ $tx->parent?->name ?? '-' }}</div>
                                <div class="text-purple-700">Mitra: {{ $tx->caregiver?->name ?? '-' }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-xs uppercase font-semibold text-gray-700">
                                {{ $tx->jenis_layanan }}
                            </td>
                            <td class="py-3.5 px-4 font-bold text-siaga text-xs">
                                Rp {{ number_format((float) ($tx->total_biaya ?? 0), 0, ',', '.') }}
                            </td>
                            <td class="py-3.5 px-4 text-xs uppercase text-gray-600">
                                {{ $tx->metode_pembayaran ? str_replace('_', ' ', $tx->metode_pembayaran) : '-' }}
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full {{ $tx->status_pembayaran === 'lunas' ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $tx->status_pembayaran === 'lunas' ? 'Lunas' : 'Belum Bayar' }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if($tx->status_pembayaran !== 'lunas')
                                    <form action="{{ route('admin.payments.confirm', $tx->id) }}" method="POST" data-confirm="Konfirmasi pembayaran sesi #{{ $tx->id }} sebagai LUNAS?">
                                        @csrf
                                        <button type="submit" class="btn-primary text-xs py-1 px-2.5">
                                            Tandai Lunas
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ route('admin.sessions.show', $tx->id) }}" class="btn-outline text-xs py-1 px-2.5">
                                        Lihat Sesi
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-gray-400">Belum ada transaksi tercatat.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4">{{ $transactions->links() }}</div>
    </div>
</div>
@endsection
