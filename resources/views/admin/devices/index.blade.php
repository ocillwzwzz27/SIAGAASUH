@extends('layouts.admin')

@section('title', 'Perangkat IoT Wearable')
@section('page-title', 'Manajemen Perangkat IoT')
@section('page-subtitle', 'Pantau perangkat wearable terdaftar, kode alat, dan status aktivasi')

@section('content')
<div class="card space-y-4">
    <form method="GET" action="{{ route('admin.devices.index') }}" class="flex flex-wrap items-center gap-3">
        <div class="flex-1 min-w-[200px]">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari kode alat, nama perangkat, anak, atau orang tua..." class="input text-sm">
        </div>
        <div>
            <select name="status" class="input text-sm py-2.5">
                <option value="">Semua Status</option>
                <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
                <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
            </select>
        </div>
        <button type="submit" class="btn-primary text-xs py-2.5 px-4 inline-flex items-center gap-1.5">
            <i class="fas fa-search"></i> Filter
        </button>
        @if(request()->hasAny(['q', 'status']))
            <a href="{{ route('admin.devices.index') }}" class="text-xs text-gray-500 hover:text-red-500 underline">Reset</a>
        @endif
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-gray-200 text-xs font-semibold text-gray-500 uppercase">
                    <th class="py-3 px-4">Perangkat</th>
                    <th class="py-3 px-4">Kode &amp; Token</th>
                    <th class="py-3 px-4">Anak &amp; Orang Tua</th>
                    <th class="py-3 px-4">Status</th>
                    <th class="py-3 px-4 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-sm">
                @forelse($devices as $dev)
                    <tr class="hover:bg-purple-50/30 transition">
                        <td class="py-3.5 px-4 font-semibold text-gray-800">
                            <i class="fas fa-microchip text-siaga mr-1.5"></i>{{ $dev->nama_perangkat }}
                        </td>
                        <td class="py-3.5 px-4 font-mono text-xs">
                            <div class="font-bold text-siaga">{{ $dev->device_code }}</div>
                            <div class="text-[10px] text-gray-400">{{ Str::limit($dev->device_token, 24) }}</div>
                        </td>
                        <td class="py-3.5 px-4 text-xs">
                            <div class="font-semibold text-gray-800">{{ $dev->child?->nama ?? '-' }}</div>
                            <div class="text-gray-400">Ortu: {{ $dev->child?->parent?->name ?? '-' }}</div>
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="text-xs font-bold px-2.5 py-1 rounded-full {{ $dev->aktif ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                                {{ $dev->aktif ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-center">
                            <div class="inline-flex items-center gap-2">
                                <form action="{{ route('admin.devices.toggle', $dev->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn-outline text-xs py-1 px-2.5">
                                        {{ $dev->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                                <form action="{{ route('admin.devices.destroy', $dev->id) }}" method="POST" data-confirm="Hapus perangkat IoT ini?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-500 hover:text-red-700 p-1.5 rounded-lg hover:bg-red-50 text-xs">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-8 text-center text-gray-400">Belum ada perangkat IoT yang terdaftar.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $devices->links() }}</div>
</div>
@endsection
