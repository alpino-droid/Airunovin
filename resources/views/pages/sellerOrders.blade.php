@extends('layout/dashboard')

@section('title', __('Kelola Pesanan Masuk - Marketplace'))

@push('styles')
<style>
   .order-card {
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
   }
   .order-card:hover {
      box-shadow: 0 4px 14px rgba(0,0,0,0.06);
   }
   .seller-info-banner {
      background-color: #f8fbff;
      border: 1px dashed #b8daff;
      border-radius: 8px;
   }
   .stat-card {
      border-radius: 12px;
      transition: transform 0.15s ease;
   }
   .stat-card:hover {
      transform: translateY(-2px);
   }
   .copy-badge-btn {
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
         <p class="text-uppercase text-primary fw-semibold small mb-1">{{ __('Dashboard Marketplace') }}</p>
         <h1 class="h2 fw-bold mb-1">{{ __('Pesanan Masuk & Pengiriman') }}</h1>
         <p class="text-muted mb-0">{{ __('Pantau pesanan masuk, perbarui status proses, serta berikan nomor resi & informasi pengiriman kepada pembeli.') }}</p>
      </div>
      <div class="d-flex flex-wrap align-items-center gap-2">
         <a href="{{ route('dashboardMarketplace') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-shop me-1"></i> {{ __('Profil Toko') }}
         </a>
         <a href="{{ route('marketplace') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-bag me-1"></i> {{ __('Marketplace') }}
         </a>
      </div>
   </div>

   {{-- Flash Message --}}
   @if(session('success'))
      <div class="alert alert-success alert-dismissible fade show" role="alert">
         <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
         <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
   @endif

   @if($errors->any())
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
         <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ __('Ada kesalahan pada data yang Anda kirimkan.') }}
         <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
   @endif

   {{-- STATISTIK RINGKASAN PESANAN --}}
   <div class="row g-3 mb-4">
      <div class="col-6 col-md-4 col-xl-2">
         <div class="card border-0 shadow-sm stat-card h-100">
            <div class="card-body p-3">
               <span class="text-muted small fw-semibold d-block mb-1">{{ __('Total Pesanan') }}</span>
               <div class="h4 fw-bold text-dark mb-0">{{ $totalOrders }}</div>
               <small class="text-muted">{{ $totalItemsSold }} {{ __('unit produk') }}</small>
            </div>
         </div>
      </div>
      <div class="col-6 col-md-4 col-xl-2">
         <div class="card border-0 shadow-sm stat-card h-100 border-start border-warning border-3">
            <div class="card-body p-3">
               <span class="text-muted small fw-semibold d-block mb-1">{{ __('Perlu Diproses') }}</span>
               <div class="h4 fw-bold text-warning mb-0">{{ $pendingOrdersCount }}</div>
               <small class="text-muted">{{ __('Menunggu tindakan') }}</small>
            </div>
         </div>
      </div>
      <div class="col-6 col-md-4 col-xl-2">
         <div class="card border-0 shadow-sm stat-card h-100 border-start border-info border-3">
            <div class="card-body p-3">
               <span class="text-muted small fw-semibold d-block mb-1">{{ __('Sedang Dikirim / Siap') }}</span>
               <div class="h4 fw-bold text-info mb-0">{{ $shippingOrdersCount }}</div>
               <small class="text-muted">{{ __('Dalam perjalanan/COD') }}</small>
            </div>
         </div>
      </div>
      <div class="col-6 col-md-4 col-xl-2">
         <div class="card border-0 shadow-sm stat-card h-100 border-start border-success border-3">
            <div class="card-body p-3">
               <span class="text-muted small fw-semibold d-block mb-1">{{ __('Pesanan Selesai') }}</span>
               <div class="h4 fw-bold text-success mb-0">{{ $completedOrdersCount }}</div>
               <small class="text-muted">{{ __('Tuntas diterima') }}</small>
            </div>
         </div>
      </div>
      <div class="col-6 col-md-4 col-xl-2">
         <div class="card border-0 shadow-sm stat-card h-100 border-start border-danger border-3">
            <div class="card-body p-3">
               <span class="text-muted small fw-semibold d-block mb-1">{{ __('Dibatalkan') }}</span>
               <div class="h4 fw-bold text-danger mb-0">{{ $cancelledOrdersCount }}</div>
               <small class="text-muted">{{ __('Batal / Refund') }}</small>
            </div>
         </div>
      </div>
      <div class="col-6 col-md-4 col-xl-2">
         <div class="card border-0 shadow-sm stat-card h-100 bg-primary text-white">
            <div class="card-body p-3">
               <span class="text-white-50 small fw-semibold d-block mb-1">{{ __('Total Pendapatan') }}</span>
               <div class="h5 fw-bold mb-0 text-white">Rp{{ number_format($totalRevenue, 0, ',', '.') }}</div>
               <small class="text-white-50">{{ __('Dari pesanan valid') }}</small>
            </div>
         </div>
      </div>
   </div>

   {{-- FILTER & PENCARIAN PESANAN --}}
   <div class="card border-0 shadow-sm mb-4">
      <div class="card-body p-3">
         {{-- Tabs Filter Status --}}
         <div class="d-flex flex-wrap gap-2 pb-3 border-bottom mb-3">
            <a href="{{ route('marketplace.orders', array_merge(request()->except('status', 'page'), ['status' => 'all'])) }}"
               class="btn btn-sm {{ ($statusFilter === 'all' || !$statusFilter) ? 'btn-primary' : 'btn-outline-secondary' }}">
               {{ __('Semua') }} ({{ $totalOrders }})
            </a>
            <a href="{{ route('marketplace.orders', array_merge(request()->except('status', 'page'), ['status' => 'pending'])) }}"
               class="btn btn-sm {{ in_array($statusFilter, ['pending', 'menunggu diproses']) ? 'btn-warning text-dark' : 'btn-outline-secondary' }}">
               {{ __('Perlu Diproses') }} ({{ $pendingOrdersCount }})
            </a>
            <a href="{{ route('marketplace.orders', array_merge(request()->except('status', 'page'), ['status' => 'shipping'])) }}"
               class="btn btn-sm {{ in_array($statusFilter, ['shipping', 'dikirim', 'siap diambil']) ? 'btn-info text-dark' : 'btn-outline-secondary' }}">
               {{ __('Sedang Dikirim / Siap') }} ({{ $shippingOrdersCount }})
            </a>
            <a href="{{ route('marketplace.orders', array_merge(request()->except('status', 'page'), ['status' => 'completed'])) }}"
               class="btn btn-sm {{ in_array($statusFilter, ['completed', 'selesai']) ? 'btn-success' : 'btn-outline-secondary' }}">
               {{ __('Selesai') }} ({{ $completedOrdersCount }})
            </a>
            <a href="{{ route('marketplace.orders', array_merge(request()->except('status', 'page'), ['status' => 'cancelled'])) }}"
               class="btn btn-sm {{ in_array($statusFilter, ['cancelled', 'dibatalkan']) ? 'btn-danger' : 'btn-outline-secondary' }}">
               {{ __('Dibatalkan') }} ({{ $cancelledOrdersCount }})
            </a>
         </div>

         {{-- Search & Sub-Filter --}}
         <form method="GET" action="{{ route('marketplace.orders') }}" class="row g-2 align-items-center">
            @if(request()->filled('status'))
               <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="col-12 col-md-5">
               <div class="input-group input-group-sm">
                  <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                  <input type="text" name="search" class="form-control" placeholder="{{ __('Cari Kode Order, Pembeli, Resi, atau Nama Produk...') }}" value="{{ request('search') }}">
               </div>
            </div>
            <div class="col-6 col-md-3">
               <select name="shipping" class="form-select form-select-sm">
                  <option value="">{{ __('Semua Metode Pengiriman') }}</option>
                  <option value="kurir" @selected(request('shipping') === 'kurir')>{{ __('Kurir Reguler / Pengiriman') }}</option>
                  <option value="cod" @selected(request('shipping') === 'cod')>{{ __('Ambil di Lokasi (COD)') }}</option>
               </select>
            </div>
            <div class="col-6 col-md-4 d-flex gap-2">
               <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                  <i class="bi bi-funnel me-1"></i> {{ __('Filter') }}
               </button>
               @if(request()->hasAny(['search', 'shipping', 'status']))
                  <a href="{{ route('marketplace.orders') }}" class="btn btn-outline-secondary btn-sm" title="{{ __('Reset Filter') }}">
                     <i class="bi bi-arrow-counterclockwise"></i> {{ __('Reset') }}
                  </a>
               @endif
            </div>
         </form>
      </div>
   </div>

   {{-- DAFTAR PESANAN --}}
   <div class="d-flex flex-column gap-3 mb-4">
      @forelse($orders as $order)
         @php
            $pImg = $order->gambar_produk ?? $order->product?->gambar;
            $imgSrc = $pImg
               ? (str_starts_with($pImg, 'http') ? $pImg : asset('storage/' . $pImg))
               : asset('img/balnkLogo.png');

            $buyerPhoneClean = preg_replace('/[^0-9]/', '', $order->no_wa_pembeli ?? '');
            if ($buyerPhoneClean && str_starts_with($buyerPhoneClean, '0')) {
               $buyerPhoneClean = '62' . substr($buyerPhoneClean, 1);
            }

            $currentStatus = strtolower(trim($order->status ?? ''));
            $isCOD = str_contains(strtolower($order->metode_pengiriman ?? ''), 'ambil') || str_contains(strtolower($order->metode_pengiriman ?? ''), 'cod');
         @endphp

         <article class="card border-0 shadow-sm order-card">
            {{-- Header Order Card --}}
            <div class="card-header bg-white py-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
               <div class="d-flex align-items-center gap-2 flex-wrap">
                  <span class="fw-bold text-dark font-monospace fs-6">
                     {{ $order->order_code }}
                  </span>
                  <button type="button" class="btn btn-outline-secondary btn-xs py-0 px-2 small" onclick="navigator.clipboard.writeText('{{ $order->order_code }}'); alert({{ \Illuminate\Support\Js::from(__('Kode pesanan disalin!')) }});" title="{{ __('Salin Kode Order') }}">
                     <i class="bi bi-clipboard"></i>
                  </button>
                  <span class="text-muted small">&bull; {{ $order->created_at?->translatedFormat('d M Y, H:i') ?? '-' }}</span>
               </div>
               <div class="d-flex align-items-center gap-2">
                  <span class="badge {{ $order->status_badge_class }} px-3 py-2 fs-7 fw-semibold">
                     {{ __($order->status) }}
                  </span>
               </div>
            </div>

            <div class="card-body p-3 p-md-4">
               @if(in_array($currentStatus, ['dibatalkan', 'batal']))
                  <div class="alert alert-danger py-2 px-3 small d-flex flex-column gap-1 mb-3">
                     <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-x-circle-fill fs-5"></i>
                        <div><strong>{{ __('Pesanan ini dibatalkan') }}</strong>{{ $order->dibatalkan_oleh ? ' ' . __('oleh') . ' ' . ($order->dibatalkan_oleh === 'buyer' ? __('Pembeli') : ($order->dibatalkan_oleh === 'seller' ? __('Penjual') : __('Sistem'))) : '' }}.</div>
                     </div>
                     @if($order->alasan_batal)
                        <div class="ms-4 text-muted"><strong>{{ __('Alasan:') }}</strong> {{ $order->alasan_batal }}</div>
                     @endif
                     @if($order->refund_status === 'menunggu_refund')
                        <div class="ms-4 mt-1"><span class="badge bg-warning text-dark"><i class="bi bi-clock-history me-1"></i> {{ __('Menunggu Refund ke Pembeli') }}</span></div>
                     @endif
                  </div>
               @endif

               <div class="row g-3">
                  {{-- Kiri: Foto & Detail Produk --}}
                  <div class="col-12 col-lg-5 border-end-lg">
                     <div class="d-flex gap-3">
                        <div class="rounded border overflow-hidden flex-shrink-0 bg-light" style="width: 80px; height: 80px;">
                           <img src="{{ $imgSrc }}" alt="{{ $order->nama_produk }}" class="w-100 h-100 object-fit-cover" onerror="this.onerror=null; this.src='{{ asset('img/balnkLogo.png') }}';">
                        </div>
                        <div class="flex-grow-1 min-w-0">
                           <strong class="d-block text-truncate mb-1" title="{{ $order->nama_produk }}">
                              @if($order->product)
                                 <a href="{{ route('isiMarketplace', $order->product->id) }}" class="text-dark text-decoration-none hover-primary">
                                    {{ $order->nama_produk }}
                                 </a>
                              @else
                                 {{ $order->nama_produk }}
                              @endif
                           </strong>
                           <div class="text-muted small mb-1">
                              {{ $order->jumlah }} {{ __('unit') }} &times; Rp{{ number_format($order->harga_satuan, 0, ',', '.') }}
                           </div>
                           @if($order->biaya_pengiriman > 0)
                              <div class="text-muted small">
                                 {{ __('Ongkir:') }} Rp{{ number_format($order->biaya_pengiriman, 0, ',', '.') }}
                              </div>
                           @endif
                           <div class="mt-2 pt-1 border-top">
                              <span class="text-muted small">{{ __('Total Tagihan:') }}</span>
                              <strong class="text-success fs-6 ms-1">Rp{{ number_format($order->total_harga, 0, ',', '.') }}</strong>
                           </div>
                        </div>
                     </div>

                     {{-- Badge Info Pembayaran & Pengiriman --}}
                     <div class="mt-3 pt-2 border-top d-flex flex-wrap gap-2">
                        <span class="badge bg-light text-dark border">
                           <i class="bi bi-credit-card text-primary me-1"></i>
                           {{ $order->metode_pembayaran ?: __('Midtrans / Transfer') }}
                        </span>
                        <span class="badge bg-light text-dark border">
                           <i class="{{ $isCOD ? 'fas fa-store' : 'fas fa-truck' }} text-success me-1"></i>
                           {{ $order->metode_pengiriman ?: __('Kurir') }}
                        </span>
                     </div>
                  </div>

                  {{-- Tengah: Info Pembeli & Alamat Pengiriman --}}
                  <div class="col-12 col-md-6 col-lg-4 border-end-md">
                     <span class="text-uppercase text-muted fw-bold" style="font-size: 0.75rem;">{{ __('Informasi Pembeli') }}</span>
                     <div class="mt-1">
                        <strong class="d-block text-dark">{{ $order->nama_pembeli ?: ($order->user?->nama ?: __('Pembeli')) }}</strong>
                        @if($buyerPhoneClean)
                           <div class="mt-1">
                              <a href="https://wa.me/{{ $buyerPhoneClean }}?text={{ urlencode('Halo ' . ($order->nama_pembeli ?: 'Kak') . ', saya dari toko ' . ($order->nama_penjual ?? 'Marketplace') . ' terkait pesanan ' . $order->order_code . ' (' . $order->nama_produk . ').') }}"
                                 target="_blank"
                                 class="btn btn-outline-success btn-sm py-1 px-2 d-inline-flex align-items-center gap-1 text-decoration-none">
                                 <i class="bi bi-whatsapp"></i> {{ $order->no_wa_pembeli }}
                              </a>
                           </div>
                        @else
                           <small class="text-muted d-block">{{ $order->no_wa_pembeli ?: __('No HP belum dicantumkan') }}</small>
                        @endif

                        <div class="mt-2 text-muted small">
                           <i class="bi bi-geo-alt-fill text-danger me-1"></i>
                           <strong>{{ __('Alamat:') }}</strong> {{ $order->alamat_pembeli ?: ($order->user?->alamat ?: __('Tidak ada rincian alamat')) }}
                        </div>
                     </div>
                  </div>

                  {{-- Kanan: Info dari Penjual (Resi, Catatan, dsb) --}}
                  <div class="col-12 col-md-6 col-lg-3">
                     <span class="text-uppercase text-muted fw-bold" style="font-size: 0.75rem;">{{ __('Info Pengiriman / Resi') }}</span>
                     <div class="mt-2">
                        @if($order->nomor_resi || $order->catatan_penjual || $order->nama_kurir || $order->estimasi_pengiriman)
                           <div class="seller-info-banner p-2 small">
                              @if($order->nama_kurir)
                                 <div><strong class="text-dark">{{ __('Kurir:') }}</strong> {{ $order->nama_kurir }}</div>
                              @endif
                              @if($order->nomor_resi)
                                 <div class="mt-1">
                                    <strong class="text-dark">{{ __('Resi:') }}</strong>
                                    <span class="font-monospace text-primary fw-bold">{{ $order->nomor_resi }}</span>
                                    <button type="button" class="copy-badge-btn ms-1 text-secondary" onclick="navigator.clipboard.writeText('{{ $order->nomor_resi }}'); alert({{ \Illuminate\Support\Js::from(__('Resi disalin!')) }});" title="{{ __('Salin Resi') }}">
                                       <i class="bi bi-copy"></i>
                                    </button>
                                 </div>
                              @endif
                              @if($order->estimasi_pengiriman)
                                 <div class="mt-1 text-muted">
                                    <i class="bi bi-clock me-1"></i>{{ __('Est:') }} {{ $order->estimasi_pengiriman }}
                                 </div>
                              @endif
                              @if($order->catatan_penjual)
                                 <div class="mt-2 pt-1 border-top text-dark fst-italic">
                                    <i class="bi bi-chat-left-quote text-primary me-1"></i> "{{ $order->catatan_penjual }}"
                                 </div>
                              @endif
                           </div>
                        @else
                           <div class="text-muted small p-2 bg-light rounded">
                              <i class="bi bi-info-circle me-1"></i> {{ __('Belum ada nomor resi atau info yang ditambahkan.') }}
                           </div>
                        @endif
                     </div>
                  </div>
               </div>
            </div>

            {{-- Footer Order Card: Tombol Aksi Memberikan Info & Update Status --}}
            <div class="card-footer bg-light py-2 px-3 px-md-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
               <div class="small text-muted">
                  <i class="bi bi-clock-history me-1"></i>
                  {{ __('Terakhir diperbarui:') }} {{ $order->updated_at?->diffForHumans() ?? '-' }}
               </div>

               <div class="d-flex align-items-center gap-2">
                  {{-- Tombol Buka Modal Update Status & Berikan Info --}}
                  <button type="button" class="btn btn-primary btn-sm d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalOrderInfo{{ $order->id }}">
                     <i class="bi bi-pencil-square"></i> {{ __('Beri Info & Update Status') }}
                  </button>

                  {{-- Info status pesanan jika sudah dikirim --}}
                  @if(in_array($currentStatus, ['dikirim', 'siap diambil']))
                     <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle d-inline-flex align-items-center gap-1 py-2 px-2 small">
                        <i class="bi bi-clock-history"></i> {{ __('Menunggu Konfirmasi Terima Pembeli') }}
                     </span>
                  @endif
               </div>
            </div>
         </article>

         {{-- MODAL BERIKAN INFO & UPDATE STATUS --}}
         <div class="modal fade" id="modalOrderInfo{{ $order->id }}" tabindex="-1" aria-labelledby="modalLabel{{ $order->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
               <div class="modal-content border-0 shadow">
                  <form method="POST" action="{{ route('marketplace.order.update_info', $order->id) }}">
                     @csrf
                     @method('PATCH')
                     <div class="modal-header bg-light">
                        <div>
                           <h5 class="modal-title fw-bold" id="modalLabel{{ $order->id }}">
                              {{ __('Update Pesanan & Beri Info') }}
                           </h5>
                           <small class="text-muted">{{ $order->order_code }} &bull; {{ $order->nama_produk }}</small>
                        </div>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                     </div>

                     <div class="modal-body p-4">
                        {{-- Ringkasan Singkat Pembeli --}}
                        <div class="p-3 bg-light rounded mb-3 small">
                           <div class="row">
                              <div class="col-6">
                                 <span class="text-muted d-block">{{ __('Pembeli:') }}</span>
                                 <strong>{{ $order->nama_pembeli }}</strong>
                              </div>
                              <div class="col-6">
                                 <span class="text-muted d-block">{{ __('Metode Kirim:') }}</span>
                                 <strong>{{ $order->metode_pengiriman ?: __('Kurir') }}</strong>
                              </div>
                           </div>
                        </div>

                        {{-- Pilihan Status --}}
                        <div class="mb-3">
                           <label class="form-label fw-semibold" for="statusSelect{{ $order->id }}">{{ __('Status Pesanan') }}</label>
                           <select class="form-select" id="statusSelect{{ $order->id }}" name="status" required>
                              <option value="Menunggu diproses" @selected($order->status === 'Menunggu diproses')>{{ __('Menunggu diproses') }}</option>
                              <option value="Diproses" @selected(in_array($order->status, ['Diproses', 'proses']))>{{ __('Diproses (Sedang dikemas)') }}</option>
                              @if($isCOD)
                                 <option value="Siap diambil" @selected($order->status === 'Siap diambil')>{{ __('Siap diambil di Toko (COD)') }}</option>
                              @else
                                 <option value="Dikirim" @selected($order->status === 'Dikirim')>{{ __('Dikirim (Dalam pengiriman kurir)') }}</option>
                              @endif
                              <option value="Dibatalkan" @selected(in_array($order->status, ['Dibatalkan', 'batal']))>{{ __('Dibatalkan (Tolak / Batalkan Pesanan)') }}</option>
                           </select>
                           <div class="form-text">{{ __('Status Selesai otomatis terkonfirmasi saat pembeli menerima barang.') }}</div>
                        </div>

                        {{-- Input Alasan Pembatalan (Jika Dibatalkan) --}}
                        <div class="mb-3">
                           <label class="form-label fw-semibold" for="alasanBatalInput{{ $order->id }}">{{ __('Alasan Pembatalan') }} <small class="text-muted">{{ __('(Jika memilih Dibatalkan)') }}</small></label>
                           <input type="text"
                                  class="form-control"
                                  id="alasanBatalInput{{ $order->id }}"
                                  name="alasan_batal"
                                  value="{{ old('alasan_batal', $order->alasan_batal) }}"
                                  placeholder="{{ __('Contoh: Stok barang habis atau rusak') }}">
                        </div>

                        {{-- Nama Kurir / Ekspedisi --}}
                        <div class="mb-3">
                           <label class="form-label fw-semibold" for="kurirInput{{ $order->id }}">{{ __('Nama Kurir / Ekspedisi') }}</label>
                           <input type="text"
                                  list="kurirOptions"
                                  class="form-control"
                                  id="kurirInput{{ $order->id }}"
                                  name="nama_kurir"
                                  value="{{ old('nama_kurir', $order->nama_kurir ?? ($isCOD ? 'Ambil di Toko (COD)' : 'J&T Express')) }}"
                                  placeholder="{{ __('Contoh: JNE, J&T, SiCepat, Anteraja, Ambil di Lokasi') }}">
                           <datalist id="kurirOptions">
                              <option value="J&T Express">
                              <option value="JNE">
                              <option value="SiCepat Express">
                              <option value="Anteraja">
                              <option value="Pos Indonesia">
                              <option value="GoSend / GrabExpress">
                              <option value="Ambil di Toko (COD)">
                              <option value="Kurir Toko Internal">
                           </datalist>
                        </div>

                        {{-- Nomor Resi --}}
                        <div class="mb-3">
                           <label class="form-label fw-semibold" for="resiInput{{ $order->id }}">{{ __('Nomor Resi / Bukti Pengiriman') }}</label>
                           <input type="text"
                                  class="form-control font-monospace"
                                  id="resiInput{{ $order->id }}"
                                  name="nomor_resi"
                                  value="{{ old('nomor_resi', $order->nomor_resi) }}"
                                  placeholder="{{ __('Masukkan nomor resi ekspedisi (misal: JP9876543210)') }}">
                           <div class="form-text">{{ __('Nomor resi akan langsung tampil di dashboard riwayat pembelian milik pembeli.') }}</div>
                        </div>

                        {{-- Estimasi Pengiriman / Waktu Pengambilan --}}
                        <div class="mb-3">
                           <label class="form-label fw-semibold" for="estimasiInput{{ $order->id }}">{{ __('Estimasi Waktu Tiba / Ambil') }}</label>
                           <input type="text"
                                  class="form-control"
                                  id="estimasiInput{{ $order->id }}"
                                  name="estimasi_pengiriman"
                                  value="{{ old('estimasi_pengiriman', $order->estimasi_pengiriman) }}"
                                  placeholder="{{ __('Contoh: 1-2 hari kerja atau Siap diambil pukul 14:00 - 18:00 WIB') }}">
                        </div>

                        {{-- Catatan / Pesan untuk Pembeli --}}
                        <div class="mb-3">
                           <label class="form-label fw-semibold" for="catatanInput{{ $order->id }}">{{ __('Pesan / Info Tambahan untuk Pembeli') }}</label>
                           <textarea class="form-control"
                                     id="catatanInput{{ $order->id }}"
                                     name="catatan_penjual"
                                     rows="3"
                                     placeholder="{{ __('Contoh: Paket sudah dikemas bubble wrap tebal dan diserahkan ke counter J&T. Silakan lacak dengan nomor resi di atas.') }}">{{ old('catatan_penjual', $order->catatan_penjual) }}</textarea>
                           <div class="form-text">{{ __('Pesan ini akan terlihat oleh pembeli dan dikirimkan sebagai notifikasi aplikasi.') }}</div>
                        </div>
                     </div>

                     <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                        <button type="submit" class="btn btn-primary">
                           <i class="bi bi-send-check me-1"></i> {{ __('Simpan & Kirim Info') }}
                        </button>
                     </div>
                  </form>
               </div>
            </div>
         </div>
      @empty
         <div class="card border-0 shadow-sm py-5 text-center">
            <div class="card-body">
               <div class="display-5 text-muted mb-3"><i class="bi bi-inbox"></i></div>
               <h4 class="fw-bold mb-2">{{ __('Tidak Ada Pesanan Ditemukan') }}</h4>
               <p class="text-muted mb-3">
                  @if(request()->hasAny(['search', 'shipping', 'status']))
                     {{ __('Tidak ada pesanan yang sesuai dengan filter yang Anda tentukan.') }}
                  @else
                     {{ __('Belum ada pesanan masuk untuk produk di marketplace Anda saat ini.') }}
                  @endif
               </p>
               @if(request()->hasAny(['search', 'shipping', 'status']))
                  <a href="{{ route('marketplace.orders') }}" class="btn btn-primary btn-sm">
                     <i class="bi bi-arrow-counterclockwise me-1"></i> {{ __('Reset Filter') }}
                  </a>
               @endif
            </div>
         </div>
      @endforelse
   </div>

   {{-- Pagination --}}
   @if($orders->hasPages())
      <div class="d-flex justify-content-center">
         {{ $orders->links() }}
      </div>
   @endif
</div>
@endsection
