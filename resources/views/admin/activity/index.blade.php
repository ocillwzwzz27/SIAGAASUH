@extends('layouts.admin')

@section('title', 'Log Aktivitas Admin')
@section('page-title', 'Log Aktivitas Sistem')
@section('page-subtitle', 'Catatan seluruh aktivitas pengguna dan sistem PT SiagaAsuh')

@section('content')
<div class="card space-y-4">
    <form method="GET" action="{{ route('admin.activity.index') }}" class="flex flex-wrap items-center gap-3">
        <div class="flex-1 min-w-[220px]">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari aksi, deskripsi, atau nama pengguna..." class="input text-sm">
        </div>
        <button type="submit" class="btn-primary text-xs py-2.5 px-4 inline-flex items-center gap-1.5">
            <i class="fas fa-search"></i> Cari
        </button>
        @if(request('q'))
            <a href="{{ route('admin.activity.index') }}" class="text-xs text-gray-500 hover:text-red-500 underline">Reset</a>
        @endif
    </form>

    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-gray-200 text-xs font-semibold text-gray-500 uppercase">
                    <th class="py-3 px-4">Waktu (WIB)</th>
                    <th class="py-3 px-4">Pengguna</th>
                    <th class="py-3 px-4">Aksi</th>
                    <th class="py-3 px-4">Deskripsi</th>
                    <th class="py-3 px-4">IP Address</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-sm">
                @forelse($logs as $log)
                    <tr class="hover:bg-purple-50/30 transition">
                        <td class="py-3.5 px-4 text-xs text-gray-500 whitespace-nowrap">
                            {{ $log->created_at->format('d M Y, H:i') }}
                        </td>
                        <td class="py-3.5 px-4 font-semibold text-gray-800 text-xs">
                            <div>{{ $log->user?->name ?? 'Sistem' }}</div>
                            @if($log->user)
                                <div class="text-[10px] font-normal text-gray-400">
                                    {{ ucfirst(str_replace('_', ' ', $log->user->role)) }}
                                </div>
                            @endif
                        </td>
                        <td class="py-3.5 px-4">
                            <span class="bg-purple-100 text-siaga text-[11px] font-bold px-2.5 py-0.5 rounded-full whitespace-nowrap">
                                {{ $log->action }}
                            </span>
                        </td>
                        <td class="py-3.5 px-4 text-xs text-gray-700">
                            {{ $log->description }}
                        </td>
                        <td class="py-3.5 px-4 font-mono text-[11px] text-gray-400">
                            {{ $log->ip_address ?? '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-8 text-center text-gray-400">Belum ada catatan aktivitas.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $logs->links() }}
    </div>
</div>
@endsection
