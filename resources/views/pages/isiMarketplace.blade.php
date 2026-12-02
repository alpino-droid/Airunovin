@extends('layout/app')

@section('title', $product->nama . ' - ' . __('Marketplace'))

@push('styles')
<style>
    .product-detail__media {
        background: #ffffff;
        border: 1px solid #e9ecef;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.04);
    }

    @media (min-width: 992px) {
        .product-detail__media-col {
            align-self: stretch;
        }

        .product-detail__media {
            position: -webkit-sticky;
            position: sticky;
            top: 90px;
            z-index: 10;
            max-height: calc(100vh - 110px);
            overflow-y: auto;
            scrollbar-width: thin;
        }
    }

    .product-detail__main-image {
        aspect-ratio: 1 / 1;
        width: 100%;
        max-height: 480px;
        background: #f8f9fa;
        overflow: hidden;
    }

    .product-detail__main-image img {
        max-width: 90%;
        max-height: 90%;
        object-fit: contain;
        transition: transform 0.3s ease;
    }

    .product-detail__main-image:hover img {
        transform: scale(1.03);
    }

    .product-detail__thumb {
        width: 54px;
        height: 54px;
        border: 2px solid transparent;
        background: #f8f9fa;
        padding: 2px;
        border-radius: 8px;
        overflow: hidden;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .product-detail__thumb img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }

    .product-detail__thumb:hover {
        border-color: var(--deep-red, #8b1e1e);
        transform: translateY(-2px);
    }

    .product-detail__thumb.active {
        border-color: var(--deep-red, #8b1e1e);
        box-shadow: 0 0 0 2px rgba(139, 30, 30, 0.2);
    }

    .product-detail__summary,
    .product-detail__panel {
        background: #ffffff;
        border: 1px solid #e9ecef;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.04);
    }

    .product-detail__price {
        color: var(--deep-red, #8b1e1e);
        font-size: clamp(1.8rem, 4vw, 2.5rem);
    }

    .product-detail__seller-avatar {
        width: 48px;
        height: 48px;
        background: rgba(139, 30, 30, 0.1);
        color: var(--deep-red, #8b1e1e);
        font-size: 1rem;
        flex-shrink: 0;
    }

    .payment-method-label {
        cursor: pointer;
        border-radius: 8px;
        transition: all 0.2s ease;
    }

    .btn-check:checked + .btn-outline-primary {
        background-color: var(--deep-red, #8b1e1e) !important;
        border-color: var(--deep-red, #8b1e1e) !important;
        color: #fff !important;
    }

    .qty-btn {
        width: 38px;
    }
</style>
@endpush

@section('content')
    <div class="container py-4 py-lg-5">
        {{-- ==================== BREADCRUMB ==================== --}}
        <nav aria-label="Breadcrumb" class="mb-4 small">
            <a href="{{ route('marketplace') }}" class="text-decoration-none text-muted">Marketplace</a>
            <span class="text-muted mx-2">/</span>
            <span class="text-muted">{{ $product->jenis }}</span>
            <span class="text-muted mx-2">/</span>
            <span class="text-dark fw-semibold text-truncate d-inline-block align-bottom" style="max-width: 250px;">{{ $product->nama }}</span>
        </nav>

        <div class="row g-4 g-xl-5">
            {{-- ==================== KOLOM KIRI: GAMBAR PRODUK ==================== --}}
            <div class="col-12 col-lg-6 product-detail__media-col">
                @php
                    $imgUrl = $product->gambar
                        ? (str_starts_with($product->gambar, 'http') ? $product->gambar : asset('storage/' . $product->gambar))
                        : asset('img/balnkLogo.png');
                @endphp

                <div class="product-detail__media rounded-3 overflow-hidden">
                    <div class="product-detail__main-image d-flex align-items-center justify-content-center p-3 position-relative">
                        <img id="productMainImage" src="{{ $imgUrl }}" alt="{{ $product->nama }}" onerror="this.onerror=null; this.src='{{ asset('img/balnkLogo.png') }}';">
                    </div>

                    <div class="d-flex flex-wrap gap-2 p-3 border-top bg-light" aria-label="Pilih foto produk">
                        <button type="button"
                                class="product-detail__thumb active"
                                data-image="{{ $imgUrl }}"
                                aria-label="Foto utama {{ $product->nama }}">
                            <img src="{{ $imgUrl }}" alt="{{ $product->nama }}" onerror="this.onerror=null; this.src='{{ asset('img/balnkLogo.png') }}';">
                        </button>
                    </div>
                </div>
            </div>

            {{-- ==================== KOLOM KANAN: DETAIL PRODUK ==================== --}}
            <div class="col-12 col-lg-6">
                <div class="product-detail__summary rounded-3 p-4 p-lg-5">
                    <div class="d-flex justify-content-between gap-3 align-items-start mb-3">
                        <div>
                            <p class="product-detail__eyebrow text-uppercase text-primary small fw-bold mb-1">{{ $product->jenis }}</p>
                            <h1 class="h2 fw-bold mb-0 text-dark">{{ $product->nama }}</h1>
                        </div>

                        {{-- Status Ketersediaan Stok --}}
                        <div>
                            @if ($product->stok > 3)
                                <span class="badge text-bg-success rounded-pill px-3 py-2">
                                    <i class="bi bi-check-circle me-1" aria-hidden="true"></i>{{ __('Tersedia') }}
                                </span>
                            @elseif ($product->stok > 0)
                                <span class="badge text-bg-warning rounded-pill px-3 py-2 text-dark">
                                    <i class="bi bi-exclamation-circle me-1" aria-hidden="true"></i>{{ __('Sisa :count Unit', ['count' => $product->stok]) }}
                                </span>
                            @else
                                <span class="badge text-bg-danger rounded-pill px-3 py-2">
                                    <i class="bi bi-x-circle me-1" aria-hidden="true"></i>{{ __('Stok Habis') }}
                                </span>
                            @endif
                        </div>
                    </div>

                    {{-- Harga Produk --}}
                    <p class="product-detail__price fw-bold mb-4">
                        Rp {{ number_format($product->harga, 0, ',', '.') }}
                    </p>

                    {{-- Spesifikasi Cepat --}}
                    <div class="row g-3 border-top border-bottom py-3 mb-4 small">
                        <div class="col-6 col-sm-3">
                            <span class="text-muted d-block">{{ __('Brand') }}</span>
                            <strong>{{ $product->merk }}</strong>
                        </div>
                        <div class="col-6 col-sm-3">
                            <span class="text-muted d-block">{{ __('Kondisi') }}</span>
                            <strong>{{ $product->kondisi }}</strong>
                        </div>
                        <div class="col-6 col-sm-3">
                            <span class="text-muted d-block">{{ __('Stok') }}</span>
                            <strong>{{ $product->stok }} {{ __('unit') }}</strong>
                        </div>
                        <div class="col-6 col-sm-3">
                            <span class="text-muted d-block">{{ __('Lokasi') }}</span>
                            <strong>{{ $product->lokasi }}</strong>
                        </div>
                    </div>

                    {{-- Metode Pembayaran Diterima Toko --}}
                    @php
                        $marketplaceStore = $product->marketplace;
                        $acceptedPayments = $product->payment_methods;
                    @endphp

                    @if(!empty($acceptedPayments))
                        <div class="mb-4">
                            <span class="text-muted small d-block mb-2 fw-semibold">
                                <i class="bi bi-shop me-1 text-primary"></i>{{ __('Metode Pembayaran Toko') }} ({{ $marketplaceStore?->nama ?? __('Marketplace') }}):
                            </span>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($acceptedPayments as $payment)
                                    <span class="badge bg-light text-dark border px-2 py-1 small fw-normal">
                                        <i class="bi bi-check-circle-fill text-success me-1" aria-hidden="true"></i>{{ $payment }}
                                    </span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Deskripsi Produk --}}
                    <h2 class="h5 fw-bold mb-2">{{ __('Tentang produk') }}</h2>
                    <p class="text-muted mb-4" style="white-space: pre-line; line-height: 1.6;">{{ $product->deskripsi ?: __('Tidak ada deskripsi untuk produk ini.') }}</p>

                    {{-- Tombol Tindakan --}}
                    @php
                        $productOwnerId = $product->id_user ?? $product->marketplace?->id_user;
                        $isOwnProduct = Auth::check() && $productOwnerId && (int) $productOwnerId === (int) Auth::id();
                    @endphp
                    @if ($isOwnProduct)
                        <div class="alert alert-light border d-flex align-items-center gap-2 py-2 px-3 small text-muted mb-3">
                            <i class="bi bi-info-circle-fill text-primary"></i>
                            <span>{{ __('Ini adalah produk milik toko Anda sendiri.') }}</span>
                        </div>
                    @endif
                    <div class="d-grid gap-2 d-sm-flex">
                        @if ($isOwnProduct)
                            <a href="{{ route('product.edit', $product->id) }}" class="btn btn-primary flex-grow-1">
                                <i class="bi bi-pencil-square me-1" aria-hidden="true"></i> {{ __('Edit Produk') }}
                            </a>
                        @elseif ($product->stok > 0)
                            @auth
                                <button type="button" class="btn btn-primary flex-grow-1" data-bs-toggle="modal" data-bs-target="#buyProductModal" onclick="if(window.syncDeliveryAndPayment) window.syncDeliveryAndPayment();">
                                    <i class="bi bi-bag-check me-1" aria-hidden="true"></i> {{ __('Beli sekarang') }}
                                </button>
                            @else
                                <a href="{{ route('login') }}" class="btn btn-primary flex-grow-1" onclick="alert('{{ __('Silakan login terlebih dahulu untuk melakukan pembelian produk agar tercatat di dashboard Anda.') }}')">
                                    <i class="bi bi-bag-check me-1" aria-hidden="true"></i> {{ __('Beli sekarang') }}
                                </a>
                            @endauth
                        @else
                            <button type="button" class="btn btn-secondary flex-grow-1" disabled>
                                <i class="bi bi-x-circle me-1" aria-hidden="true"></i> {{ __('Stok Habis') }}
                            </button>
                        @endif
                        <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#shareProductModal">
                            <i class="bi bi-share me-1" aria-hidden="true"></i> {{ __('Bagikan') }}
                        </button>
                    </div>
                </div>

                {{-- ==================== KARTU PENJUAL ==================== --}}
                @php
                    $sellerStore = $product->marketplace->nama ?? null;
                    $sellerUser = $product->user->nama ?? __('Penjual Airsoft');
                    $displayName = $sellerStore ?: $sellerUser;
                    $words = preg_split('/\s+/', trim($displayName));
                    $initials = count($words) >= 2
                        ? strtoupper(mb_substr($words[0], 0, 1) . mb_substr($words[1], 0, 1))
                        : strtoupper(mb_substr($displayName, 0, 2));
                    $sellerPhone = $product->user->phone ?? null;
                    $cleanPhone = $sellerPhone ? preg_replace('/[^0-9]/', '', $sellerPhone) : null;
                    if ($cleanPhone && str_starts_with($cleanPhone, '0')) {
                        $cleanPhone = '62' . substr($cleanPhone, 1);
                    }
                @endphp

                @php
                    $marketTarget = $product->id_marketplace ?: ($product->marketplace?->id ?: $product->id_user);
                @endphp

                <div class="product-detail__panel rounded-3 p-3 mt-3 d-flex align-items-center gap-3">
                    <a href="{{ route('market', $marketTarget) }}" class="text-decoration-none" title="{{ __('Lihat profil toko penjual') }}">
                        @if ($product->marketplace && $product->marketplace->logo)
                            <img src="{{ asset('storage/' . $product->marketplace->logo) }}" alt="{{ $displayName }}" class="product-detail__seller-avatar rounded-circle object-fit-cover" onerror="this.onerror=null; this.replaceWith(document.createElement('div'))">
                        @else
                            <div class="product-detail__seller-avatar rounded-circle d-flex align-items-center justify-content-center fw-bold">
                                {{ $initials }}
                            </div>
                        @endif
                    </a>

                    <div class="flex-grow-1">
                        <span class="text-muted small d-block">{{ __('Dijual oleh') }}</span>
                        <a href="{{ route('market', $marketTarget) }}" class="text-decoration-none text-dark" title="{{ __('Kunjungi toko penjual') }}">
                            <strong class="text-dark d-block">{{ $displayName }} <i class="bi bi-box-arrow-up-right small text-muted ms-1" style="font-size: 0.75rem;"></i></strong>
                        </a>
                        @if ($sellerStore && $sellerUser)
                            <span class="text-muted small">{{ $sellerUser }} &bull; <i class="bi bi-geo-alt" aria-hidden="true"></i> {{ $product->lokasi }}</span>
                        @else
                            <span class="text-muted small"><i class="bi bi-geo-alt" aria-hidden="true"></i> {{ $product->lokasi }}</span>
                        @endif
                    </div>

                    @if ($cleanPhone)
                        <a href="https://wa.me/{{ $cleanPhone }}?text={{ urlencode('Halo ' . $displayName . ', saya tertarik dengan produk ' . $product->nama . ' di Airunovin Marketplace: ' . url()->current()) }}"
                           target="_blank" rel="noopener noreferrer"
                           class="btn btn-outline-success btn-sm d-flex align-items-center gap-1"
                           title="{{ __('Chat penjual via WhatsApp') }}">
                            <i class="bi bi-whatsapp" aria-hidden="true"></i>
                            <span class="d-none d-sm-inline">{{ __('Chat') }}</span>
                        </a>
                    @else
                        <span class="badge text-bg-light border">{{ __('Penjual aktif') }}</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- ==================== PRODUK SERUPA ==================== --}}
        <section class="mt-5" aria-labelledby="produk-serupa">
            <div class="d-flex justify-content-between align-items-end mb-3">
                <div>
                    <p class="text-uppercase text-muted small fw-semibold mb-1">{{ __('Lihat lainnya') }}</p>
                    <h2 id="produk-serupa" class="h4 fw-bold mb-0">{{ __('Produk serupa') }}</h2>
                </div>
                <a href="{{ route('marketplace') }}" class="small text-decoration-none">{{ __('Lihat Semua') }}</a>
            </div>

            <div class="row justify-content-center g-2">
                @php $hasSimilar = false; @endphp
                @foreach ($products as $produk)
                    @if ($produk->id !== $product->id)
                        @php $hasSimilar = true; @endphp
                        <div class="col-auto mb-5">
                            <a href="{{ route('isiMarketplace', $produk->id) }}" class="text-decoration-none text-dark">
                                <div class="card h-100" style="width: 13rem;">
                                    <div class="card-img-top product-image-frame">
                                        @if ($produk->gambar)
                                            <img src="{{ asset('storage/' . $produk->gambar) }}" alt="{{ $produk->nama }}" class="img-fluid" style="width: 100%; height: 100%; object-fit: cover;" loading="lazy" onerror="this.onerror=null; this.src='{{ asset('img/balnkLogo.png') }}';">
                                        @else
                                            <img src="{{ asset('img/balnkLogo.png') }}" alt="{{ $produk->nama }}" class="img-fluid" style="width: 100%; height: 100%; object-fit: cover;" loading="lazy">
                                        @endif
                                    </div>
                                    <div class="card-body d-flex flex-column">
                                        <h5 class="card-title fw-bold text-truncate" title="{{ $produk->nama }}">{{ $produk->nama }}</h5>
                                        <ul class="list-unstyled small mb-2">
                                            <li class="text-success fw-semibold mb-1">Rp {{ number_format($produk->harga, 0, ',', '.') }}</li>
                                            <li><i class="bi bi-tag" aria-hidden="true"></i> <span class="text-muted">{{ $produk->merk }}</span></li>
                                            <li><i class="bi bi-grid-3x3-gap" aria-hidden="true"></i> <span class="text-muted">{{ $produk->jenis }}</span></li>
                                        </ul>
                                        <div class="mt-auto pt-2 border-top text-muted"><i class="bi bi-geo-alt" aria-hidden="true"></i> {{ $produk->lokasi }}</div>
                                    </div>
                                </div>
                            </a>
                        </div>
                    @endif
                @endforeach

                @if (!$hasSimilar)
                    <div class="col-12 text-center text-muted py-5">
                        <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                        {{ __('Tidak ada produk serupa lainnya saat ini') }}
                    </div>
                @endif
            </div>
        </section>
    </div>

    {{-- ==================== MODAL BAGIKAN PRODUK ==================== --}}
    <div class="modal fade" id="shareProductModal" tabindex="-1" aria-labelledby="shareProductLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h2 class="modal-title h5 fw-bold" id="shareProductLabel">
                        <i class="bi bi-share me-1 text-primary" aria-hidden="true"></i> {{ __('Bagikan Produk') }}
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted small mb-3">{{ __('Bagikan tautan produk ini ke teman atau komunitas airsoft Anda:') }}</p>

                    <label for="productUrl" class="form-label small fw-semibold text-muted">{{ __('Tautan Produk') }}</label>
                    <div class="input-group mb-3">
                        <input id="productUrl" class="form-control bg-light" value="{{ url()->current() }}" readonly>
                        <button type="button" class="btn btn-outline-primary" id="btnCopyProductUrl" title="{{ __('Salin ke papan klip') }}">
                            <i class="bi bi-clipboard" id="copyIcon" aria-hidden="true"></i>
                            <span id="copyBtnText" class="ms-1">{{ __('Salin') }}</span>
                        </button>
                    </div>

                    <div class="d-grid gap-2">
                        <a href="https://api.whatsapp.com/send?text={{ urlencode('Cek produk airsoft ini: ' . $product->nama . ' seharga Rp ' . number_format($product->harga, 0, ',', '.') . ' di Airunovin: ' . url()->current()) }}"
                           target="_blank" rel="noopener noreferrer"
                           class="btn btn-success">
                            <i class="bi bi-whatsapp me-1" aria-hidden="true"></i> {{ __('Bagikan ke WhatsApp') }}
                        </a>

                        <button type="button" class="btn btn-outline-secondary d-none" id="btnNativeShare">
                            <i class="bi bi-send me-1" aria-hidden="true"></i> {{ __('Bagikan via Aplikasi Lain') }}
                        </button>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Tutup') }}</button>
                </div>
            </div>
        </div>
    </div>

    {{-- ==================== MODAL CHECKOUT PRODUK ==================== --}}
    <div class="modal fade" id="buyProductModal" tabindex="-1" aria-labelledby="buyProductLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h2 class="modal-title h5 fw-bold" id="buyProductLabel">
                        <i class="bi bi-cart-check me-1 text-primary" aria-hidden="true"></i> {{ __('Checkout Produk') }}
                    </h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
                </div>
                <div class="modal-body">
                    {{-- Ringkasan Produk --}}
                    <div class="d-flex gap-3 align-items-center border-bottom pb-3 mb-3">
                        <img src="{{ $imgUrl }}" alt="{{ $product->nama }}" width="64" height="64" class="rounded-2 bg-light border p-1" style="object-fit: contain;" onerror="this.onerror=null; this.src='{{ asset('img/balnkLogo.png') }}';">
                        <div class="flex-grow-1">
                            <strong class="d-block text-dark text-truncate" style="max-width: 280px;" title="{{ $product->nama }}">{{ $product->nama }}</strong>
                            <span class="text-success fw-bold">Rp {{ number_format($product->harga, 0, ',', '.') }}</span>
                            <span class="text-muted small d-block">{{ __('Stok tersedia:') }} {{ $product->stok }} {{ __('unit') }}</span>
                        </div>
                    </div>

                    <form id="purchaseForm" novalidate>
                        {{-- Data Pembeli --}}
                        <div class="mb-3">
                            <label for="buyerName" class="form-label fw-semibold small">{{ __('Nama Pembeli') }} <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="buyerName" value="{{ Auth::check() ? Auth::user()->nama : '' }}" placeholder="{{ __('Masukkan nama Anda') }}" required autocomplete="name">
                            <div class="invalid-feedback">{{ __('Silakan masukkan nama Anda.') }}</div>
                        </div>

                        <div class="mb-3">
                            <label for="buyerPhone" class="form-label fw-semibold small">{{ __('Nomor Telepon / WhatsApp Pembeli') }} <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control" id="buyerPhone" value="{{ Auth::check() ? Auth::user()->phone : '' }}" required autocomplete="tel" placeholder="{{ __('Contoh: 081234567890') }}">
                            <div class="invalid-feedback">{{ __('Silakan masukkan nomor telepon yang aktif.') }}</div>
                        </div>

                        @php
                            $resolvedShipCfg = $shippingConfig ?? \App\Services\ShippingCalculator::resolveMarketplaceConfig($product->marketplace);
                            $sellerUserObj = $product->user ?? $product->marketplace?->user;
                            $sellerProvId = $sellerUserObj?->id_provinsi ? (int) $sellerUserObj->id_provinsi : null;
                            $sellerCityId = $sellerUserObj?->id_kota ? (int) $sellerUserObj->id_kota : null;
                            $sellerOriginLabel = $sellerUserObj?->kota?->kota ?? $sellerUserObj?->city ?? $product->lokasi ?? __('Indonesia');

                            $buyerDefaultProvId = Auth::check() && Auth::user()->id_provinsi ? (int) Auth::user()->id_provinsi : null;
                            $buyerDefaultCityId = Auth::check() && Auth::user()->id_kota ? (int) Auth::user()->id_kota : null;
                            $initialZone = \App\Services\ShippingCalculator::determineZone($sellerProvId, $sellerCityId, $buyerDefaultProvId, $buyerDefaultCityId);
                            $activeShipMethods = $resolvedShipCfg['methods'];
                            $shipRatesMap = $resolvedShipCfg['rates'];
                            $supportsCod = in_array(\App\Services\ShippingCalculator::METHOD_COD, $activeShipMethods, true);
                            $onlinePayments = array_values(array_filter($acceptedPayments, fn($p) => strtoupper($p) !== 'COD'));
                            if (empty($onlinePayments)) {
                                $onlinePayments = ['Transfer Bank'];
                            }
                        @endphp

                        <div class="row g-2 mb-3">
                            <div class="col-12 col-sm-6">
                                <label for="buyerProvince" class="form-label fw-semibold small">{{ __('Provinsi Tujuan') }}</label>
                                <select class="form-select form-select-sm" id="buyerProvince">
                                    <option value="">{{ __('Pilih Provinsi...') }}</option>
                                    @foreach ($provinsi ?? [] as $prov)
                                        <option value="{{ $prov->id }}" @selected($buyerDefaultProvId === (int) $prov->id)>{{ $prov->provinsi }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label for="buyerCity" class="form-label fw-semibold small">{{ __('Kota Tujuan') }}</label>
                                <select class="form-select form-select-sm" id="buyerCity">
                                    <option value="">{{ __('Pilih Kota...') }}</option>
                                    @foreach ($allKota ?? [] as $k)
                                        <option value="{{ $k->id }}" data-provinsi="{{ $k->id_provinsi }}" @selected($buyerDefaultCityId === (int) $k->id)>{{ $k->kota }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="buyerAddress" class="form-label fw-semibold small">{{ __('Alamat Pembeli / Pengiriman') }} <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="buyerAddress" rows="2" placeholder="{{ __('Masukkan alamat lengkap pengiriman (Jalan, No. Rumah, RT/RW, Kecamatan, Kota/Kabupaten)') }}" required>{{ Auth::check() ? (Auth::user()->alamat ?: '') : '' }}</textarea>
                            <div class="invalid-feedback">{{ __('Silakan masukkan alamat lengkap pengiriman Anda.') }}</div>
                        </div>

                        {{-- Jumlah Pesanan dengan Stepper --}}
                        <div class="mb-3">
                            <label for="productQuantity" class="form-label fw-semibold small">{{ __('Jumlah Unit') }}</label>
                            <div class="input-group">
                                <button class="btn btn-outline-secondary qty-btn" type="button" id="btnQtyMinus" aria-label="{{ __('Kurangi kuantitas') }}">
                                    <i class="bi bi-dash" aria-hidden="true"></i>
                                </button>
                                <input type="number" class="form-control text-center" id="productQuantity" value="1" min="1" max="{{ max(1, $product->stok) }}" required>
                                <button class="btn btn-outline-secondary qty-btn" type="button" id="btnQtyPlus" aria-label="{{ __('Tambah kuantitas') }}">
                                    <i class="bi bi-plus" aria-hidden="true"></i>
                                </button>
                            </div>
                            <div class="form-text">{{ __('Maksimal :count unit per pemesanan.', ['count' => $product->stok]) }}</div>
                        </div>

                        {{-- Metode Pengiriman & Pembayaran Toko --}}
                        <div class="mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="deliveryMethod" class="form-label fw-semibold small mb-0">{{ __('Metode Pengiriman') }}</label>
                                <span id="shippingZoneBadge" class="badge bg-info-subtle text-info-emphasis border border-info-subtle" style="font-size: 0.72rem;"></span>
                            </div>
                            <select class="form-select" id="deliveryMethod" onchange="if(window.syncDeliveryAndPayment) window.syncDeliveryAndPayment();">
                                @foreach ($activeShipMethods as $idx => $shipMethod)
                                    @php
                                        $isCodOpt = $shipMethod === \App\Services\ShippingCalculator::METHOD_COD;
                                        $optCost = $isCodOpt ? 0 : (int) ($shipRatesMap[$shipMethod][$initialZone] ?? 25000);
                                    @endphp
                                    <option value="{{ $optCost }}" data-label="{{ $shipMethod }}" @selected($idx === 0)>
                                        {{ __($shipMethod) }} - {{ $optCost === 0 ? __('Gratis') : 'Rp ' . number_format($optCost, 0, ',', '.') }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text small text-muted">
                                <i class="bi bi-geo-alt me-1"></i>{{ __('Dikirim dari:') }} <strong>{{ $sellerOriginLabel }}</strong>.
                                @if(!$supportsCod)
                                    <span class="text-primary">{{ __('Toko ini hanya melayani pembayaran non-tunai (COD tidak diaktifkan).') }}</span>
                                @endif
                            </div>
                        </div>

                        {{-- Metode Pembayaran (Otomatis disembunyikan jika COD / Ambil di Tempat) --}}
                        <fieldset class="mb-3 {{ $supportsCod ? 'd-none' : '' }}" id="paymentMethodSection" style="{{ $supportsCod ? 'display: none !important;' : '' }}">
                            <legend class="form-label fw-semibold small mb-2">{{ __('Metode Pembayaran Online') }} <span class="text-danger">*</span></legend>
                            <div class="row g-2">
                                @forelse ($onlinePayments as $index => $method)
                                    @php $methodSlug = \Illuminate\Support\Str::slug($method, '_'); @endphp
                                    <div class="col-6">
                                        <input class="btn-check" type="radio" name="paymentMethod" id="payment_{{ $methodSlug }}" value="{{ $method }}" {{ $index === 0 ? 'checked' : '' }}>
                                        <label class="btn btn-outline-primary w-100 text-start small py-2 text-truncate" for="payment_{{ $methodSlug }}">
                                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>{{ $method }}
                                        </label>
                                    </div>
                                @empty
                                    <div class="col-6">
                                        <input class="btn-check" type="radio" name="paymentMethod" id="payment_transfer" value="Transfer Bank" checked>
                                        <label class="btn btn-outline-primary w-100 text-start small py-2" for="payment_transfer">
                                            <i class="bi bi-check2-circle me-1" aria-hidden="true"></i>Transfer Bank
                                        </label>
                                    </div>
                                @endforelse
                            </div>
                        </fieldset>

                        @if($supportsCod)
                        {{-- Keterangan Pembayaran COD (Muncul jika Ambil di Lokasi Penjual) --}}
                        <div id="codPaymentNotice" class="p-3 bg-light rounded-3 border border-warning-subtle text-dark small mb-3">
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <i class="bi bi-geo-alt-fill text-warning fs-5"></i>
                                <strong>{{ __('Ambil di Lokasi Penjual (COD)') }}</strong>
                            </div>
                            <p class="text-muted mb-0" style="font-size: 0.85rem;">
                                {{ __('Pembayaran dilakukan secara tunai langsung di tempat saat mengambil barang ke penjual. Metode pembayaran online ditiadakan.') }}
                            </p>
                        </div>
                        @endif

                        {{-- Rincian Biaya --}}
                        <div class="bg-light rounded-3 p-3 mb-3 border">
                            <div class="d-flex justify-content-between small mb-1">
                                <span class="text-muted">{{ __('Subtotal Produk') }}</span>
                                <span id="productSubtotal" class="fw-semibold">Rp 0</span>
                            </div>
                            <div class="d-flex justify-content-between small mb-2">
                                <span class="text-muted">{{ __('Biaya Pengiriman') }}</span>
                                <span id="deliveryCost" class="fw-semibold">{{ __('Gratis') }}</span>
                            </div>
                            <div class="d-flex justify-content-between border-top pt-2 fw-bold">
                                <span>{{ __('Total Pembayaran') }}</span>
                                <span class="text-success fs-5" id="productTotal">Rp 0</span>
                            </div>
                        </div>

                        {{-- Notifikasi Sukses / Pesan Konfirmasi --}}
                        <div class="alert alert-success d-none mb-0" id="checkoutSuccessAlert" role="alert">
                            <i class="bi bi-check-circle me-1" aria-hidden="true"></i> {{ __('Pesanan berhasil dibuat! Mengalihkan ke Pesanan Saya...') }}
                        </div>
                        <div class="alert alert-danger d-none mb-0 mt-2" id="checkoutErrorAlert" role="alert"></div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" form="purchaseForm" class="btn btn-primary" id="confirmPurchase">
                        <i class="bi bi-bag-check me-1" aria-hidden="true"></i> {{ __('Pesan') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
{{-- Midtrans Snap JS SDK (Sandbox / Production sesuai config) --}}
<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" 
        data-client-key="{{ config('midtrans.client_key') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // 1. Ganti gambar utama saat thumbnail diklik
        const mainImage = document.getElementById('productMainImage');
        const thumbnails = document.querySelectorAll('.product-detail__thumb');

        thumbnails.forEach(function (thumbnail) {
            thumbnail.addEventListener('click', function () {
                if (mainImage && thumbnail.dataset.image) {
                    mainImage.src = thumbnail.dataset.image;
                    thumbnails.forEach(function (item) { item.classList.remove('active'); });
                    thumbnail.classList.add('active');
                }
            });
        });

        // 2. Perhitungan subtotal dan total dinamis di Modal Checkout
        const quantityInput = document.getElementById('productQuantity');
        const deliveryMethod = document.getElementById('deliveryMethod');
        const productSubtotal = document.getElementById('productSubtotal');
        const deliveryCost = document.getElementById('deliveryCost');
        const productTotal = document.getElementById('productTotal');
        const btnQtyMinus = document.getElementById('btnQtyMinus');
        const btnQtyPlus = document.getElementById('btnQtyPlus');

        const productPrice = {{ (int) $product->harga }};
        const productStock = {{ max(1, (int) $product->stok) }};

        // Konfigurasi ongkir hybrid (zona kota/provinsi + tarif toko)
        const sellerProvId = @json($sellerProvId);
        const sellerCityId = @json($sellerCityId);
        const storeShippingRates = @json($shipRatesMap);
        const COD_METHOD_KEY = @json(\App\Services\ShippingCalculator::METHOD_COD);
        const SHIPPING_LABELS = {
            [@json(\App\Services\ShippingCalculator::METHOD_COD)]: @json(__(\App\Services\ShippingCalculator::METHOD_COD)),
            [@json(\App\Services\ShippingCalculator::METHOD_REGULAR)]: @json(__(\App\Services\ShippingCalculator::METHOD_REGULAR)),
            [@json(\App\Services\ShippingCalculator::METHOD_EXPRESS)]: @json(__(\App\Services\ShippingCalculator::METHOD_EXPRESS)),
        };
        const ZONE_LABELS = {
            same_city: @json(__('Zona: Dalam Kota')),
            same_province: @json(__('Zona: Satu Provinsi')),
            inter_province: @json(__('Zona: Antar Provinsi')),
        };
        const LABEL_FREE = @json(__('Gratis'));
        const LABEL_SELECT_CITY = @json(__('Pilih Kota...'));

        const buyerProvinceSelect = document.getElementById('buyerProvince');
        const buyerCitySelect = document.getElementById('buyerCity');
        const shippingZoneBadge = document.getElementById('shippingZoneBadge');
        const allBuyerCityOptions = buyerCitySelect
            ? Array.from(buyerCitySelect.querySelectorAll('option')).filter(opt => opt.value !== '')
            : [];

        function determineShippingZone() {
            const bProv = buyerProvinceSelect && buyerProvinceSelect.value ? parseInt(buyerProvinceSelect.value, 10) : null;
            const bCity = buyerCitySelect && buyerCitySelect.value ? parseInt(buyerCitySelect.value, 10) : null;
            if (sellerCityId && bCity && sellerCityId === bCity) return 'same_city';
            if (sellerProvId && bProv) return sellerProvId === bProv ? 'same_province' : 'inter_province';
            return 'same_province';
        }

        function refreshShippingOptionsForZone() {
            const zone = determineShippingZone();
            if (shippingZoneBadge) {
                shippingZoneBadge.textContent = ZONE_LABELS[zone] || '';
            }
            if (deliveryMethod) {
                Array.from(deliveryMethod.options).forEach(opt => {
                    const key = opt.getAttribute('data-label') || '';
                    const isCodOpt = key === COD_METHOD_KEY;
                    const rate = isCodOpt ? 0 : (storeShippingRates[key]?.[zone] ?? 25000);
                    opt.value = String(rate);
                    const displayTitle = SHIPPING_LABELS[key] || key;
                    opt.textContent = displayTitle + ' - ' + (rate === 0 ? LABEL_FREE : 'Rp ' + rate.toLocaleString('id-ID'));
                });
            }
            updateTotals();
        }

        const paymentSection = document.getElementById('paymentMethodSection');
        const codNotice = document.getElementById('codPaymentNotice');
        const paymentMethodRadios = document.querySelectorAll('input[name="paymentMethod"]');

        function syncDeliveryAndPayment() {
            if (!deliveryMethod) return;
            const selectedOpt = deliveryMethod.options[deliveryMethod.selectedIndex];
            const selectedLabel = (selectedOpt ? selectedOpt.getAttribute('data-label') || '' : '').toLowerCase();
            const isCOD = selectedLabel === COD_METHOD_KEY.toLowerCase() || selectedLabel.includes('cod') || selectedLabel.includes('ambil');

            const confirmBtn = document.getElementById('confirmPurchase');

            if (isCOD) {
                // Sembunyikan fieldset metode pembayaran, tampilkan info COD
                if (paymentSection) {
                    paymentSection.classList.add('d-none');
                    paymentSection.style.setProperty('display', 'none', 'important');
                }
                if (codNotice) {
                    codNotice.classList.remove('d-none');
                    codNotice.style.setProperty('display', 'block', 'important');
                }

                // Hilangkan required pada radio pembayaran agar bisa disubmit langsung
                paymentMethodRadios.forEach(r => r.removeAttribute('required'));

                if (confirmBtn) {
                    confirmBtn.innerHTML = '<i class="bi bi-box-arrow-in-down me-1" aria-hidden="true"></i> Pesan (Ambil di Tempat / COD)';
                }
            } else {
                // Tampilkan kembali fieldset metode pembayaran
                if (paymentSection) {
                    paymentSection.classList.remove('d-none');
                    paymentSection.style.removeProperty('display');
                    paymentSection.style.display = 'block';
                }
                if (codNotice) {
                    codNotice.classList.add('d-none');
                    codNotice.style.setProperty('display', 'none', 'important');
                }

                // Kembalikan atribut required
                paymentMethodRadios.forEach(r => r.setAttribute('required', 'required'));

                const checkedRadio = document.querySelector('input[name="paymentMethod"]:checked');
                const currentPm = checkedRadio ? checkedRadio.value : 'Transfer Bank';
                if (confirmBtn) {
                    confirmBtn.innerHTML = '<i class="bi bi-credit-card me-1" aria-hidden="true"></i> Bayar Sekarang via ' + currentPm;
                }
            }
        }
        window.syncDeliveryAndPayment = syncDeliveryAndPayment;

        function updateTotals() {
            if (!quantityInput) return;
            let qty = parseInt(quantityInput.value, 10);
            if (isNaN(qty) || qty < 1) qty = 1;
            if (qty > productStock) qty = productStock;
            quantityInput.value = qty;

            const delivery = deliveryMethod ? (parseInt(deliveryMethod.value, 10) || 0) : 0;
            const subtotal = qty * productPrice;
            const total = subtotal + delivery;

            if (productSubtotal) productSubtotal.textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
            if (deliveryCost) deliveryCost.textContent = delivery === 0 ? 'Gratis' : 'Rp ' + delivery.toLocaleString('id-ID');
            if (productTotal) productTotal.textContent = 'Rp ' + total.toLocaleString('id-ID');

            syncDeliveryAndPayment();
        }

        if (quantityInput) {
            quantityInput.addEventListener('input', updateTotals);
            quantityInput.addEventListener('change', updateTotals);
        }

        if (deliveryMethod) {
            deliveryMethod.addEventListener('change', updateTotals);
        }

        if (btnQtyMinus) {
            btnQtyMinus.addEventListener('click', function () {
                let current = parseInt(quantityInput.value, 10) || 1;
                if (current > 1) {
                    quantityInput.value = current - 1;
                    updateTotals();
                }
            });
        }

        if (btnQtyPlus) {
            btnQtyPlus.addEventListener('click', function () {
                let current = parseInt(quantityInput.value, 10) || 1;
                if (current < productStock) {
                    quantityInput.value = current + 1;
                    updateTotals();
                }
            });
        }

        // Listener pada modal checkout saat dibuka agar state delivery dan payment selalu sinkron
        const buyModalElement = document.getElementById('buyProductModal');
        if (buyModalElement) {
            buyModalElement.addEventListener('show.bs.modal', function () {
                syncDeliveryAndPayment();
                updateTotals();
            });
            buyModalElement.addEventListener('shown.bs.modal', function () {
                syncDeliveryAndPayment();
            });
        }

        if (buyerProvinceSelect && buyerCitySelect) {
            function filterBuyerCities(preserveSelected = true) {
                const provId = buyerProvinceSelect.value;
                const prevCity = preserveSelected ? buyerCitySelect.value : '';
                buyerCitySelect.innerHTML = '<option value="">' + LABEL_SELECT_CITY + '</option>';
                allBuyerCityOptions.forEach(opt => {
                    if (!provId || opt.dataset.provinsi === provId) {
                        const clone = opt.cloneNode(true);
                        if (prevCity && clone.value === prevCity) {
                            clone.selected = true;
                        }
                        buyerCitySelect.appendChild(clone);
                    }
                });
                refreshShippingOptionsForZone();
            }

            buyerProvinceSelect.addEventListener('change', () => filterBuyerCities(false));
            buyerCitySelect.addEventListener('change', refreshShippingOptionsForZone);
            if (buyerProvinceSelect.value) {
                filterBuyerCities(true);
            } else {
                refreshShippingOptionsForZone();
            }
        } else {
            refreshShippingOptionsForZone();
        }

        updateTotals();
        syncDeliveryAndPayment();

        // 3. Salin tautan produk (Modal Share)
        const btnCopy = document.getElementById('btnCopyProductUrl');
        const copyInput = document.getElementById('productUrl');
        const copyText = document.getElementById('copyBtnText');
        const copyIcon = document.getElementById('copyIcon');

        if (btnCopy && copyInput) {
            btnCopy.addEventListener('click', async function () {
                try {
                    await navigator.clipboard.writeText(copyInput.value);
                } catch (e) {
                    copyInput.select();
                    document.execCommand('copy');
                }

                if (copyText) copyText.textContent = 'Tersalin!';
                if (copyIcon) {
                    copyIcon.className = 'bi bi-check-lg text-success';
                }
                btnCopy.classList.remove('btn-outline-primary');
                btnCopy.classList.add('btn-success');

                setTimeout(function () {
                    if (copyText) copyText.textContent = 'Salin';
                    if (copyIcon) copyIcon.className = 'bi bi-clipboard';
                    btnCopy.classList.remove('btn-success');
                    btnCopy.classList.add('btn-outline-primary');
                }, 2000);
            });
        }

        // Web Share API jika didukung perangkat (Mobile)
        const btnNativeShare = document.getElementById('btnNativeShare');
        if (btnNativeShare && navigator.share) {
            btnNativeShare.classList.remove('d-none');
            btnNativeShare.addEventListener('click', async function () {
                try {
                    await navigator.share({
                        title: '{{ addslashes($product->nama) }}',
                        text: 'Cek {{ addslashes($product->nama) }} di Airunovin Marketplace!',
                        url: window.location.href,
                    });
                } catch (err) {
                    // Abaikan jika user membatalkan share
                }
            });
        }

        // 4. Penanganan Form Checkout / Pemesanan Produk Langsung
        const purchaseForm = document.getElementById('purchaseForm');
        
        paymentMethodRadios.forEach(function (radio) {
            radio.addEventListener('change', function () {
                const confirmBtn = document.getElementById('confirmPurchase');
                if (confirmBtn) {
                    if (this.value === 'COD') {
                        confirmBtn.innerHTML = '<i class="bi bi-box-arrow-in-down me-1" aria-hidden="true"></i> Buat Pesanan (Bayar COD)';
                    } else {
                        confirmBtn.innerHTML = '<i class="bi bi-credit-card me-1" aria-hidden="true"></i> Bayar Sekarang via ' + this.value;
                    }
                }
            });
        });

        if (purchaseForm) {
            purchaseForm.addEventListener('submit', async function (e) {
                e.preventDefault();

                const buyerNameInput = document.getElementById('buyerName');
                const buyerPhoneInput = document.getElementById('buyerPhone');
                const buyerAddressInput = document.getElementById('buyerAddress');
                const selectedPayment = document.querySelector('input[name="paymentMethod"]:checked');
                const confirmBtn = document.getElementById('confirmPurchase');
                const successAlert = document.getElementById('checkoutSuccessAlert');
                const errorAlert = document.getElementById('checkoutErrorAlert');

                if (successAlert) successAlert.classList.add('d-none');
                if (errorAlert) {
                    errorAlert.classList.add('d-none');
                    errorAlert.textContent = '';
                }

                let isValid = true;

                if (!buyerNameInput.value.trim()) {
                    buyerNameInput.classList.add('is-invalid');
                    isValid = false;
                } else {
                    buyerNameInput.classList.remove('is-invalid');
                }

                if (!buyerPhoneInput.value.trim()) {
                    buyerPhoneInput.classList.add('is-invalid');
                    isValid = false;
                } else {
                    buyerPhoneInput.classList.remove('is-invalid');
                }

                if (buyerAddressInput) {
                    if (!buyerAddressInput.value.trim()) {
                        buyerAddressInput.classList.add('is-invalid');
                        isValid = false;
                    } else {
                        buyerAddressInput.classList.remove('is-invalid');
                    }
                }

                if (!isValid) return;

                @guest
                window.location.href = '{{ route('login') }}';
                return;
                @endguest

                if (confirmBtn) {
                    confirmBtn.disabled = true;
                    confirmBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Memproses pesanan...';
                }

                const qty = parseInt(quantityInput.value, 10) || 1;
                const deliverySelected = deliveryMethod ? deliveryMethod.options[deliveryMethod.selectedIndex].getAttribute('data-label') || 'Ambil di lokasi penjual (COD)' : 'Ambil di lokasi penjual (COD)';
                const isCOD = deliverySelected === COD_METHOD_KEY || deliverySelected.toLowerCase().includes('cod') || deliverySelected.toLowerCase().includes('ambil');
                const paymentMethodVal = isCOD ? 'COD' : (selectedPayment ? selectedPayment.value : 'Transfer Bank');
                const buyerProvVal = buyerProvinceSelect && buyerProvinceSelect.value ? parseInt(buyerProvinceSelect.value, 10) : null;
                const buyerCityVal = buyerCitySelect && buyerCitySelect.value ? parseInt(buyerCitySelect.value, 10) : null;

                try {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                    const response = await fetch('{{ route('product.buy', $product->id) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            quantity: qty,
                            delivery_method: deliverySelected,
                            payment_method: paymentMethodVal,
                            buyer_name: buyerNameInput.value.trim(),
                            buyer_phone: buyerPhoneInput.value.trim(),
                            buyer_address: buyerAddressInput ? buyerAddressInput.value.trim() : '',
                            buyer_provinsi_id: buyerProvVal,
                            buyer_kota_id: buyerCityVal
                        })
                    });

                    const resData = await response.json();
                    if (!response.ok) {
                        throw new Error(resData.message || 'Gagal memproses pesanan.');
                    }

                    // Jika mendapatkan Snap Token dari Midtrans, buka popup Snap Pay
                    if (resData.snap_token && window.snap) {
                        const buyModalEl = document.getElementById('buyProductModal');
                        const buyModalInstance = buyModalEl ? bootstrap.Modal.getInstance(buyModalEl) : null;
                        if (buyModalInstance) {
                            buyModalInstance.hide();
                        }

                        if (confirmBtn) {
                            confirmBtn.disabled = false;
                            confirmBtn.innerHTML = '<i class="bi bi-wallet2 me-1" aria-hidden="true"></i> Menunggu Pembayaran...';
                        }

                        const syncOrderAndRedirect = async (fallbackMsg) => {
                            try {
                                if (resData.purchase_id) {
                                    await fetch('/order/' + resData.purchase_id + '/sync-status', {
                                        method: 'POST',
                                        headers: {
                                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                                            'Accept': 'application/json'
                                        }
                                    });
                                }
                            } catch (syncErr) {
                                console.warn('Midtrans sync fallback:', syncErr);
                            }
                            if (fallbackMsg) alert(fallbackMsg);
                            window.location.href = '{{ route('buyer.orders') }}';
                        };

                        window.snap.pay(resData.snap_token, {
                            onSuccess: function (result) {
                                syncOrderAndRedirect('Pembayaran berhasil diverifikasi! Mengalihkan ke Pesanan Saya...');
                            },
                            onPending: function (result) {
                                syncOrderAndRedirect('Pesanan tercatat. Silakan selesaikan pembayaran sesuai instruksi.');
                            },
                            onError: function (result) {
                                syncOrderAndRedirect('Pembayaran gagal atau dibatalkan.');
                            },
                            onClose: function () {
                                alert('Jendela pembayaran ditutup. Anda dapat melanjutkan pembayaran nanti di halaman Pesanan Saya.');
                                window.location.href = '{{ route('buyer.orders') }}';
                            }
                        });
                    } else if (resData.snap_error && paymentMethodVal !== 'COD') {
                        if (errorAlert) {
                            errorAlert.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-1" aria-hidden="true"></i> Gagal memproses gateway pembayaran Midtrans: ' + resData.snap_error;
                            errorAlert.classList.remove('d-none');
                        } else {
                            alert('Midtrans Gateway: ' + resData.snap_error);
                        }
                        if (confirmBtn) {
                            confirmBtn.disabled = false;
                            confirmBtn.innerHTML = '<i class="bi bi-credit-card me-1" aria-hidden="true"></i> Coba Lagi';
                        }
                        return;
                    } else {
                        // Fallback jika Midtrans token belum diisi di .env atau metode COD/offline
                        if (successAlert) {
                            const successMsg = paymentMethodVal === 'COD'
                                ? '<i class="bi bi-check-circle me-1" aria-hidden="true"></i> Pesanan COD berhasil dibuat! Siapkan pembayaran tunai saat barang diterima. Mengalihkan ke Dashboard...'
                                : '<i class="bi bi-check-circle me-1" aria-hidden="true"></i> Pesanan berhasil dibuat! Mengalihkan ke Dashboard...';
                            successAlert.innerHTML = successMsg;
                            successAlert.classList.remove('d-none');
                        }

                        setTimeout(function () {
                            window.location.href = '{{ route('dashboard') }}';
                        }, 1200);
                    }
                } catch (err) {
                    console.error('Error processing purchase:', err);
                    if (errorAlert) {
                        errorAlert.innerHTML = '<i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i> ' + (err.message || 'Terjadi kesalahan saat memproses pesanan.');
                        errorAlert.classList.remove('d-none');
                    } else {
                        alert(err.message || 'Terjadi kesalahan saat memproses pesanan.');
                    }
                    if (confirmBtn) {
                        confirmBtn.disabled = false;
                        confirmBtn.innerHTML = '<i class="bi bi-bag-check me-1" aria-hidden="true"></i> Pesan';
                    }
                }
            });
        }
    });
</script>
@endpush