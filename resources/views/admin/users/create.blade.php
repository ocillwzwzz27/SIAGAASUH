@extends('layouts.admin')

@section('title', 'Tambah Pengguna')
@section('page-title', 'Tambah Pengguna Baru')
@section('page-subtitle', 'Buat akun Admin, Orang Tua, atau Mitra Pengasuh')

@section('content')
<div class="max-w-xl space-y-5">
    <a href="{{ route('admin.users.index') }}" class="inline-flex items-center gap-2 text-sm text-siaga font-semibold hover:underline">
        <i class="fas fa-arrow-left"></i> Kembali ke Daftar Pengguna
    </a>

    <div class="card">
        <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label class="label">Nama Lengkap</label>
                <input type="text" name="name" value="{{ old('name') }}" required class="input text-sm">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="label">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required class="input text-sm">
                </div>
                <div>
                    <label class="label">Nomor WhatsApp / HP</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" required class="input text-sm">
                </div>
            </div>

            <div>
                <label class="label">Peran (Role)</label>
                <select name="role" required class="input text-sm">
                    <option value="orang_tua" @selected(old('role') === 'orang_tua')>Orang Tua</option>
                    <option value="pengasuh" @selected(old('role') === 'pengasuh')>Mitra Pengasuh</option>
                    <option value="admin" @selected(old('role') === 'admin')>Admin PT</option>
                </select>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="label">Kata Sandi</label>
                    <input type="password" name="password" required minlength="6" class="input text-sm">
                </div>
                <div>
                    <label class="label">Konfirmasi Kata Sandi</label>
                    <input type="password" name="password_confirmation" required minlength="6" class="input text-sm">
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="btn-primary py-2.5 px-6 text-sm font-bold">
                    <i class="fas fa-save mr-1.5"></i> Simpan Pengguna
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
