@extends('layout/dashboard')

@section('title', __('Pesanan Saya - Riwayat Pembelian & Pelacakan'))

@push('styles')
<style>
   .buyer-order-card {
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
   }
   .buyer-order-card:hover {
      box-shadow: 0 4px 14px rgba(0,0,0,0.06);
   }
   /* Stabilisasi Modal agar tidak bergetar / flickering saat cursor mendekat */
   .modal-dialog {
      -webkit-transform: translateZ(0);
      transform: translateZ(0);
      backface-visibility: hidden;
      perspective: 1000px;
   }
   .modal-content {
      backface-visibility: hidden;
   }
   .seller-info-callout {
      background-color: #f0f7ff;
      border: 1px dashed #99c2ff;
      border-radius: 8px;
   }
   .progress-tracker {
      display: flex;
      justify-content: space-between;
      position: relative;
      margin: 1.5rem 0 1rem 0;
   }
   .progress-tracker::before {
      content: '';
      position: absolute;
      top: 14px;
      left: 20px;
      right: 20px;
      height: 3px;
      background-color: #e9ecef;
      z-index: 1;
   }
   .progress-step {
      position: relative;
      z-index: 2;
      text-align: center;
      flex: 1;
   }
   .progress-dot {
      width: 30px;
      height: 30px;
      border-radius: 50%;
      background-color: #e9ecef;
      color: #6c757d;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 13px;
      margin-bottom: 6px;
      border: 2px solid #fff;
      box-shadow: 0 0 0 2px #e9ecef;
   }
   .progress-step.active .progress-dot {
      background-color: #0d6efd;
      color: #fff;
      box-shadow: 0 0 0 2px #0d6efd;
   }
   .progress-step.completed .progress-dot {
      background-color: #198754;
      color: #fff;
      box-shadow: 0 0 0 2px #198754;
   }
   .progress-label {
      font-size: 0.75rem;
      color: #6c757d;
      font-weight: 500;
      display: block;
   }
   .progress-step.active .progress-label,
   .progress-step.completed .progress-label {
      color: #212529;
      font-weight: 600;
   }
   .copy-btn {
      cursor: pointer;
      border: none;
      background: transparent;
      padding: 0;
   }
</style>
@endpush

@section('content')
<div class="container text-start pt-3 pb-5">
   {{-- Header & Navigasi Cepat --}}
   <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
      <div>
         <p class="text-uppercase text-primary fw-semibold small mb-1">{{ __('Akun Saya') }} &bull; {{ __('Belanja') }}</p>
         <h1 class="h2 fw-bold mb-1">{{ __('Pesanan Saya') }}</h1>
         <p class="text-muted mb-0">{{ __('Lacak proses pemesanan produk, nomor resi dari penjual, dan konfirmasi barang yang telah diterima.') }}</p>
      </div>
   </div>

   {{-- Flash Message --}}
   @if(session('success'))
      <div class="alert alert-success alert-dismissible fade show" role="alert">
         <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
         <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
   @endif

   {{-- RINGKASAN STATISTIK PEMBELI --}}
   <div class="row g-3 mb-4">
      <div class="col-6 col-md-4 col-xl-2">
         <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3">
               <span class="text-muted small fw-semibold d-block mb-1">{{ __('Total Pesanan') }}</span>
               <div class="h4 fw-bold text-dark mb-0">{{ $totalOrders }}</div>
               <small class="text-muted">{{ __('Semua transaksi') }}</small>
            </div>
         </div>
      </div>
      <div class="col-6 col-md-4 col-xl-2">
         <div class="card border-0 shadow-sm h-100 border-start border-warning border-3">
            <div class="card-body p-3">
               <span class="text-muted small fw-semibold d-block mb-1">{{ __('Perlu Diproses') }}</span>
               <div class="h4 fw-bold text-warning mb-0">{{ $pendingOrdersCount }}</div>
               <small class="text-muted">{{ __('Disiapkan penjual') }}</small>
            </div>
         </div>
      </div>
      <div class="col-6 col-md-4 col-xl-2">
         <div class="card border-0 shadow-sm h-100 border-start border-info border-3">
            <div class="card-body p-3">
               <span class="text-muted small fw-semibold d-block mb-1">{{ __('Sedang Dikirim / Siap') }}</span>
               <div class="h4 fw-bold text-info mb-0">{{ $shippingOrdersCount }}</div>
               <small class="text-muted">{{ __('Perjalanan / Siap COD') }}</small>
            </div>
         </div>
      </div>
      <div class="col-6 col-md-4 col-xl-2">
         <div class="card border-0 shadow-sm h-100 border-start border-success border-3">
            <div class="card-body p-3">
               <span class="text-muted small fw-semibold d-block mb-1">{{ __('Pesanan Selesai') }}</span>
               <div class="h4 fw-bold text-success mb-0">{{ $completedOrdersCount }}</div>
               <small class="text-muted">{{ __('Tuntas diterima') }}</small>
            </div>
         </div>
      </div>
      <div class="col-6 col-md-4 col-xl-2">
         <div class="card border-0 shadow-sm h-100 border-start border-danger border-3">
            <div class="card-body p-3">
               <span class="text-muted small fw-semibold d-block mb-1">{{ __('Dibatalkan') }}</span>
               <div class="h4 fw-bold text-danger mb-0">{{ $cancelledOrdersCount }}</div>
               <small class="text-muted">{{ __('Pesanan batal') }}</small>
            </div>
         </div>
      </div>
      <div class="col-6 col-md-4 col-xl-2">
         <div class="card border-0 shadow-sm h-100 bg-light">
            <div class="card-body p-3">
               <span class="text-muted small fw-semibold d-block mb-1">{{ __('Total Belanja') }}</span>
               <div class="h5 fw-bold text-success mb-0">Rp{{ number_format($totalSpent, 0, ',', '.') }}</div>
               <small class="text-muted">{{ __('Pesanan aktif/selesai') }}</small>
            </div>
         </div>
      </div>
   </div>

   {{-- FILTER & PENCARIAN --}}
   <div class="card border-0 shadow-sm mb-4">
      <div class="card-body p-3">
         {{-- Tabs Filter Status --}}
         <div class="d-flex flex-wrap gap-2 pb-3 border-bottom mb-3">
            <a href="{{ route('buyer.orders', array_merge(request()->except('status', 'page'), ['status' => 'all'])) }}"
               class="btn btn-sm {{ ($statusFilter === 'all' || !$statusFilter) ? 'btn-primary' : 'btn-outline-secondary' }}">
               {{ __('Semua') }} ({{ $totalOrders }})
            </a>
            <a href="{{ route('buyer.orders', array_merge(request()->except('status', 'page'), ['status' => 'pending'])) }}"
               class="btn btn-sm {{ in_array($statusFilter, ['pending', 'menunggu diproses']) ? 'btn-warning text-dark' : 'btn-outline-secondary' }}">
               {{ __('Perlu Diproses') }} ({{ $pendingOrdersCount }})
            </a>
            <a href="{{ route('buyer.orders', array_merge(request()->except('status', 'page'), ['status' => 'shipping'])) }}"
               class="btn btn-sm {{ in_array($statusFilter, ['shipping', 'dikirim', 'siap diambil']) ? 'btn-info text-dark' : 'btn-outline-secondary' }}">
               {{ __('Sedang Dikirim / Siap') }} ({{ $shippingOrdersCount }})
            </a>
            <a href="{{ route('buyer.orders', array_merge(request()->except('status', 'page'), ['status' => 'completed'])) }}"
               class="btn btn-sm {{ in_array($statusFilter, ['completed', 'selesai']) ? 'btn-success' : 'btn-outline-secondary' }}">
               {{ __('Selesai') }} ({{ $completedOrdersCount }})
            </a>
            <a href="{{ route('buyer.orders', array_merge(request()->except('status', 'page'), ['status' => 'cancelled'])) }}"
               class="btn btn-sm {{ in_array($statusFilter, ['cancelled', 'dibatalkan']) ? 'btn-danger' : 'btn-outline-secondary' }}">
               {{ __('Dibatalkan') }} ({{ $cancelledOrdersCount }})
            </a>
         </div>

         {{-- Search Form --}}
         <form method="GET" action="{{ route('buyer.orders') }}" class="row g-2 align-items-center">
            @if(request()->filled('status'))
               <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="col-12 col-md-8">
               <div class="input-group input-group-sm">
                  <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                  <input type="text" name="search" class="form-control" placeholder="{{ __('Cari Kode Order, Nama Produk, Nama Toko, atau Nomor Resi...') }}" value="{{ request('search') }}">
               </div>
            </div>
            <div class="col-12 col-md-4 d-flex gap-2">
               <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                  <i class="bi bi-funnel me-1"></i> {{ __('Cari') }}
               </button>
               @if(request()->hasAny(['search', 'status']))
                  <a href="{{ route('buyer.orders') }}" class="btn btn-outline-secondary btn-sm" title="{{ __('Reset Filter') }}">
                     <i class="bi bi-arrow-counterclockwise"></i> {{ __('Reset') }}
                  </a>
               @endif
            </div>
         </form>
      </div>
   </div>

   {{-- DAFTAR PESANAN PEMBELI --}}
   <div class="d-flex flex-column gap-4 mb-4">
      @forelse($purchases as $purchase)
         @php
            $pImg = $purchase->gambar_produk ?? $purchase->product?->gambar;
            $imgSrc = $pImg
               ? (str_starts_with($pImg, 'http') ? $pImg : asset('storage/' . $pImg))
               : asset('img/balnkLogo.png');

            $statusClean = strtolower(trim($purchase->status ?? ''));
            $isCOD = str_contains(strtolower($purchase->metode_pengiriman ?? ''), 'ambil') || str_contains(strtolower($purchase->metode_pengiriman ?? ''), 'cod');

            // Format nomor whatsapp penjual jika ada
            $sellerPhoneClean = preg_replace('/[^0-9]/', '', $purchase->no_wa_penjual ?? ($purchase->seller?->phone ?? ''));
            if ($sellerPhoneClean && str_starts_with($sellerPhoneClean, '0')) {
               $sellerPhoneClean = '62' . substr($sellerPhoneClean, 1);
            }

            // Hitung tahapan stepper progress
            $isStep1Done = true; // Pesanan dibuat
            $isStep2Done = in_array($statusClean, ['diproses', 'proses', 'dikirim', 'siap diambil', 'selesai', 'success']);
            $isStep3Done = in_array($statusClean, ['dikirim', 'siap diambil', 'selesai', 'success']);
            $isStep4Done = in_array($statusClean, ['selesai', 'success']);
            $isCancelled = in_array($statusClean, ['dibatalkan', 'batal']);
         @endphp

         <article class="card border-0 shadow-sm buyer-order-card">
            {{-- Header Order --}}
            <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
               <div class="d-flex align-items-center gap-2 flex-wrap">
                  <span class="badge bg-light text-dark border fw-normal">
                     <i class="bi bi-shop text-primary me-1"></i>
                     <strong>{{ $purchase->nama_penjual ?: __('Penjual Airsoft') }}</strong>
                  </span>
                  <span class="text-muted small">&bull;</span>
                  <span class="font-monospace fw-semibold text-secondary small">
                     {{ $purchase->order_code }}
                  </span>
                  <button type="button" class="copy-btn text-muted" onclick="navigator.clipboard.writeText('{{ $purchase->order_code }}'); alert(MSG_ORDER_CODE_COPIED);" title="{{ __('Salin Kode Order') }}">
                     <i class="bi bi-clipboard"></i>
                  </button>
                  <span class="text-muted small">&bull; {{ $purchase->created_at?->translatedFormat('d M Y, H:i') ?? '-' }}</span>
               </div>

               <div class="d-flex align-items-center gap-2">
                  <span class="badge {{ $purchase->status_badge_class }} px-3 py-2 fw-semibold">
                     {{ __($purchase->status) }}
                  </span>
               </div>
            </div>

            <div class="card-body p-3 p-md-4">
               {{-- TIMELINE PROGRESS STATUS PESANAN (Jika tidak dibatalkan) --}}
               @if(!$isCancelled)
                  <div class="progress-tracker d-none d-sm-flex mb-4">
                     <div class="progress-step {{ $isStep1Done ? ($isStep2Done ? 'completed' : 'active') : '' }}">
                        <div class="progress-dot">
                           <i class="{{ $isStep2Done ? 'bi bi-check-lg' : 'bi bi-receipt' }}"></i>
                        </div>
                        <span class="progress-label">{{ __('Pesanan Dibuat') }}</span>
                     </div>
                     <div class="progress-step {{ $isStep2Done ? ($isStep3Done ? 'completed' : 'active') : '' }}">
                        <div class="progress-dot">
                           <i class="{{ $isStep3Done ? 'bi bi-check-lg' : 'bi bi-box-seam' }}"></i>
                        </div>
                        <span class="progress-label">{{ __('Diproses Penjual') }}</span>
                     </div>
                     <div class="progress-step {{ $isStep3Done ? ($isStep4Done ? 'completed' : 'active') : '' }}">
                        <div class="progress-dot">
                           <i class="{{ $isStep4Done ? 'bi bi-check-lg' : ($isCOD ? 'bi bi-geo-alt' : 'bi bi-truck') }}"></i>
                        </div>
                        <span class="progress-label">{{ $isCOD ? __('Siap Diambil') : __('Sedang Dikirim') }}</span>
                     </div>
                     <div class="progress-step {{ $isStep4Done ? 'completed active' : '' }}">
                        <div class="progress-dot">
                           <i class="bi bi-check-circle-fill"></i>
                        </div>
                        <span class="progress-label">{{ __('Pesanan Selesai') }}</span>
                     </div>
                  </div>
               @else
                  <div class="alert alert-danger py-2 px-3 small d-flex flex-column gap-1 mb-3">
                     <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-x-circle-fill fs-5"></i>
                        <div><strong>{{ __('Pesanan ini telah dibatalkan') }}</strong>{{ $purchase->dibatalkan_oleh ? ' ' . __('oleh') . ' ' . ($purchase->dibatalkan_oleh === 'buyer' ? __('Pembeli') : ($purchase->dibatalkan_oleh === 'seller' ? __('Penjual') : __('Sistem'))) : '' }}.</div>
                     </div>
                     @if($purchase->alasan_batal)
                        <div class="ms-4 text-muted"><strong>{{ __('Alasan:') }}</strong> {{ $purchase->alasan_batal }}</div>
                     @endif
                     @if($purchase->refund_status === 'menunggu_refund')
                        <div class="ms-4 mt-1"><span class="badge bg-warning text-dark"><i class="bi bi-clock-history me-1"></i> {{ __('Menunggu Proses Pengembalian Dana (Refund)') }}</span></div>
                     @elseif($purchase->refund_status === 'refunded')
                        <div class="ms-4 mt-1"><span class="badge bg-success"><i class="bi bi-check-circle me-1"></i> {{ __('Dana telah dikembalikan (Refund Selesai)') }}</span></div>
                     @endif
                  </div>
               @endif

               <div class="row g-3">
                  {{-- Rincian Produk --}}
                  <div class="col-12 col-lg-6">
                     <div class="d-flex gap-3">
                        <div class="rounded border overflow-hidden flex-shrink-0 bg-light" style="width: 85px; height: 85px;">
                           <img src="{{ $imgSrc }}" alt="{{ $purchase->nama_produk }}" class="w-100 h-100 object-fit-cover" onerror="this.onerror=null; this.src='{{ asset('img/balnkLogo.png') }}';">
                        </div>
                        <div class="flex-grow-1 min-w-0">
                           <strong class="d-block text-truncate mb-1" title="{{ $purchase->nama_produk }}">
                              @if($purchase->product)
                                 <a href="{{ route('isiMarketplace', $purchase->product->id) }}" class="text-dark text-decoration-none">
                                    {{ $purchase->nama_produk }}
                                 </a>
                              @else
                                 {{ $purchase->nama_produk }}
                              @endif
                           </strong>
                           <div class="text-muted small">
                              {{ $purchase->jumlah }} {{ __('unit') }} &times; Rp{{ number_format($purchase->harga_satuan, 0, ',', '.') }}
                           </div>
                           @if($purchase->biaya_pengiriman > 0)
                              <div class="text-muted small">
                                 {{ __('Biaya Pengiriman:') }} Rp{{ number_format($purchase->biaya_pengiriman, 0, ',', '.') }}
                              </div>
                           @endif
                           <div class="mt-2 pt-1 border-top">
                              <span class="text-muted small">{{ __('Total Pembayaran:') }}</span>
                              <strong class="text-success fs-6 ms-1">Rp{{ number_format($purchase->total_harga, 0, ',', '.') }}</strong>
                           </div>
                        </div>
                     </div>

                     {{-- Badge Info Metode Pembayaran & Pengiriman --}}
                     <div class="mt-3 pt-2 border-top d-flex flex-wrap gap-2 small">
                        <span class="badge bg-light text-dark border">
                           <i class="bi bi-credit-card text-primary me-1"></i>
                           {{ $purchase->metode_pembayaran ?: __('Midtrans / Transfer') }}
                        </span>
                        <span class="badge bg-light text-dark border">
                           <i class="{{ $isCOD ? 'fas fa-store' : 'fas fa-truck' }} text-success me-1"></i>
                           {{ $purchase->metode_pengiriman ?: __('Kurir Pengiriman') }}
                        </span>
                     </div>
                  </div>

                  {{-- KOTAK INFORMASI DARI PENJUAL (RESI, KURIR, CATATAN) --}}
                  <div class="col-12 col-lg-6">
                     <span class="text-uppercase text-muted fw-bold" style="font-size: 0.75rem;">{{ __('Informasi & Catatan dari Penjual') }}</span>
                     <div class="mt-2">
                        @if($purchase->nomor_resi || $purchase->catatan_penjual || $purchase->nama_kurir || $purchase->estimasi_pengiriman)
                           <div class="seller-info-callout p-3">
                              <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2 pb-2 border-bottom">
                                 <div class="d-flex align-items-center gap-2">
                                    <span class="rounded-circle bg-primary text-white p-1 d-inline-flex" style="width: 24px; height: 24px; font-size: 11px; align-items: center; justify-content: center;">
                                       <i class="bi bi-truck"></i>
                                    </span>
                                    <strong class="text-dark small">{{ $purchase->nama_kurir ?: __('Kurir Pengiriman') }}</strong>
                                 </div>
                                 @if($purchase->estimasi_pengiriman)
                                    <span class="badge bg-info-subtle text-info-emphasis small">
                                       <i class="bi bi-clock me-1"></i>{{ __('Est:') }} {{ $purchase->estimasi_pengiriman }}
                                    </span>
                                 @endif
                              </div>

                              @if($purchase->nomor_resi)
                                 <div class="mb-2">
                                    <small class="text-muted d-block">{{ __('Nomor Resi Pengiriman:') }}</small>
                                    <div class="d-flex align-items-center gap-2">
                                       <span class="font-monospace fw-bold text-primary bg-white px-2 py-1 rounded border fs-6">
                                          {{ $purchase->nomor_resi }}
                                       </span>
                                       <button type="button" class="btn btn-outline-primary btn-sm py-1 px-2" onclick="navigator.clipboard.writeText('{{ $purchase->nomor_resi }}'); alert(MSG_TRACKING_COPIED);" title="{{ __('Salin Resi') }}">
                                          <i class="bi bi-copy me-1"></i> {{ __('Salin Resi') }}
                                       </button>
                                    </div>
                                 </div>
                              @endif

                              @if($purchase->catatan_penjual)
                                 <div class="mt-2 pt-2 border-top text-dark small">
                                    <span class="text-muted d-block fw-semibold" style="font-size: 0.75rem;">{{ __('Pesan Penjual:') }}</span>
                                    <div class="fst-italic mt-1 bg-white p-2 rounded border">
                                       <i class="bi bi-chat-quote-fill text-primary me-1"></i> "{{ $purchase->catatan_penjual }}"
                                    </div>
                                 </div>
                              @endif
                           </div>
                        @else
                           <div class="p-3 rounded bg-light border text-muted small">
                              <div class="d-flex align-items-center gap-2 mb-1">
                                 <i class="bi bi-hourglass-split text-warning fs-5"></i>
                                 <strong>{{ __('Menunggu Informasi dari Penjual') }}</strong>
                              </div>
                              <p class="mb-0">{{ __('Penjual sedang menyiapkan pesanan Anda. Ketika pesanan dikirim, rincian nomor resi dan catatan dari penjual akan muncul otomatis di sini.') }}</p>
                           </div>
                        @endif
                     </div>
                  </div>
               </div>
            </div>

            {{-- Footer Order: Tombol Aksi Pembeli --}}
            <div class="card-footer bg-light py-2 px-3 px-md-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
               <div class="small text-muted">
                  {{ __('Terakhir diperbarui:') }} {{ $purchase->updated_at?->diffForHumans() ?? '-' }}
               </div>

               <div class="d-flex flex-wrap align-items-center gap-2">
                  {{-- Tombol Hubungi Penjual via WhatsApp --}}
                  @if($sellerPhoneClean)
                     <a href="https://wa.me/{{ $sellerPhoneClean }}?text={{ urlencode('Halo ' . ($purchase->nama_penjual ?: 'Penjual') . ', saya pembeli pesanan ' . $purchase->order_code . ' (' . $purchase->nama_produk . ').') }}"
                        target="_blank"
                        class="btn btn-outline-success btn-sm d-inline-flex align-items-center gap-1">
                        <i class="bi bi-whatsapp"></i> {{ __('Hubungi Penjual') }}
                     </a>
                  @endif

                  {{-- Tombol Lanjutkan Pembayaran (Jika belum dibayar & bukan COD) --}}
                  @php
                     $isWaitingPayment = in_array($statusClean, ['menunggu pembayaran', 'menunggu diproses', 'pending', 'panding']) && empty($purchase->paid_at) && !$isCOD;
                     $canCancel = in_array($statusClean, ['menunggu pembayaran', 'menunggu diproses', 'pending', 'panding']);
                  @endphp

                  @if($isWaitingPayment)
                     <button type="button" class="btn btn-warning text-dark btn-sm fw-bold d-inline-flex align-items-center gap-1 shadow-sm px-3" onclick="continuePayment('{{ $purchase->id }}', '{{ $purchase->snap_token }}')">
                        <i class="bi bi-wallet2"></i> {{ __('Bayar Sekarang') }}
                     </button>
                     <button type="button" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1" onclick="syncPaymentStatus('{{ $purchase->id }}', this)">
                        <i class="bi bi-arrow-repeat"></i> {{ __('Cek Status') }}
                     </button>
                  @endif

                  {{-- Tombol Batalkan Pesanan jika masih menunggu pembayaran / diproses --}}
                  @if($canCancel)
                     <button type="button" 
                             class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1" 
                             data-bs-toggle="modal" 
                             data-bs-target="#modalCancelOrder"
                             data-order-code="{{ $purchase->order_code }}"
                             data-action="{{ route('marketplace.order.status', $purchase->id) }}">
                        <i class="bi bi-x-circle"></i> {{ __('Batalkan') }}
                     </button>
                  @endif

                  {{-- Tombol Konfirmasi Selesai / Pesanan Diterima (Hanya saat sudah Dikirim / Siap diambil penjual) --}}
                  @if(in_array($statusClean, ['dikirim', 'siap diambil']))
                     <form method="POST" action="{{ route('marketplace.order.status', $purchase->id) }}" class="d-inline" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('Konfirmasi bahwa barang pesanan :code sudah Anda terima dengan baik?', ['code' => $purchase->order_code])) }});">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="Selesai">
                        <button type="submit" class="btn btn-success btn-sm d-inline-flex align-items-center gap-1">
                           <i class="bi bi-check2-circle"></i> {{ __('Pesanan Diterima') }}
                        </button>
                     </form>
                  @endif

                  {{-- Tombol Beli Lagi --}}
                  @if($purchase->product)
                     <a href="{{ route('isiMarketplace', $purchase->product->id) }}" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-arrow-repeat me-1"></i> {{ __('Beli Lagi') }}
                     </a>
                  @endif
               </div>
            </div>
         </article>
      @empty
         <div class="card border-0 shadow-sm py-5 text-center">
            <div class="card-body">
               <div class="display-5 text-muted mb-3"><i class="bi bi-bag-x"></i></div>
               <h4 class="fw-bold mb-2">{{ __('Belum Ada Riwayat Pesanan') }}</h4>
               <p class="text-muted mb-3">
                  @if(request()->hasAny(['search', 'status']))
                     {{ __('Tidak ada pesanan yang sesuai dengan filter pencarian Anda.') }}
                  @else
                     {{ __('Anda belum pernah memesan produk di marketplace. Temukan replika airsoft dan perlengkapan favorit Anda sekarang!') }}
                  @endif
               </p>
               @if(request()->hasAny(['search', 'status']))
                  <a href="{{ route('buyer.orders') }}" class="btn btn-outline-secondary btn-sm me-2">
                     <i class="bi bi-arrow-counterclockwise me-1"></i> {{ __('Reset Filter') }}
                  </a>
               @endif
               <a href="{{ route('marketplace') }}" class="btn btn-primary btn-sm">
                  <i class="bi bi-bag-check me-1"></i> {{ __('Belanja Sekarang') }}
               </a>
            </div>
         </div>
      @endforelse
   </div>

   {{-- Pagination --}}
   @if($purchases->hasPages())
      <div class="d-flex justify-content-center">
         {{ $purchases->links() }}
      </div>
   @endif
</div>

{{-- Modal Batalkan Pesanan (Top-level di luar card loop untuk mencegah getar / flickering) --}}
<div class="modal fade" id="modalCancelOrder" tabindex="-1" aria-labelledby="modalCancelLabel" aria-hidden="true">
   <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow">
         <form id="formCancelOrder" method="POST" action="">
            @csrf
            @method('PATCH')
            <input type="hidden" name="status" value="Dibatalkan">
            <div class="modal-header bg-light">
               <h5 class="modal-title fw-bold" id="modalCancelLabel">{{ __('Batalkan Pesanan') }}</h5>
               <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-start">
               <p class="text-muted small mb-3">
                  {{ __('Apakah Anda yakin ingin membatalkan pesanan') }} <strong id="cancelModalOrderCode">-</strong>? {{ __('Stok barang akan otomatis dikembalikan ke etalase.') }}
               </p>
               <div class="mb-3">
                  <label for="cancelModalAlasanSelect" class="form-label fw-semibold small">{{ __('Alasan Pembatalan') }} <span class="text-danger">*</span></label>
                  <select class="form-select form-select-sm" id="cancelModalAlasanSelect" name="alasan_batal" required>
                     <option value="">{{ __('Pilih alasan pembatalan...') }}</option>
                     <option value="Ingin mengubah metode pembayaran">{{ __('Ingin mengubah metode pembayaran') }}</option>
                     <option value="Ingin mengubah alamat pengiriman">{{ __('Ingin mengubah alamat pengiriman') }}</option>
                     <option value="Ingin mengubah rincian pesanan / produk">{{ __('Ingin mengubah rincian pesanan / produk') }}</option>
                     <option value="Menemukan harga lebih murah di tempat lain">{{ __('Menemukan harga lebih murah di tempat lain') }}</option>
                     <option value="Penjual tidak merespons pertanyaan">{{ __('Penjual tidak merespons pertanyaan') }}</option>
                     <option value="Tidak ingin membeli lagi">{{ __('Tidak ingin membeli lagi') }}</option>
                     <option value="Lainnya">{{ __('Lainnya') }}</option>
                  </select>
               </div>
            </div>
            <div class="modal-footer bg-light py-2">
               <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">{{ __('Kembali') }}</button>
               <button type="submit" class="btn btn-danger btn-sm px-3">{{ __('Ya, Batalkan Pesanan') }}</button>
            </div>
         </form>
      </div>
   </div>
</div>

{{-- Midtrans Snap JS SDK --}}
<script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" 
        data-client-key="{{ config('midtrans.client_key') }}"></script>

<script>
const MSG_ORDER_CODE_COPIED = @json(__('Kode pesanan disalin!'));
const MSG_TRACKING_COPIED = @json(__('Nomor resi berhasil disalin!'));
const MSG_CHECKING = @json(__('Memeriksa...'));
const MSG_PAYMENT_UPDATED = @json(__('Status pembayaran diperbarui.'));
const MSG_CHECK_FAILED = @json(__('Gagal memeriksa status pembayaran ke Midtrans.'));
const MSG_GATEWAY_LOAD_FAILED = @json(__('Gagal memuat gateway pembayaran Midtrans.'));
const MSG_GATEWAY_ERROR = @json(__('Terjadi kesalahan saat menghubungi gateway pembayaran.'));

document.addEventListener('DOMContentLoaded', function () {
   const modalCancelEl = document.getElementById('modalCancelOrder');
   if (modalCancelEl) {
      modalCancelEl.addEventListener('show.bs.modal', function (event) {
         const button = event.relatedTarget;
         if (button) {
            const orderCode = button.getAttribute('data-order-code');
            const actionUrl = button.getAttribute('data-action');
            const codeSpan = modalCancelEl.querySelector('#cancelModalOrderCode');
            const form = modalCancelEl.querySelector('#formCancelOrder');
            const reasonSelect = modalCancelEl.querySelector('#cancelModalAlasanSelect');
            if (codeSpan) codeSpan.textContent = orderCode || '-';
            if (form) form.action = actionUrl || '';
            if (reasonSelect) reasonSelect.value = '';
         }
      });
   }
});

async function syncPaymentStatus(purchaseId, triggerBtn = null, silent = false) {
   let originalHtml = null;
   if (triggerBtn) {
      originalHtml = triggerBtn.innerHTML;
      triggerBtn.disabled = true;
      triggerBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> ' + MSG_CHECKING;
   }

   try {
      const res = await fetch('/order/' + purchaseId + '/sync-status', {
         method: 'POST',
         headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
            'Accept': 'application/json'
         }
      });
      const data = await res.json();
      if (!silent) {
         alert(data.message || MSG_PAYMENT_UPDATED);
      }
      window.location.reload();
   } catch (err) {
      console.error(err);
      if (!silent) {
         alert(MSG_CHECK_FAILED);
      }
      if (triggerBtn && originalHtml !== null) {
         triggerBtn.disabled = false;
         triggerBtn.innerHTML = originalHtml;
      }
   }
}

function continuePayment(purchaseId, existingSnapToken) {
   if (existingSnapToken && typeof window.snap !== 'undefined') {
      window.snap.pay(existingSnapToken, {
         onSuccess: function (result) {
            syncPaymentStatus(purchaseId, null, false);
         },
         onPending: function (result) {
            syncPaymentStatus(purchaseId, null, false);
         },
         onError: function (result) {
            syncPaymentStatus(purchaseId, null, false);
         },
         onClose: function () {
            // Popup ditutup oleh pengguna
         }
      });
      return;
   }

   // Ambil Snap Token baru jika belum ada
   fetch('/order/' + purchaseId + '/pay', {
      method: 'POST',
      headers: {
         'Content-Type': 'application/json',
         'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
         'Accept': 'application/json'
      }
   })
   .then(res => res.json())
   .then(data => {
      if (data.snap_token && typeof window.snap !== 'undefined') {
         window.snap.pay(data.snap_token, {
            onSuccess: function (result) {
               syncPaymentStatus(purchaseId, null, false);
            },
            onPending: function (result) {
               syncPaymentStatus(purchaseId, null, false);
            },
            onError: function (result) {
               syncPaymentStatus(purchaseId, null, false);
            },
            onClose: function () {}
         });
      } else {
         alert(data.message || MSG_GATEWAY_LOAD_FAILED);
      }
   })
   .catch(err => {
      console.error(err);
      alert(MSG_GATEWAY_ERROR);
   });
}
</script>
@endsection
