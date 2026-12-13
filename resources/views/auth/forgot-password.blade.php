@extends('layouts.auth')
@section('title', 'Lupa Kata Sandi')

@section('content')
<div class="auth-card auth-card--register">
    <div class="auth-card-header">
        <div class="auth-logo">
            <img src="{{ \App\Models\Setting::logoUrl('logo_card', 'images/logo-card.png') }}" alt="Logo SiagaAsuh">
        </div>
        <div class="auth-brand">Siaga<span class="auth-brand__accent">Asuh</span></div>
        <div class="auth-heading">
            <h2 class="auth-heading__title">Reset Kata Sandi</h2>
            <p class="auth-heading__subtitle">Verifikasi Email &amp; Nomor WhatsApp terdaftar</p>
        </div>
    </div>

    <div class="auth-card-body">
        @if(session('error'))
            <div class="auth-alert">
                <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
            </div>
        @endif
        @if(isset($errors) && $errors->any())
            <div class="auth-alert">
                <i class="fas fa-exclamation-circle"></i> {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('password.reset.direct') }}" method="POST" class="auth-form auth-form--compact">
            @csrf

            <div>
                <label class="label-sm">Email Terdaftar</label>
                <input type="email" name="email" value="{{ old('email') }}" required placeholder="nama@email.com">
            </div>

            <div>
                <label class="label-sm">Nomor WhatsApp / HP Terdaftar</label>
                <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="08123456789">
            </div>

            <div>
                <label class="label-sm">Kata Sandi Baru (Min. 6 Karakter)</label>
                <input type="password" name="password" required minlength="6" placeholder="••••••••">
            </div>

            <div>
                <label class="label-sm">Konfirmasi Kata Sandi Baru</label>
                <input type="password" name="password_confirmation" required minlength="6" placeholder="••••••••">
            </div>

            <button type="submit" class="btn-submit">Simpan Kata Sandi Baru</button>
        </form>

        <div class="auth-footer">
            Ingat kata sandi Anda? <a href="{{ route('login') }}">Kembali Masuk</a>
        </div>
    </div>
</div>
@endsection
