@extends('layout/app')

@section('title', __('Pusat Notifikasi') . ' - Airunovin')

@push('styles')
<style>
    .notification-card {
        border-radius: 12px;
        padding: 1.25rem;
        background: #ffffff;
        border: 1px solid #edf2f7;
        margin-bottom: 0.85rem;
        transition: all 0.2s ease;
        position: relative;
    }

    .notification-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        transform: translateY(-1px);
    }

    .notification-card.unread {
        background: #f8fafc;
        border-left: 4px solid var(--deep-red, #8b1e1e);
    }

    .notification-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background-color: var(--deep-red, #8b1e1e);
        display: inline-block;
        flex-shrink: 0;
    }

    /* Paginasi */
    .pagination {
        margin-bottom: 0;
        gap: 4px;
        align-items: center;
    }

    .pagination .page-item .page-link {
        border-radius: 8px !important;
        font-size: 0.85rem;
        min-width: 34px;
        height: 34px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #4b5563;
        border: 1px solid #e2e8f0;
        padding: 0 0.5rem;
        transition: all 0.15s ease-in-out;
    }

    .pagination .page-item.active .page-link {
        background-color: var(--deep-red, #8b1e1e);
        border-color: var(--deep-red, #8b1e1e);
        color: #fff;
        font-weight: 600;
    }

    .pagination .page-item .page-link:hover:not(.active) {
        background-color: #f1f5f9;
        color: var(--deep-red, #8b1e1e);
        border-color: #cbd5e1;
    }

    .pagination .page-item.disabled .page-link {
        color: #94a3b8;
        background-color: #f8fafc;
        border-color: #e2e8f0;
    }

    /* Ukuran simbol panah '<' dan '>' paginasi */
    .pagination .page-link svg,
    nav svg {
        width: 14px !important;
        height: 14px !important;
        max-width: 14px !important;
        max-height: 14px !important;
    }
</style>
@endpush

@section('content')
<div class="container py-4 py-lg-5">
    {{-- Notifikasi Flash Alert --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Header Halaman & Filter --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <p class="text-uppercase text-primary fw-semibold small mb-1">{{ __('Pemberitahuan') }}</p>
            <h1 class="h2 fw-bold mb-0">{{ __('Pusat Notifikasi') }}</h1>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="btn-group shadow-sm" role="group" aria-label="{{ __('Filter notifikasi') }}">
                <a href="{{ route('notifications') }}" class="btn btn-sm {{ $mode === 'all' ? 'btn-primary' : 'btn-outline-primary' }}">
                    {{ __('Semua') }}
                </a>
                <a href="{{ route('notifications.seller') }}" class="btn btn-sm {{ $mode === 'seller' ? 'btn-primary' : 'btn-outline-primary' }}">
                    {{ __('Penjual') }}
                </a>
                <a href="{{ route('notifications.buyer') }}" class="btn btn-sm {{ $mode === 'buyer' ? 'btn-primary' : 'btn-outline-primary' }}">
                    {{ __('Pembeli') }}
                </a>
            </div>

            @if($unreadTotal > 0)
                <form action="{{ route('notifications.markAllRead') }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-outline-secondary" title="{{ __('Tandai semua notifikasi sudah dibaca') }}">
                        <i class="bi bi-check2-all me-1"></i> {{ __('Tandai Semua Dibaca') }}
                    </button>
                </form>
            @endif
        </div>
    </div>

    <div class="row g-4">
        {{-- Kolom Kiri: Daftar Notifikasi --}}
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0 text-dark">
                            @if($mode === 'seller')
                                {{ __('Notifikasi Penjual') }}
                            @elseif($mode === 'buyer')
                                {{ __('Notifikasi Pembeli') }}
                            @else
                                {{ __('Semua Notifikasi') }}
                            @endif
                        </h5>
                        @if($unreadActive > 0)
                            <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-2">
                                {{ $unreadActive }} {{ __('belum dibaca') }}
                            </span>
                        @else
                            <span class="badge bg-light text-muted border rounded-pill px-3 py-1 small">
                                {{ __('Semua sudah dibaca') }}
                            </span>
                        @endif
                    </div>

                    <div class="notification-list">
                        @forelse ($notifications as $item)
                            <div class="notification-card {{ $item->isUnread() ? 'unread' : '' }}">
                                <div class="d-flex justify-content-between align-items-start gap-3">
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        @if($item->isUnread())
                                            <span class="notification-dot" title="{{ __('Belum dibaca') }}"></span>
                                        @endif
                                        <span class="badge {{ $item->type_badge_class }}">
                                            <i class="bi {{ $item->type_icon }} me-1"></i>{{ $item->type }}
                                        </span>
                                        <strong class="text-dark">{{ $item->title }}</strong>
                                    </div>
                                    <small class="text-muted text-nowrap">{{ $item->created_at->diffForHumans() }}</small>
                                </div>

                                <p class="mb-2 mt-2 text-muted small" style="line-height: 1.5;">
                                    {{ $item->message }}
                                </p>

                                <div class="d-flex justify-content-between align-items-center pt-2 border-top mt-2">
                                    <div class="d-flex gap-3">
                                        <a href="{{ route('notifications.detail', ['id' => $item->id, 'mode' => $mode]) }}" class="text-primary fw-semibold text-decoration-none small">
                                            {{ __('Lihat detail') }} <i class="bi bi-arrow-right"></i>
                                        </a>

                                        @if($item->link)
                                            <a href="{{ $item->link }}" class="text-secondary text-decoration-none small">
                                                <i class="bi bi-box-arrow-up-right me-1"></i> {{ __('Buka halaman') }}
                                            </a>
                                        @endif
                                    </div>

                                    @if($item->isUnread())
                                        <form action="{{ route('notifications.markRead', $item->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-link text-muted p-0 text-decoration-none small" title="{{ __('Tandai telah dibaca') }}">
                                                <i class="bi bi-check2"></i> {{ __('Tandai dibaca') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-5 text-muted">
                                <i class="bi bi-bell-slash fs-1 d-block mb-2 text-secondary"></i>
                                <p class="mb-0">{{ __('Tidak ada notifikasi dalam kategori ini.') }}</p>
                            </div>
                        @endforelse
                    </div>

                    {{-- Paginasi jika lebih dari 1 halaman --}}
                    @if($notifications->hasPages())
                        <div class="mt-4 pt-2 d-flex justify-content-center overflow-auto">
                            {{ $notifications->links('pagination::bootstrap-5') }}
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Ringkasan Status --}}
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3">{{ __('Ringkasan Notifikasi') }}</h5>
                    <div class="d-grid gap-3">
                        <div class="bg-light rounded-3 p-3 border">
                            <div class="small text-muted mb-1">{{ __('Belum Dibaca') }}</div>
                            <div class="fs-3 fw-bold text-danger">{{ $unreadTotal }}</div>
                        </div>

                        <div class="bg-light rounded-3 p-3 border">
                            <div class="small text-muted mb-1">{{ __('Total Notifikasi') }}</div>
                            <div class="fs-3 fw-bold text-primary">{{ $totalNotifications }}</div>
                        </div>

                        <div class="bg-light rounded-3 p-3 border">
                            <div class="small text-muted mb-1">{{ __('Filter Kategori Aktif') }}</div>
                            <div class="fs-5 fw-bold text-dark text-capitalize">
                                @if($mode === 'seller')
                                    {{ __('Penjual') }} ({{ $sellerCount }})
                                @elseif($mode === 'buyer')
                                    {{ __('Pembeli') }} ({{ $buyerCount }})
                                @else
                                    {{ __('Semua Kategori') }}
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
