@extends('layouts.app')

@section('sidebar-nav')
    {{-- UTAMA --}}
    <div class="sidebar-section-label">UTAMA</div>
    <a href="{{ route('admin.dashboard') }}"
       class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
        <i class="fas fa-house w-5"></i>
        <span>Dashboard</span>
    </a>

    <div class="sidebar-divider"></div>
    <div class="sidebar-section-label">OPERASIONAL &amp; MITRA</div>

    {{-- Verifikasi Pengasuh --}}
    <a href="{{ route('admin.caregiver.index') }}"
       class="sidebar-link {{ request()->routeIs('admin.caregiver.*') ? 'active' : '' }}">
        <i class="fas fa-user-check w-5"></i>
        <div class="flex-1 flex items-center justify-between">
            <span>Verifikasi Mitra</span>
            @php $pendingCount = \App\Models\CaregiverProfile::where('status_verifikasi','menunggu')->count(); @endphp
            @if($pendingCount > 0)
                <span class="sidebar-count">{{ $pendingCount }}</span>
            @endif
        </div>
    </a>

    {{-- Monitor Sesi & IoT --}}
    <a href="{{ route('admin.sessions.index') }}"
       class="sidebar-link {{ request()->routeIs('admin.sessions.*') ? 'active' : '' }}">
        <i class="fas fa-heartbeat w-5"></i>
        <span>Monitor Sesi &amp; IoT</span>
    </a>

    <div class="sidebar-divider"></div>
    <div class="sidebar-section-label">INTERAKSI</div>

    {{-- Notifikasi Admin --}}
    <a href="{{ route('admin.notifications.index') }}"
       class="sidebar-link {{ request()->routeIs('admin.notifications.*') ? 'active' : '' }}">
        <i class="fas fa-bell w-5"></i>
        <div class="flex-1 flex items-center justify-between">
            <span>Notifikasi</span>
            @php $adminUnread = \App\Models\AppNotification::where('user_id', auth()->id())->where('sudah_dibaca', false)->count(); @endphp
            @if($adminUnread > 0)
                <span class="sidebar-count">{{ $adminUnread }}</span>
            @endif
        </div>
    </a>

    <div class="sidebar-divider"></div>
    <div class="sidebar-section-label">SISTEM</div>

    {{-- Pengaturan Situs & Logo --}}
    <a href="{{ route('admin.settings.edit') }}"
       class="sidebar-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">
        <i class="fas fa-cog w-5"></i>
        <span>Pengaturan Situs</span>
    </a>

    {{-- Kelola Pengguna --}}
    <a href="{{ route('admin.users.index') }}"
       class="sidebar-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
        <i class="fas fa-users w-5"></i>
        <span>Pengguna</span>
    </a>

    {{-- Log Aktivitas --}}
    <a href="{{ route('admin.activity.index') }}"
       class="sidebar-link {{ request()->routeIs('admin.activity.*') ? 'active' : '' }}">
        <i class="fas fa-history w-5"></i>
        <span>Log Aktivitas</span>
    </a>
@endsection
