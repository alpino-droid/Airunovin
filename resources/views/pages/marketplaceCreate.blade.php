@extends('layout/dashboard')

@section('title', isset($marketplace) ? __('Edit Marketplace') : __('Buat Marketplace'))

@section('content')
<div class="container text-start pt-3 pb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <p class="text-uppercase text-primary fw-semibold small mb-1">{{ __('Marketplace') }}</p>
            <h1 class="h2 fw-bold mb-1">{{ isset($marketplace) ? __('Edit Marketplace') : __('Buat Marketplace') }}</h1>
            <p class="text-muted mb-0">{{ __('Atur identitas toko yang akan menaungi produk Anda.') }}</p>
        </div>
        <a href="{{ route('dashboardMarketplace') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>{{ __('Kembali') }}
        </a>
    </div>

    <form action="{{ isset($marketplace) ? route('marketplace.update', $marketplace) : route('marketplace.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @if(isset($marketplace)) @method('PUT') @endif
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-12">
                        <label for="nama" class="form-label fw-semibold">{{ __('Nama marketplace') }}</label>
                        <input type="text" id="nama" name="nama" class="form-control @error('nama') is-invalid @enderror" value="{{ old('nama', $marketplace->nama ?? '') }}" required>
                        @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">{{ __('Status') }}</label>
                        @php
                            $mpStatus = $marketplace->status ?? 'panding';
                            $mpStatusLabel = in_array($mpStatus, ['diterima', 'terimakasih'])
                                ? __('Diterima')
                                : ($mpStatus === 'tolak' ? __('Ditolak') : __('Menunggu Persetujuan'));
                            $mpStatusClass = in_array($mpStatus, ['diterima', 'terimakasih'])
                                ? 'bg-success-subtle text-success border-success-subtle'
                                : ($mpStatus === 'tolak' ? 'bg-danger-subtle text-danger border-danger-subtle' : 'bg-warning-subtle text-warning-emphasis border-warning-subtle');
                        @endphp
                        <div class="form-control bg-light d-flex align-items-center justify-content-between">
                            <span class="badge border {{ $mpStatusClass }}">{{ $mpStatusLabel }}</span>
                            <small class="text-muted">{{ __('Diverifikasi oleh Admin') }}</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="logo" class="form-label fw-semibold">{{ __('Logo marketplace') }}</label>
                        <input type="file" id="logo" name="logo" class="form-control @error('logo') is-invalid @enderror" accept="image/jpeg,image/png,image/webp">
                        @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label for="deskripsi" class="form-label fw-semibold">{{ __('Deskripsi') }}</label>
                        <textarea id="deskripsi" name="deskripsi" rows="5" maxlength="1000" class="form-control @error('deskripsi') is-invalid @enderror">{{ old('deskripsi', $marketplace->deskripsi ?? '') }}</textarea>
                        @error('deskripsi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <fieldset>
                            <label class="form-label fw-semibold mb-1">{{ __('Metode Pembayaran yang Diterima Toko') }}</label>
                            <p class="text-muted small mb-2">{{ __('Pilih metode pembayaran yang didukung oleh toko Anda untuk seluruh produk yang dijual.') }}</p>
                            <div class="row g-2">
                                @php
                                    $defaultPm = ['Transfer Bank', 'QRIS', 'COD'];
                                    $currentPm = old('payment_methods', $marketplace->payment_methods ?? $defaultPm);
                                    if (!is_array($currentPm)) $currentPm = json_decode($currentPm, true) ?: $defaultPm;
                                @endphp
                                @foreach (['QRIS', 'DANA', 'GoPay', 'Transfer Bank', 'COD'] as $paymentMethod)
                                    <div class="col-12 col-sm-6">
                                        <div class="form-check border rounded p-2">
                                            <input class="form-check-input ms-0 me-2" type="checkbox" name="payment_methods[]" value="{{ $paymentMethod }}" id="payment{{ str_replace(' ', '', $paymentMethod) }}" @checked(in_array($paymentMethod, $currentPm, true))>
                                            <label class="form-check-label" for="payment{{ str_replace(' ', '', $paymentMethod) }}">{{ $paymentMethod }}</label>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            @error('payment_methods')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            @error('payment_methods.*')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </fieldset>
                    </div>
                </div>
                <div class="d-flex gap-2 justify-content-end mt-4">
                    <a href="{{ route('dashboardMarketplace') }}" class="btn btn-outline-secondary">{{ __('Batal') }}</a>
                    <button type="submit" class="btn btn-primary">{{ isset($marketplace) ? __('Simpan Perubahan') : __('Buat Marketplace') }}</button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
