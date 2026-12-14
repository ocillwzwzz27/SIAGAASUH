@extends('layouts.auth')
@section('title', 'Lupa Kata Sandi')

@push('scripts')
    @vite('resources/js/pages/auth/forgot-password.js')
@endpush

@section('content')
<div class="auth-card auth-wave auth-wave--spacious auth-forgot">
    {{-- Background desain (sama dengan halaman login & register) --}}
    <img class="auth-wave__bg" src="{{ asset('images/auth/login-page.svg') }}?v=2" alt="" aria-hidden="true">

    {{-- Header persis halaman login --}}
    <div class="auth-card-header">
        <img
            class="auth-logo"
            src="{{ \App\Models\Setting::logoUrl('logo_card', 'images/logo-card.png?v=2') }}"
            alt="Logo SiagaAsuh">
        <div class="auth-heading">
            <h2 class="auth-heading__title">Reset Kata Sandi</h2>
            <p class="auth-heading__subtitle">Verifikasi Email &amp; No. WhatsApp</p>
        </div>
    </div>

    {{-- Body --}}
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

        <form action="{{ route('password.reset.direct') }}" method="POST" class="auth-form">
            @csrf

            <div class="auth-wave-field">
                <div class="input-wrap">
                    <span class="input-icon"><i class="fas fa-envelope"></i></span>
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="Email terdaftar">
                </div>
            </div>

            <div class="auth-wave-field">
                <div class="input-wrap">
                    <span class="input-icon"><i class="fab fa-whatsapp"></i></span>
                    <input type="tel" name="phone" value="{{ old('phone') }}" required placeholder="No. WhatsApp / HP terdaftar">
                </div>
            </div>

            <div class="auth-wave-field auth-wave-field--password">
                <div class="input-wrap">
                    <span class="input-icon"><i class="fas fa-key"></i></span>
                    <input type="password" id="forgotPwd" name="password" required minlength="8" placeholder="Kata sandi baru (min. 8 karakter)">
                    <button type="button" class="input-toggle" data-toggle-target="forgotPwd" aria-label="Tampilkan kata sandi baru">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            <div class="auth-wave-field auth-wave-field--password">
                <div class="input-wrap">
                    <span class="input-icon"><i class="fas fa-lock"></i></span>
                    <input type="password" id="forgotPwdConfirm" name="password_confirmation" required minlength="8" placeholder="Konfirmasi kata sandi baru">
                    <button type="button" class="input-toggle" data-toggle-target="forgotPwdConfirm" aria-label="Tampilkan konfirmasi kata sandi baru">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-purple auth-wave-submit">Simpan Kata Sandi Baru</button>
        </form>

        <p class="auth-footer">
            Ingat kata sandi Anda?
            <a href="{{ route('login') }}">Kembali Masuk</a>
        </p>
    </div>
</div>
@endsection
