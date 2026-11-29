@extends('layouts.admin')

@section('title', 'Verifikasi Pengasuh')
@section('page-title', 'Verifikasi Mitra Pengasuh')
@section('page-subtitle', 'Tinjau kelengkapan 4 berkas resmi, tetapkan tarif PT, dan setujui pendaftaran mitra')

@section('content')
<div class="card space-y-4">
    {{-- Filter Status & Pencarian --}}
    <form method="GET" action="{{ route('admin.caregiver.index') }}" class="flex flex-wrap items-center gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama, email, atau NIK..." class="input text-sm">
        </div>
        <div>
            <select name="status" class="input text-sm py-2.5">
                <option value="">Semua Status</option>
                <option value="menunggu" @selected(request('status') === 'menunggu')>Menunggu</option>
                <option value="terverifikasi" @selected(request('status') === 'terverifikasi')>Terverifikasi</option>
                <option value="ditolak" @selected(request('status') === 'ditolak')>Ditolak</option>
            </select>
        </div>
        <button type="submit" class="btn-primary text-xs py-2.5 px-4 flex items-center gap-1.5">
            <i class="fas fa-search"></i> Filter
        </button>
        @if(request()->hasAny(['status', 'q']))
            <a href="{{ route('admin.caregiver.index') }}" class="text-xs text-gray-500 hover:text-red-500 underline">Reset</a>
        @endif
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-gray-200 text-xs font-semibold text-gray-500 uppercase">
                    <th class="py-3.5 px-4">Nama Pengasuh</th>
                    <th class="py-3.5 px-4">NIK &amp; Kontak</th>
                    <th class="py-3.5 px-4">Berkas &amp; S&amp;K</th>
                    <th class="py-3.5 px-4">Tarif Harian PT</th>
                    <th class="py-3.5 px-4">Status</th>
                    <th class="py-3.5 px-4 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-sm">
                @forelse($pengasuh as $p)
                    @php
                        $docCount = collect([
                            $p->foto_identitas,
                            $p->dokumen_skck,
                            $p->dokumen_surat_sehat,
                            $p->dokumen_surat_pengalaman,
                        ])->filter()->count();
                    @endphp
                    <tr class="hover:bg-purple-50/40 transition">
                        <td class="py-4 px-4 font-medium text-gray-800">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 bg-purple-100 text-siaga rounded-full flex items-center justify-center font-bold text-sm">
                                    {{ strtoupper(substr($p->user->name, 0, 1)) }}
                                </div>
                                <div>
                                    <div class="font-semibold">{{ $p->user->name }}</div>
                                    <div class="text-xs text-gray-400">{{ $p->user->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="py-4 px-4">
                            <div class="font-mono text-xs">{{ $p->nik ?? 'Belum diisi' }}</div>
                            <div class="text-xs text-gray-500">{{ $p->user->phone }}</div>
                        </td>
                        <td class="py-4 px-4 space-y-1">
                            <span class="inline-block text-[11px] font-bold px-2 py-0.5 rounded-full {{ $docCount === 4 ? 'bg-green-100 text-green-700' : 'bg-amber-100 text-amber-800' }}">
                                {{ $docCount }}/4 Berkas
                            </span>
                            @if($p->setuju_sk)
                                <div class="text-[10px] text-green-600 font-semibold"><i class="fas fa-check"></i> S&amp;K Disetujui</div>
                            @else
                                <div class="text-[10px] text-gray-400">Belum setuju S&amp;K</div>
                            @endif
                        </td>
                        <td class="py-4 px-4 text-xs">
                            @if($p->tarif_harian)
                                <span class="font-bold text-siaga">Rp {{ number_format((float) $p->tarif_harian, 0, ',', '.') }}</span>
                            @else
                                <span class="text-gray-400">Belum diset</span>
                            @endif
                        </td>
                        <td class="py-4 px-4">
                            @if($p->status_verifikasi === 'terverifikasi')
                                <span class="badge-verified"><i class="fas fa-check"></i> Terverifikasi</span>
                            @elseif($p->status_verifikasi === 'menunggu')
                                <span class="badge-pending"><i class="fas fa-clock"></i> Menunggu</span>
                            @else
                                <span class="badge-rejected"><i class="fas fa-times"></i> Ditolak</span>
                            @endif
                        </td>
                        <td class="py-4 px-4 text-center">
                            <a href="{{ route('admin.caregiver.show', $p->id) }}" class="btn-primary text-xs py-1.5 px-3 inline-flex items-center gap-1.5">
                                <i class="fas fa-search"></i> Tinjau
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-gray-400">Belum ada mitra pengasuh yang sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $pengasuh->links() }}
    </div>
</div>
@endsection
