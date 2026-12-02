@extends('layout/dashboard')

@section('title', __('Profile Marketplace'))

@push('styles')
<style>
   @media (min-width: 1200px) {
      .sticky-sidebar-container {
         align-self: stretch;
      }
      .sticky-store-card {
         position: -webkit-sticky;
         position: sticky;
         top: 80px;
         z-index: 10;
         max-height: calc(100vh - 95px);
         overflow-y: auto;
         scrollbar-width: thin;
      }
   }
</style>
@endpush

@section('content')
   <div class="container text-start pt-3">
      <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
         <div>
            <p class="text-uppercase text-primary fw-semibold small mb-1">{{ __('Dashboard Marketplace') }}</p>
            <h1 class="h2 fw-bold mb-1">{{ __('Profile Marketplace') }}</h1>
            <p class="text-muted mb-0">{{ __('Manage your store identity and sales activity.') }}</p>
         </div>
      </div>

      @if(session('success'))
         <div class="alert alert-success" role="alert">{{ session('success') }}</div>
      @endif

      <div class="row g-4">
         <div class="col-12 col-xl-4 sticky-sidebar-container">
            <section class="card border-0 shadow-sm sticky-store-card">
               <div class="card-body p-4">
                  <div class="col-4">
                     <div class="mt-3">
                        <img src="{{ $marketplace?->logo ? asset('storage/' . $marketplace->logo) : asset('img/balnkLogo.png') }}"
                             class="img-thumbnail"
                             alt="Logo Marketplace"
                             id="marketplaceLogoPreview"
                             style="width: 100%; height: auto; object-fit: cover; border-radius: 8px;"
                             onerror="this.src='{{ asset('img/blankPhotoProfile.png') }}'">
                     </div>

                     <div class="mb-3 mt-5 d-grid">
                        <label class="btn btn-outline-primary mb-0" for="logo">{{ __('Upload Logo') }}</label>
                        <input type="file" id="logo" name="logo" form="marketplaceCreateForm" class="d-none @error('logo') is-invalid @enderror" accept="image/jpeg,image/png,image/webp">
                        @error('logo')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        <div class="form-text text-center">{{ __('Format JPG, PNG, atau WEBP, maksimal 2 MB.') }}</div>
                     </div>
                  </div>
                  <h2 class="h4 fw-bold mb-1">{{ $marketplace?->nama ?? 'Marketplace ' . (Auth::user()->nama ?? __('Anda')) }}</h2>
                  <p class="text-muted mb-3">{{ $marketplace?->deskripsi ?: __('Toko pribadi') }}</p>
                     
                   <hr class="my-4">
                   <div class="row text-center">
                      <div class="col-4 border-end"><strong class="d-block h5 mb-1">{{ $products->count() }}</strong><small class="text-muted">{{ __('Product') }}</small></div>
                      <div class="col-4 border-end"><strong class="d-block h5 mb-1">{{ $totalItemsSold ?? 0 }}</strong><small class="text-muted">{{ __('Terjual') }}</small></div>
                      <div class="col-4"><strong class="d-block h5 mb-1">0</strong><small class="text-muted">{{ __('Ulasan') }}</small></div>
                   </div>

                   {{-- Saldo Toko / Escrow Release --}}
                   <div class="p-3 bg-light rounded mt-3 text-start border">
                      <div class="d-flex justify-content-between align-items-center">
                         <div>
                            <small class="text-muted d-block fw-semibold">{{ __('Saldo Toko (Penjualan Selesai)') }}</small>
                            <strong class="h5 mb-0 text-success">Rp{{ number_format($marketplace?->saldo ?? 0, 0, ',', '.') }}</strong>
                         </div>
                         <span class="badge bg-success-subtle text-success border border-success-subtle small px-2 py-1">
                            <i class="bi bi-shield-check me-1"></i> {{ __('Rekening Escrow') }}
                         </span>
                      </div>
                   </div> 

                   {{-- Metode Pembayaran Aktif Toko --}}
                   <div class="p-3 bg-light rounded mt-3 text-start border">
                      <div class="d-flex justify-content-between align-items-center mb-2">
                         <small class="text-muted fw-semibold"><i class="bi bi-credit-card me-1"></i> {{ __('Metode Pembayaran Toko') }}</small>
                         <span class="badge bg-primary text-white" style="font-size: 0.7rem;">{{ __('Otomatis Produk') }}</span>
                      </div>
                      <div class="d-flex flex-wrap gap-1">
                         @forelse($marketplace?->payment_methods ?? ['Transfer Bank', 'QRIS', 'COD'] as $pmBadge)
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle small px-2 py-1">{{ $pmBadge }}</span>
                         @empty
                            <span class="text-muted small">{{ __('Belum diatur') }}</span>
                         @endforelse
                      </div>
                      <small class="text-muted d-block mt-2" style="font-size: 0.75rem;">{{ __('Semua produk di toko ini otomatis mengikuti metode ini.') }}</small>
                   </div> 
               </div>
            </section>
         </div>

         <div class="col-12 col-xl-8">
            <section class="card border-0 shadow-sm mb-4">
               <div class="card-body p-4">
                  <div class="d-flex justify-content-between align-items-center mb-4">
                     <div>
                        <h2 class="h5 fw-bold mb-1">{{ $marketplace ? __('Informasi Marketplace') : __('Buat Marketplace') }}</h2>
                        <p class="text-muted small mb-0">{{ $marketplace ? __('Perbarui informasi marketplace Anda.') : __('Informasi ini akan tampil sebagai profil marketplace Anda.') }}</p>
                     </div>
                     <span class="text-muted small">{{ __('Profil publik') }}</span>
                  </div>

                  <form id="marketplaceCreateForm" class="row g-3" action="{{ $marketplace ? route('marketplace.update', $marketplace) : route('marketplace.store') }}" method="POST" enctype="multipart/form-data">
                     @csrf
                     @if($marketplace)
                        @method('PUT')
                     @endif
                     <div class="col-md-6">
                           <label class="form-label fw-semibold" for="storeName">{{ __('Nama toko') }}</label>
                           <input type="text" class="form-control @error('nama') is-invalid @enderror" id="storeName" name="nama" value="{{ old('nama', $marketplace->nama ?? 'Marketplace ' . (Auth::user()->nama ?? __('Anda'))) }}" placeholder="{{ __('Contoh: Airsoft Gear Store') }}" required>
                           @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                           <label class="form-label fw-semibold" for="ownerName">{{ __('Pemilik') }}</label>
                           <input type="text" class="form-control" id="ownerName" value="{{ Auth::user()->nama ?? '' }}" readonly>
                        </div>
                        <div class="col-md-6">
                           <label class="form-label fw-semibold" for="email">Email</label>
                           <input type="email" class="form-control" id="email" value="{{ Auth::user()->email ?? '' }}" readonly>
                        </div>
                        <div class="col-md-6">
                           <label class="form-label fw-semibold">{{ __('Status marketplace') }}</label>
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
                        <div class="col-12">
                           <label class="form-label fw-semibold" for="description">{{ __('Deskripsi toko') }}</label>
                           <textarea class="form-control @error('deskripsi') is-invalid @enderror" id="description" name="deskripsi" rows="3" maxlength="1000" placeholder="{{ __('Ceritakan produk yang Anda jual') }}">{{ old('deskripsi', $marketplace->deskripsi ?? '') }}</textarea>
                           @error('deskripsi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-4">
                           <label class="form-label fw-semibold" for="phone">{{ __('WhatsApp Number') }}</label>
                           <input type="tel" class="form-control" id="phone" value="{{ Auth::user()->phone ?? '-' }}" readonly>
                           <div class="form-text">{{ __('Diambil dari profil akun.') }}</div>
                        </div>
                        <div class="col-md-8">
                           <label class="form-label fw-semibold" for="alamat">{{ __('Alamat Toko / Penjual') }}</label>
                           <textarea class="form-control @error('alamat') is-invalid @enderror" id="alamat" name="alamat" rows="2" placeholder="{{ __('Masukkan alamat lengkap toko atau penjual') }}">{{ old('alamat', Auth::user()->alamat ?? '') }}</textarea>
                           @error('alamat')<div class="invalid-feedback">{{ $message }}</div>@enderror
                           <div class="form-text">{{ __('Alamat operasional toko (tersimpan ke profil pengguna).') }}</div>
                        </div>

                        <div class="col-12 mt-3">
                           <fieldset class="border rounded p-3 bg-light">
                              <legend class="float-none w-auto px-2 fs-6 fw-semibold text-primary mb-1">
                                 <i class="bi bi-credit-card-2-front me-1"></i> {{ __('Metode Pembayaran yang Diterima Toko') }}
                              </legend>
                              <p class="text-muted small mb-3">
                                 {!! __('Pilih metode pembayaran yang diterima toko ini. <strong>Semua produk</strong> yang Anda daftarkan di marketplace ini akan secara otomatis hanya bisa dibayar sesuai metode yang Anda centang di bawah ini.') !!}
                              </p>
                              <div class="row g-2">
                                 @php
                                    $currentPm = old('payment_methods', $marketplace->payment_methods ?? ['Transfer Bank', 'QRIS', 'COD']);
                                    if (is_string($currentPm)) {
                                       $currentPm = json_decode($currentPm, true) ?: ['Transfer Bank', 'QRIS', 'COD'];
                                    }
                                    $availableMethods = [
                                       'Transfer Bank' => __('Transfer manual rekening bank resmi (BCA, Mandiri, BNI, BRI)'),
                                       'QRIS' => __('QRIS instan via Midtrans (GoPay, OVO, ShopeePay, BCA, dll)'),
                                       'COD' => __('Cash On Delivery / Bayar tunai di tempat saat ambil barang langsung'),
                                       'DANA' => __('E-Wallet DANA'),
                                       'GoPay' => __('E-Wallet GoPay'),
                                    ];
                                 @endphp
                                 @foreach ($availableMethods as $methodKey => $methodDesc)
                                    <div class="col-12 col-md-6">
                                       <div class="form-check p-2 bg-white border rounded h-100">
                                          <input class="form-check-input ms-1 me-2" type="checkbox" name="payment_methods[]" value="{{ $methodKey }}" id="pm_{{ \Illuminate\Support\Str::slug($methodKey) }}" @checked(in_array($methodKey, $currentPm, true))>
                                          <label class="form-check-label fw-semibold small d-block" for="pm_{{ \Illuminate\Support\Str::slug($methodKey) }}">
                                             {{ $methodKey }}
                                             <small class="text-muted fw-normal d-block" style="font-size: 0.78rem;">{{ $methodDesc }}</small>
                                          </label>
                                       </div>
                                    </div>
                                 @endforeach
                              </div>
                              @error('payment_methods')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                              @error('payment_methods.*')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                           </fieldset>
                        </div>

                        <div class="col-12 mt-3">
                           @php
                              $shippingCfg = \App\Services\ShippingCalculator::resolveMarketplaceConfig($marketplace);
                              $defaultRates = \App\Services\ShippingCalculator::defaultRates();
                              $activeShipMethods = old('shipping_methods', $shippingCfg['methods']);
                              $activeShipRates = old('shipping_rates', $shippingCfg['rates']);
                              $shipMethodMeta = [
                                 \App\Services\ShippingCalculator::METHOD_COD => [
                                    'label' => __('Ambil di Lokasi (COD)'),
                                    'desc' => __('Pembeli mengambil langsung di lokasi toko (Rp 0). Memerlukan metode bayar COD aktif.'),
                                    'has_rates' => false,
                                 ],
                                 \App\Services\ShippingCalculator::METHOD_REGULAR => [
                                    'label' => __('Kurir Reguler'),
                                    'desc' => __('Pengiriman darat standar antar kota / provinsi.'),
                                    'has_rates' => true,
                                 ],
                                 \App\Services\ShippingCalculator::METHOD_EXPRESS => [
                                    'label' => __('Kurir Express / Kargo Taktikal'),
                                    'desc' => __('Pengiriman cepat atau kargo darat aman untuk unit airsoft.'),
                                    'has_rates' => true,
                                 ],
                              ];
                           @endphp
                           <fieldset class="border rounded p-3 bg-light">
                              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                 <legend class="float-none w-auto px-2 fs-6 fw-semibold text-primary mb-0">
                                    <i class="bi bi-truck me-1"></i> {{ __('Metode & Tarif Pengiriman Toko') }}
                                 </legend>
                                 <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" id="btnResetShippingDefaults" style="font-size: 0.78rem;">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>{{ __('Reset ke Tarif Standar') }}
                                 </button>
                              </div>
                              <p class="text-muted small mb-3">
                                 {{ __('Sistem otomatis mengisi tarif standar berbasis zona kota/provinsi. Anda dapat mengaktifkan/menonaktifkan kurir dan menyesuaikan tarif (Rp 0 – Rp 500.000).') }}
                              </p>

                              <div class="d-flex flex-column gap-2">
                                 @foreach ($shipMethodMeta as $mKey => $meta)
                                    @php $mSlug = \Illuminate\Support\Str::slug($mKey, '_'); @endphp
                                    <div class="bg-white border rounded p-3">
                                       <div class="form-check">
                                          <input class="form-check-input" type="checkbox" name="shipping_methods[]" value="{{ $mKey }}" id="ship_{{ $mSlug }}" @checked(in_array($mKey, $activeShipMethods, true))>
                                          <label class="form-check-label fw-semibold small d-block" for="ship_{{ $mSlug }}">
                                             {{ $meta['label'] }}
                                             <small class="text-muted fw-normal d-block" style="font-size: 0.78rem;">{{ $meta['desc'] }}</small>
                                          </label>
                                       </div>

                                       @if ($meta['has_rates'])
                                          <div class="row g-2 mt-2 pt-2 border-top">
                                             <div class="col-12 col-sm-4">
                                                <label class="form-label small text-muted mb-1" for="rate_{{ $mSlug }}_same_city">{{ __('Dalam Kota') }}</label>
                                                <div class="input-group input-group-sm">
                                                   <span class="input-group-text">Rp</span>
                                                   <input type="number" class="form-control shipping-rate-input" id="rate_{{ $mSlug }}_same_city"
                                                          name="shipping_rates[{{ $mKey }}][same_city]"
                                                          value="{{ $activeShipRates[$mKey]['same_city'] ?? $defaultRates[$mKey]['same_city'] }}"
                                                          data-default="{{ $defaultRates[$mKey]['same_city'] }}"
                                                          min="0" max="500000" step="1000">
                                                </div>
                                             </div>
                                             <div class="col-12 col-sm-4">
                                                <label class="form-label small text-muted mb-1" for="rate_{{ $mSlug }}_same_province">{{ __('Satu Provinsi') }}</label>
                                                <div class="input-group input-group-sm">
                                                   <span class="input-group-text">Rp</span>
                                                   <input type="number" class="form-control shipping-rate-input" id="rate_{{ $mSlug }}_same_province"
                                                          name="shipping_rates[{{ $mKey }}][same_province]"
                                                          value="{{ $activeShipRates[$mKey]['same_province'] ?? $defaultRates[$mKey]['same_province'] }}"
                                                          data-default="{{ $defaultRates[$mKey]['same_province'] }}"
                                                          min="0" max="500000" step="1000">
                                                </div>
                                             </div>
                                             <div class="col-12 col-sm-4">
                                                <label class="form-label small text-muted mb-1" for="rate_{{ $mSlug }}_inter_province">{{ __('Antar Provinsi') }}</label>
                                                <div class="input-group input-group-sm">
                                                   <span class="input-group-text">Rp</span>
                                                   <input type="number" class="form-control shipping-rate-input" id="rate_{{ $mSlug }}_inter_province"
                                                          name="shipping_rates[{{ $mKey }}][inter_province]"
                                                          value="{{ $activeShipRates[$mKey]['inter_province'] ?? $defaultRates[$mKey]['inter_province'] }}"
                                                          data-default="{{ $defaultRates[$mKey]['inter_province'] }}"
                                                          min="0" max="500000" step="1000">
                                                </div>
                                             </div>
                                          </div>
                                       @endif
                                    </div>
                                 @endforeach
                              </div>
                              @error('shipping_methods')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                              @error('shipping_rates.*.*')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                           </fieldset>
                        </div>
                     <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1" aria-hidden="true"></i>{{ $marketplace ? __('Simpan Perubahan') : __('Buat Marketplace') }}</button>
                     </div>
                  </form>
               </div>
            </section>

            <section class="card border-0 shadow-sm">
               <div class="card-body p-4">
                  <div class="d-flex justify-content-between align-items-center mb-3">
                     <div>
                        <h2 class="h5 fw-bold mb-1">{{ __('Your Products') }}</h2>
                        <p class="text-muted small mb-0">{{ __('List of products displayed in the marketplace.') }}</p>
                     </div>
                     <a href="{{ route('product.create') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>{{ __('Tambah Produk') }}</a>
                  </div>
                  <div class="row g-3">
                     @forelse ($products as $product)
                        <div class="col-6 col-md-4">
                           <div class="border rounded overflow-hidden h-100">
                              <div class="product-image-frame rounded-0">
                                 @if ($product->gambar)
                                    <img src="{{ asset('storage/' . $product->gambar) }}" alt="{{ $product->nama }}" class="img-fluid w-100 h-100" style="object-fit: contain;">
                                 @else
                                    <img src="{{ asset('img/balnkLogo.png') }}" alt="{{ $product->nama }}" class="img-fluid w-100 h-100" style="object-fit: contain;">
                                 @endif
                              </div>
                              <div class="p-3">
                                 <strong class="d-block text-truncate" title="{{ $product->nama }}">{{ $product->nama }}</strong>
                                 <small class="text-muted d-block">Rp{{ number_format($product->harga, 0, ',', '.') }}</small>
                                 <small class="text-muted d-block text-truncate">{{ $product->marketplace?->nama ?? __('Tanpa marketplace') }}</small>
                                 <div class="d-flex gap-2 mt-2">
                                    <a href="{{ route('product.edit', $product) }}" class="btn btn-outline-primary btn-sm">{{ __('Edit') }}</a>
                                    <form method="POST" action="{{ route('product.destroy', $product) }}" onsubmit="return confirm('{{ __('Hapus produk ini?') }}');">
                                       @csrf
                                       @method('DELETE')
                                       <button type="submit" class="btn btn-outline-danger btn-sm">{{ __('Hapus') }}</button>
                                    </form>
                                 </div>
                              </div>
                           </div>
                        </div>
                     @empty
                        <div class="col-12"><p class="text-muted mb-0">{{ __('Belum ada produk. Tambahkan produk pertama Anda.') }}</p></div>
                     @endforelse
                  </div>
               </div>
            </section>
         </div>
      </div>

   <div class="mt-5">
      <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
         <div>
            <p class="text-uppercase text-primary fw-semibold small mb-1">{{ __('Penjualan Toko') }}</p>
            <h2 class="h3 fw-bold mb-1">{{ __('Produk Terjual & Pesanan Masuk') }}</h2>
            <p class="text-muted mb-0">{{ __('Pantau produk yang laku terjual, proses pesanan pembeli, dan kelola status pengiriman.') }}</p>
         </div>
         <div class="d-flex flex-wrap gap-2 align-items-center">
            <a href="{{ route('marketplace.orders') }}" class="btn btn-outline-primary btn-sm">
               <i class="bi bi-box-seam me-1"></i> {{ __('Buka Halaman Khusus Pesanan') }}
            </a>
            <span class="badge bg-primary px-3 py-2 fs-6 fw-normal">{{ $orders->count() }} {{ __('Total Pesanan') }}</span>
            @if($pendingOrdersCount > 0)
               <span class="badge bg-warning text-dark px-3 py-2 fs-6 fw-normal">{{ $pendingOrdersCount }} {{ __('Menunggu Diproses') }}</span>
            @endif
         </div>
      </div>

      {{-- STATISTIK PENJUALAN --}}
      <div class="row g-3 mb-4">
         <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm h-100">
               <div class="card-body p-4">
                  <div class="d-flex justify-content-between align-items-start mb-2">
                     <small class="text-muted fw-semibold">{{ __('Total Products Sold') }}</small>
                     <span class="badge bg-primary-subtle text-primary p-2 rounded-circle"><i class="bi bi-box-seam fs-5"></i></span>
                  </div>
                  <div class="d-flex align-items-baseline gap-2">
                     <strong class="display-6 fw-bold text-dark">{{ $totalItemsSold ?? 0 }}</strong>
                     <span class="text-muted">{{ __('unit') }}</span>
                  </div>
                  <p class="text-muted small mb-0 mt-2">{{ __('Dari :count macam produk yang berhasil terjual.', ['count' => $soldProducts->count()]) }}</p>
               </div>
            </div>
         </div>
         <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm h-100">
               <div class="card-body p-4">
                  <div class="d-flex justify-content-between align-items-start mb-2">
                     <small class="text-muted fw-semibold">{{ __('Waiting to be processed') }}</small>
                     <span class="badge bg-warning-subtle text-warning p-2 rounded-circle"><i class="bi bi-hourglass-split fs-5"></i></span>
                  </div>
                  <div class="d-flex align-items-baseline gap-2">
                     <strong class="display-6 fw-bold text-warning">{{ $pendingOrdersCount ?? 0 }}</strong>
                     <span class="text-muted">{{ __('pesanan') }}</span>
                  </div>
                  <p class="text-muted small mb-0 mt-2">{{ __('Pesanan baru yang perlu Anda konfirmasi dan proses.') }}</p>
               </div>
            </div>
         </div>
         <div class="col-12 col-md-4">
            <div class="card border-0 shadow-sm h-100">
               <div class="card-body p-4">
                  <div class="d-flex justify-content-between align-items-start mb-2">
                     <small class="text-muted fw-semibold">{{ __('Completed Orders') }}</small>
                     <span class="badge bg-success-subtle text-success p-2 rounded-circle"><i class="bi bi-check2-circle fs-5"></i></span>
                  </div>
                  <div class="d-flex align-items-baseline gap-2">
                     <strong class="display-6 fw-bold text-success">{{ $completedOrdersCount ?? 0 }}</strong>
                     <span class="text-muted">{{ __('pesanan') }}</span>
                  </div>
                  <p class="text-muted small mb-0 mt-2">{{ __('Pesanan yang telah tuntas diterima oleh pembeli.') }}</p>
               </div>
            </div>
         </div>
      </div>

      <div class="row g-4">
         {{-- KOLOM KIRI: DAFTAR PESANAN MASUK (CARD DAFTAR PESANAN) --}}
         <div class="col-12 col-xl-8">
            <section class="card border-0 shadow-sm h-100">
               <div class="card-body p-4">
                  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                     <div>
                        <h3 class="h5 fw-bold mb-1">{{ __('Order List') }}</h3>
                        <p class="text-muted small mb-0">{{ __('Rincian pesanan pembeli untuk produk di marketplace Anda.') }}</p>
                     </div>
                     <div class="btn-group btn-group-sm" role="group" id="orderFilterGroup">
                        <button type="button" class="btn btn-outline-primary active" data-filter="all">{{ __('Semua') }} ({{ $orders->count() }})</button>
                        <button type="button" class="btn btn-outline-primary" data-filter="menunggu diproses">{{ __('Diproses') }} ({{ $pendingOrdersCount }})</button>
                        <button type="button" class="btn btn-outline-primary" data-filter="selesai">{{ __('Selesai') }} ({{ $completedOrdersCount }})</button>
                     </div>
                  </div>

                  <div class="d-flex flex-column gap-3" id="ordersListContainer">
                     @forelse ($orders as $order)
                        @php
                           $statusClass = match (strtolower(trim($order->status ?? ''))) {
                              'selesai', 'success' => 'bg-success',
                              'menunggu diproses', 'diproses', 'proses', 'pending' => 'bg-warning text-dark',
                              'siap diambil', 'dikirim' => 'bg-info text-dark',
                              'dibatalkan', 'batal' => 'bg-danger',
                              default => 'bg-secondary',
                           };

                           $pImg = $order->gambar_produk ?? $order->product?->gambar;
                           $imgSrc = $pImg
                              ? (str_starts_with($pImg, 'http') ? $pImg : asset('storage/' . $pImg))
                              : asset('img/balnkLogo.png');

                           $buyerPhoneClean = preg_replace('/[^0-9]/', '', $order->no_wa_pembeli ?? '');
                           if ($buyerPhoneClean && str_starts_with($buyerPhoneClean, '0')) {
                              $buyerPhoneClean = '62' . substr($buyerPhoneClean, 1);
                           }
                        @endphp
                        <article class="border rounded p-3 order-card" data-status="{{ strtolower(trim($order->status ?? '')) }}">
                           <div class="row g-3 align-items-center">
                              <div class="col-4 col-sm-3 col-md-2">
                                 <div class="product-image-frame rounded border bg-light text-muted small text-center overflow-hidden" style="aspect-ratio: 1/1; max-height: 100px;">
                                    <img src="{{ $imgSrc }}" alt="{{ $order->nama_produk }}" class="w-100 h-100 object-fit-cover" onerror="this.onerror=null; this.src='{{ asset('img/balnkLogo.png') }}';">
                                 </div>
                              </div>
                              <div class="col-8 col-sm-9 col-md-10">
                                 <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                       <strong class="d-block text-truncate" style="max-width: 280px;" title="{{ $order->nama_produk }}">
                                          @if($order->product)
                                             <a href="{{ route('isiMarketplace', $order->product->id) }}" class="text-decoration-none text-dark">{{ $order->nama_produk }}</a>
                                          @else
                                             {{ $order->nama_produk }}
                                          @endif
                                       </strong>
                                       <small class="text-muted">{{ $order->order_code }} &bull; {{ $order->created_at?->translatedFormat('d F Y, H:i') ?? date('d F Y') }}</small>
                                    </div>
                                    <span class="badge {{ $statusClass }} align-self-start">{{ $order->status }}</span>
                                 </div>

                                 <div class="row g-2 small mb-2">
                                    <div class="col-12 col-md-4">
                                       <span class="text-muted d-block">{{ __('Pembeli') }}</span>
                                       <strong>{{ $order->nama_pembeli }}</strong>
                                       @if($buyerPhoneClean)
                                          <a href="https://wa.me/{{ $buyerPhoneClean }}?text={{ urlencode('Halo ' . $order->nama_pembeli . ', terkait pesanan ' . $order->order_code . ' (' . $order->nama_produk . ') di marketplace...') }}" target="_blank" class="d-block text-success text-decoration-none" title="{{ __('Hubungi pembeli via WhatsApp') }}">
                                             <i class="bi bi-whatsapp me-1"></i>{{ $order->no_wa_pembeli }}
                                          </a>
                                       @else
                                          <span class="text-muted d-block">{{ $order->no_wa_pembeli }}</span>
                                       @endif
                                       @if($order->user?->alamat)
                                          <div class="text-muted mt-1" style="font-size: 0.8rem;" title="{{ __('Alamat Pengiriman Pembeli') }}">
                                             <i class="bi bi-geo-alt-fill text-danger me-1"></i>{{ $order->user->alamat }}
                                          </div>
                                       @endif
                                    </div>
                                    <div class="col-6 col-md-2">
                                       <span class="text-muted d-block">{{ __('Jumlah') }}</span>
                                       <strong>{{ $order->jumlah }} {{ __('unit') }}</strong>
                                    </div>
                                    <div class="col-6 col-md-3">
                                       <span class="text-muted d-block">{{ __('Harga Satuan') }}</span>
                                       <span>Rp {{ number_format($order->harga_satuan, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="col-12 col-md-3">
                                       <span class="text-muted d-block">{{ __('Total Tagihan') }}</span>
                                       <strong class="text-success fs-6">Rp {{ number_format($order->total_harga, 0, ',', '.') }}</strong>
                                    </div>
                                 </div>

                                 @if($order->nomor_resi || $order->catatan_penjual || $order->nama_kurir || $order->estimasi_pengiriman)
                                    <div class="p-2 mb-2 rounded bg-light border border-info-subtle small">
                                       <div class="d-flex align-items-center justify-content-between flex-wrap gap-1">
                                          <span class="text-primary fw-semibold"><i class="bi bi-info-circle-fill me-1"></i> {{ __('Info Pengiriman:') }}</span>
                                          @if($order->nama_kurir)<span class="badge bg-secondary-subtle text-secondary">{{ $order->nama_kurir }}</span>@endif
                                       </div>
                                       @if($order->nomor_resi)
                                          <div class="font-monospace mt-1">
                                             <strong>{{ __('No. Resi:') }}</strong> <span class="text-dark bg-white px-2 py-0 border rounded">{{ $order->nomor_resi }}</span>
                                          </div>
                                       @endif
                                       @if($order->estimasi_pengiriman)
                                          <div class="text-muted mt-1"><i class="bi bi-clock me-1"></i> {{ __('Estimasi:') }} {{ $order->estimasi_pengiriman }}</div>
                                       @endif
                                       @if($order->catatan_penjual)
                                          <div class="fst-italic text-secondary mt-1">"{{ $order->catatan_penjual }}"</div>
                                       @endif
                                    </div>
                                 @endif

                                 <div class="d-flex flex-wrap justify-content-between align-items-center pt-2 border-top gap-2">
                                    <div class="small text-muted">
                                       <span class="me-3">
                                          <i class="fas fa-truck text-primary me-1"></i>
                                          <strong>{{ $order->metode_pengiriman ?: __('Ambil Sendiri') }}</strong>
                                       </span>
                                       <span>
                                          <i class="bi bi-credit-card text-secondary me-1"></i>
                                          {{ $order->metode_pembayaran ?: 'Transfer Bank' }}
                                       </span>
                                    </div>

                                    {{-- AKSI STATUS PESANAN UNTUK PENJUAL --}}
                                    <div class="d-flex align-items-center gap-2">
                                       <a href="{{ route('marketplace.orders', ['search' => $order->order_code]) }}" class="btn btn-outline-primary btn-sm">
                                          <i class="bi bi-pencil-square me-1"></i> {{ __('Beri Info') }}
                                       </a>
                                       @if(!in_array(strtolower(trim($order->status)), ['selesai', 'success']))
                                          <form method="POST" action="{{ route('marketplace.order.status', $order->id) }}" class="d-inline">
                                             @csrf
                                             @method('PATCH')
                                             <input type="hidden" name="status" value="Selesai">
                                             <button type="submit" class="btn btn-success btn-sm d-flex align-items-center gap-1" onclick="return confirm('{{ __('Tandai pesanan :code sebagai Selesai?', ['code' => $order->order_code]) }}');">
                                                <i class="bi bi-check2-circle"></i> {{ __('Selesaikan Pesanan') }}
                                             </button>
                                          </form>
                                       @else
                                          <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 small">
                                             <i class="bi bi-check-circle-fill me-1"></i>{{ __('Pesanan Selesai') }}
                                          </span>
                                       @endif
                                    </div>
                                 </div>
                              </div>
                           </div>
                        </article>
                     @empty
                        <div class="text-center text-muted border rounded p-4">
                           <i class="bi bi-inbox fs-1 text-secondary d-block mb-2"></i>
                           <p class="mb-1 fw-semibold">{{ __('Belum ada pesanan masuk.') }}</p>
                           <small class="text-muted">{{ __('Ketika pembeli memesan produk toko Anda, transaksi akan otomatis tampil di sini.') }}</small>
                        </div>
                     @endforelse
                  </div>
               </div>
            </section>
         </div>

         {{-- KOLOM KANAN: RINGKASAN PRODUK APA SAJA YANG TERJUAL & METODE PEMENUHAN --}}
         <div class="col-12 col-xl-4 d-flex flex-column gap-4">
            {{-- PRODUK APA SAJA YANG TERJUAL --}}
            <section class="card border-0 shadow-sm">
               <div class="card-body p-4">
                  <div class="d-flex justify-content-between align-items-center mb-3">
                     <div>
                        <h3 class="h5 fw-bold mb-1">{{ __('Produk yang Terjual') }}</h3>
                        <p class="text-muted small mb-0">{{ __('Rincian produk toko yang telah dibeli.') }}</p>
                     </div>
                     <span class="badge bg-primary-subtle text-primary">{{ $soldProducts->count() }} {{ __('Product') }}</span>
                  </div>

                  <div class="d-flex flex-column gap-3">
                     @forelse ($soldProducts as $sp)
                        @php
                           $spImg = $sp->gambar;
                           $spImgSrc = $spImg
                              ? (str_starts_with($spImg, 'http') ? $spImg : asset('storage/' . $spImg))
                              : asset('img/balnkLogo.png');
                        @endphp
                        <div class="d-flex align-items-center gap-3 p-2 rounded border bg-light">
                           <div class="rounded border overflow-hidden bg-white flex-shrink-0" style="width: 52px; height: 52px;">
                              <img src="{{ $spImgSrc }}" alt="{{ $sp->nama }}" class="w-100 h-100 object-fit-cover" onerror="this.onerror=null; this.src='{{ asset('img/balnkLogo.png') }}';">
                           </div>
                           <div class="flex-grow-1 min-w-0">
                              <strong class="d-block text-truncate small text-dark" title="{{ $sp->nama }}">
                                 @if($sp->id)
                                    <a href="{{ route('isiMarketplace', $sp->id) }}" class="text-decoration-none text-dark">{{ $sp->nama }}</a>
                                 @else
                                    {{ $sp->nama }}
                                 @endif
                              </strong>
                              <div class="d-flex justify-content-between align-items-center mt-1">
                                 <span class="badge bg-primary text-white small">{{ $sp->total_qty }} {{ __('unit terjual') }}</span>
                                 <span class="text-success small fw-semibold">Rp {{ number_format($sp->total_revenue, 0, ',', '.') }}</span>
                              </div>
                              @if($sp->product)
                                 <small class="text-muted d-block mt-1" style="font-size: 0.75rem;">{{ __('Sisa stok:') }} {{ $sp->product->stok }} {{ __('unit') }}</small>
                              @endif
                           </div>
                        </div>
                     @empty
                        <div class="text-center text-muted py-4 small">
                           <i class="bi bi-box-seam fs-3 text-secondary d-block mb-2"></i>
                           {{ __('Belum ada produk yang terjual saat ini.') }}
                        </div>
                     @endforelse
                  </div>
               </div>
            </section>

            {{-- METODE PEMENUHAN --}}
            @php $fulfillmentCfg = \App\Services\ShippingCalculator::resolveMarketplaceConfig($marketplace); @endphp
            <section class="card border-0 shadow-sm">
               <div class="card-body p-4">
                  <h3 class="h5 fw-bold mb-1">{{ __('Metode Pemenuhan') }}</h3>
                  <p class="text-muted small mb-3">{{ __('Pilihan pengiriman yang didukung toko Anda.') }}</p>

                  @foreach ($fulfillmentCfg['methods'] as $activeMethod)
                     @php $isCodMethod = $activeMethod === \App\Services\ShippingCalculator::METHOD_COD; @endphp
                     <div class="border rounded p-3 mb-2 bg-light">
                        <div class="d-flex align-items-start gap-3">
                           <span class="rounded-circle {{ $isCodMethod ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary' }} p-2 fs-5">
                              <i class="fas {{ $isCodMethod ? 'fa-store' : 'fa-truck' }}"></i>
                           </span>
                           <div class="flex-grow-1">
                              <strong class="d-block small">{{ __($activeMethod) }}</strong>
                              @if ($isCodMethod)
                                 <small class="text-muted">{{ __('Pembeli mengambil pesanan secara langsung di lokasi fisik toko penjual.') }} ({{ __('Gratis') }})</small>
                              @else
                                 @php $mRates = $fulfillmentCfg['rates'][$activeMethod] ?? []; @endphp
                                 <small class="text-muted d-block">
                                    {{ __('Dalam Kota') }}: <strong>Rp{{ number_format($mRates['same_city'] ?? 0, 0, ',', '.') }}</strong> &bull;
                                    {{ __('Satu Provinsi') }}: <strong>Rp{{ number_format($mRates['same_province'] ?? 0, 0, ',', '.') }}</strong> &bull;
                                    {{ __('Antar Provinsi') }}: <strong>Rp{{ number_format($mRates['inter_province'] ?? 0, 0, ',', '.') }}</strong>
                                 </small>
                              @endif
                           </div>
                        </div>
                     </div>
                  @endforeach
               </div>
            </section>
         </div>
      </div>
   </div>
   </div>

   @push('scripts')
   <script>
      document.addEventListener('DOMContentLoaded', function() {
         const resetShipBtn = document.getElementById('btnResetShippingDefaults');
         if (resetShipBtn) {
            resetShipBtn.addEventListener('click', function() {
               document.querySelectorAll('.shipping-rate-input').forEach(input => {
                  if (input.dataset.default !== undefined) {
                     input.value = input.dataset.default;
                  }
               });
            });
         }

         const filterBtns = document.querySelectorAll('#orderFilterGroup [data-filter]');
         const orderCards = document.querySelectorAll('.order-card');

         filterBtns.forEach(btn => {
            btn.addEventListener('click', function() {
               filterBtns.forEach(b => b.classList.remove('active'));
               this.classList.add('active');

               const filter = this.getAttribute('data-filter');

               orderCards.forEach(card => {
                  const status = card.getAttribute('data-status');
                  if (filter === 'all') {
                     card.classList.remove('d-none');
                  } else if (filter === 'menunggu diproses') {
                     if (['menunggu diproses', 'diproses', 'proses', 'pending'].includes(status)) {
                        card.classList.remove('d-none');
                     } else {
                        card.classList.add('d-none');
                     }
                  } else if (filter === 'selesai') {
                     if (['selesai', 'success'].includes(status)) {
                        card.classList.remove('d-none');
                     } else {
                        card.classList.add('d-none');
                     }
                  }
               });
            });
         });
      });
   </script>
   @endpush
@endsection
