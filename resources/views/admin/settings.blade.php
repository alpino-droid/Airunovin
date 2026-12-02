@extends('layout.admin')

@section('title', 'Pengaturan Admin')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h1 class="page-title">Pengaturan</h1>
        <p class="subtitle mb-0">Atur konfigurasi platform, keamanan, dan preferensi admin.</p>
    </div>
    <button class="btn btn-primary px-3">Simpan Perubahan</button>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="panel h-100">
            <div class="panel-header">
                <h2 class="panel-title">Umum</h2>
            </div>
            <div class="panel-body">
                <div class="mb-3">
                    <label class="form-label">{{ __('Nama situs') }}</label>
                    <input type="text" class="form-control" value="Club & Event Platform">
                </div>
                <div class="mb-3">
                    <label class="form-label">{{ __('Email admin') }}</label>
                    <input type="email" class="form-control" value="admin@domain.com">
                </div>
                <div class="mb-3">
                    <label class="form-label">{{ __('Zona waktu') }}</label>
                    <select class="form-select">
                        <option selected>Asia/Jakarta</option>
                        <option>UTC</option>
                        <option>Asia/Singapore</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label d-flex align-items-center gap-1">
                        <i class="bi bi-translate text-primary"></i> {{ __('Bahasa Antarmuka') }}
                    </label>
                    <div class="d-flex gap-2">
                        <a href="{{ route('language.switch', ['locale' => 'id']) }}" class="btn btn-sm {{ app()->getLocale() === 'id' ? 'btn-primary' : 'btn-outline-secondary' }}">
                            <x-flag-id /> {{ __('Indonesian') }}
                        </a>
                        <a href="{{ route('language.switch', ['locale' => 'en']) }}" class="btn btn-sm {{ app()->getLocale() === 'en' ? 'btn-primary' : 'btn-outline-secondary' }}">
                            <x-flag-en /> {{ __('English') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="panel h-100">
            <div class="panel-header d-flex justify-content-between align-items-center">
                <h2 class="panel-title mb-0">Keamanan & Password Admin</h2>
                <i class="bi bi-shield-lock text-primary fs-5"></i>
            </div>
            <div class="panel-body">
                @if (session('status') === 'password-updated' || session('success'))
                    <div class="alert alert-success alert-dismissible fade show small py-2 px-3 mb-3" role="alert">
                        <i class="bi bi-check-circle me-1"></i> {{ session('success') ?? 'Password Administrator berhasil diperbarui!' }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="admin_current_password" class="form-label small fw-semibold">Kata Sandi Saat Ini</label>
                        <input type="password" 
                               name="current_password" 
                               id="admin_current_password" 
                               class="form-control @if($errors->updatePassword->has('current_password')) is-invalid @endif" 
                               placeholder="Masukkan password saat ini" 
                               required>
                        @if($errors->updatePassword->has('current_password'))
                            <div class="invalid-feedback">{{ $errors->updatePassword->first('current_password') }}</div>
                        @endif
                    </div>

                    <div class="mb-3">
                        <label for="admin_new_password" class="form-label small fw-semibold">Kata Sandi Baru</label>
                        <input type="password" 
                               name="password" 
                               id="admin_new_password" 
                               class="form-control @if($errors->updatePassword->has('password')) is-invalid @endif" 
                               placeholder="Minimal 8 karakter" 
                               required>
                        @if($errors->updatePassword->has('password'))
                            <div class="invalid-feedback">{{ $errors->updatePassword->first('password') }}</div>
                        @endif
                    </div>

                    <div class="mb-3">
                        <label for="admin_password_confirmation" class="form-label small fw-semibold">Konfirmasi Kata Sandi Baru</label>
                        <input type="password" 
                               name="password_confirmation" 
                               id="admin_password_confirmation" 
                               class="form-control @if($errors->updatePassword->has('password_confirmation')) is-invalid @endif" 
                               placeholder="Ulangi kata sandi baru" 
                               required>
                        @if($errors->updatePassword->has('password_confirmation'))
                            <div class="invalid-feedback">{{ $errors->updatePassword->first('password_confirmation') }}</div>
                        @endif
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary btn-sm px-3">
                            <i class="bi bi-check2-circle me-1"></i> Perbarui Kata Sandi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12">
        <div class="panel">
            <div class="panel-header">
                <h2 class="panel-title">Preferensi Notifikasi</h2>
            </div>
            <div class="panel-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" checked>
                            <label class="form-check-label">Notifikasi pendaftaran baru</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" checked>
                            <label class="form-check-label">Notifikasi event baru</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" checked>
                            <label class="form-check-label">Notifikasi marketplace</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox">
                            <label class="form-check-label">Notifikasi sistem maintenance</label>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
