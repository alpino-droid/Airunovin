@extends('layout/dashboard')

@section('title', __('Events created') . ' - Airunovin')

@push('styles')
<style>
   .user-event-card {
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
   }
   .user-event-card:hover {
      box-shadow: 0 4px 14px rgba(0, 0, 0, 0.06);
   }
   .event-thumb-frame {
      aspect-ratio: 2/3;
      max-height: 150px;
      background-color: #f8f9fa;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
   }
</style>
@endpush

@section('content')
<div class="container text-start pt-3 pb-5">
   {{-- Header Halaman --}}
   <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
      <div>
         <p class="text-uppercase text-primary fw-semibold small mb-1">{{ __('Akun Saya') }} &bull; {{ __('Event') }}</p>
         <h1 class="h2 fw-bold mb-1">{{ __('Events created') }}</h1>
         <p class="text-muted mb-0">{{ __('Manage the events you publish.') }}</p>
      </div>
      <div class="d-flex flex-wrap align-items-center gap-2">
         <a href="{{ route('event.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-circle me-1"></i> {{ __('Create Event Button') }}
         </a>
      </div>
   </div>

   {{-- Flash Messages --}}
   @if(session('success'))
      <div class="alert alert-success alert-dismissible fade show" role="alert">
         <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
         <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
   @endif
   @if(session('error'))
      <div class="alert alert-danger alert-dismissible fade show" role="alert">
         <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
         <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
   @endif

   {{-- RINGKASAN STATISTIK EVENT --}}
   <div class="row g-3 mb-4">
      <div class="col-6 col-md-3">
         <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-3">
               <span class="text-muted small fw-semibold d-block mb-1">{{ __('Total Event') }}</span>
               <div class="h4 fw-bold text-dark mb-0">{{ $totalEvents }}</div>
               <small class="text-muted">{{ __('Semua event dibuat') }}</small>
            </div>
         </div>
      </div>
      <div class="col-6 col-md-3">
         <div class="card border-0 shadow-sm h-100 border-start border-success border-3">
            <div class="card-body p-3">
               <span class="text-muted small fw-semibold d-block mb-1">{{ __('Aktif') }}</span>
               <div class="h4 fw-bold text-success mb-0">{{ $acceptedEventsCount }}</div>
               <small class="text-muted">{{ __('Disetujui & tayang') }}</small>
            </div>
         </div>
      </div>
      <div class="col-6 col-md-3">
         <div class="card border-0 shadow-sm h-100 border-start border-warning border-3">
            <div class="card-body p-3">
               <span class="text-muted small fw-semibold d-block mb-1">{{ __('Menunggu Verifikasi') }}</span>
               <div class="h4 fw-bold text-warning mb-0">{{ $pendingEventsCount }}</div>
               <small class="text-muted">{{ __('Sedang ditinjau admin') }}</small>
            </div>
         </div>
      </div>
      <div class="col-6 col-md-3">
         <div class="card border-0 shadow-sm h-100 border-start border-danger border-3">
            <div class="card-body p-3">
               <span class="text-muted small fw-semibold d-block mb-1">{{ __('Ditolak') }}</span>
               <div class="h4 fw-bold text-danger mb-0">{{ $rejectedEventsCount }}</div>
               <small class="text-muted">{{ __('Perlu perbaikan') }}</small>
            </div>
         </div>
      </div>
   </div>

   {{-- FILTER & PENCARIAN --}}
   <div class="card border-0 shadow-sm mb-4">
      <div class="card-body p-3">
         <div class="d-flex flex-wrap gap-2 pb-3 border-bottom mb-3">
            <a href="{{ route('dashboard.events', array_merge(request()->except('status', 'page'), ['status' => 'all'])) }}"
               class="btn btn-sm {{ ($statusFilter === 'all' || !$statusFilter) ? 'btn-primary' : 'btn-outline-secondary' }}">
               {{ __('Semua') }} ({{ $totalEvents }})
            </a>
            <a href="{{ route('dashboard.events', array_merge(request()->except('status', 'page'), ['status' => 'diterima'])) }}"
               class="btn btn-sm {{ $statusFilter === 'diterima' ? 'btn-success' : 'btn-outline-secondary' }}">
               {{ __('Aktif') }} ({{ $acceptedEventsCount }})
            </a>
            <a href="{{ route('dashboard.events', array_merge(request()->except('status', 'page'), ['status' => 'panding'])) }}"
               class="btn btn-sm {{ $statusFilter === 'panding' ? 'btn-warning text-dark' : 'btn-outline-secondary' }}">
               {{ __('Menunggu Verifikasi') }} ({{ $pendingEventsCount }})
            </a>
            <a href="{{ route('dashboard.events', array_merge(request()->except('status', 'page'), ['status' => 'tolak'])) }}"
               class="btn btn-sm {{ $statusFilter === 'tolak' ? 'btn-danger' : 'btn-outline-secondary' }}">
               {{ __('Ditolak') }} ({{ $rejectedEventsCount }})
            </a>
         </div>

         <form method="GET" action="{{ route('dashboard.events') }}" class="row g-2 align-items-center">
            @if($statusFilter && $statusFilter !== 'all')
               <input type="hidden" name="status" value="{{ $statusFilter }}">
            @endif
            <div class="col-12 col-md-9">
               <div class="input-group input-group-sm">
                  <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                  <input type="text" name="search" class="form-control" placeholder="{{ __('Cari nama event, lokasi, atau kota...') }}" value="{{ request('search') }}">
               </div>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
               <button type="submit" class="btn btn-primary btn-sm flex-grow-1">{{ __('Cari') }}</button>
               @if(request()->filled('search') || ($statusFilter && $statusFilter !== 'all'))
                  <a href="{{ route('dashboard.events') }}" class="btn btn-outline-secondary btn-sm" title="{{ __('Reset') }}">
                     <i class="bi bi-arrow-counterclockwise"></i>
                  </a>
               @endif
            </div>
         </form>
      </div>
   </div>

   {{-- DAFTAR EVENT --}}
   <div class="d-flex flex-column gap-3">
      @forelse($events as $event)
         @php
            $statusVal = strtolower(trim($event->status ?? 'panding'));
            $statusBadgeClass = match (true) {
               in_array($statusVal, ['diterima', 'terimakasih', 'active']) => 'bg-success',
               in_array($statusVal, ['tolak', 'ditolak', 'inactive']) => 'bg-danger',
               default => 'bg-warning text-dark',
            };
            $statusLabel = match (true) {
               in_array($statusVal, ['diterima', 'terimakasih', 'active']) => __('Aktif'),
               in_array($statusVal, ['tolak', 'ditolak', 'inactive']) => __('Ditolak'),
               default => __('Menunggu Verifikasi'),
            };
            $kotaName = $event->kota?->kota;
            $provName = $event->provinsi?->provinsi;
            $wilayahText = collect([$kotaName, $provName])->filter()->implode(', ');
         @endphp
         <article class="card border-0 shadow-sm user-event-card">
            <div class="card-body p-3 p-md-4">
               <div class="row g-3 align-items-center">
                  <div class="col-4 col-sm-3 col-md-2">
                     <div class="event-thumb-frame rounded border text-muted small text-center">
                        @if(!empty($event->poster) && isset($event->poster[0]))
                           <img src="{{ str_starts_with($event->poster[0], 'http') ? $event->poster[0] : asset('storage/' . $event->poster[0]) }}"
                                alt="Poster {{ $event->nama }}"
                                class="w-100 h-100 object-fit-cover"
                                onerror="this.onerror=null; this.src='{{ asset('img/balnkLogo.png') }}'">
                        @else
                           <span>{{ __('Foto event') }}</span>
                        @endif
                     </div>
                  </div>
                  <div class="col-8 col-sm-9 col-md-10">
                     <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                        <div>
                           <h2 class="h5 fw-bold mb-1">
                              <a href="{{ route('isiEvent', $event) }}" class="text-decoration-none text-dark">{{ $event->nama }}</a>
                           </h2>
                           @if($event->penyelenggara)
                              <small class="text-muted d-block">{{ __('Penyelenggara') }}: <strong>{{ $event->penyelenggara }}</strong></small>
                           @endif
                        </div>
                        <span class="badge {{ $statusBadgeClass }} align-self-start">{{ $statusLabel }}</span>
                     </div>

                     <div class="d-flex flex-wrap gap-3 small text-muted mb-3">
                        <span><i class="bi bi-calendar-event me-1 text-primary"></i>{{ $event->tanggal?->translatedFormat('d F Y') ?? '-' }}</span>
                        @if($wilayahText)
                           <span><i class="bi bi-geo-alt me-1 text-primary"></i>{{ $wilayahText }}</span>
                        @endif
                        @if($event->lokasi)
                           <span><i class="bi bi-pin-map me-1 text-primary"></i>{{ $event->lokasi }}</span>
                        @endif
                        @if(!is_null($event->htm) && $event->htm !== '')
                           <span><i class="bi bi-ticket-perforated me-1 text-primary"></i>{{ is_numeric($event->htm) ? 'Rp ' . number_format((int) $event->htm, 0, ',', '.') : $event->htm }}</span>
                        @endif
                     </div>

                     <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                        <a href="{{ route('isiEvent', $event) }}" class="btn btn-outline-primary btn-sm">
                           <i class="bi bi-eye me-1"></i> {{ __('Lihat') }}
                        </a>
                        <a href="{{ route('event.edit', $event) }}" class="btn btn-outline-secondary btn-sm">
                           <i class="bi bi-pencil me-1"></i> {{ __('Edit') }}
                        </a>
                        <form action="{{ route('event.destroy', $event) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Hapus event ini?') }}')">
                           @csrf
                           @method('DELETE')
                           <button type="submit" class="btn btn-outline-danger btn-sm">
                              <i class="bi bi-trash me-1"></i> {{ __('Hapus') }}
                           </button>
                        </form>
                     </div>
                  </div>
               </div>
            </div>
         </article>
      @empty
         <div class="card border-0 shadow-sm text-center py-5">
            <div class="card-body">
               <i class="bi bi-calendar-x display-5 text-muted d-block mb-3"></i>
               <h5 class="fw-bold text-dark mb-1">{{ __('Belum ada event yang dibuat.') }}</h5>
               <p class="text-muted small mb-3">{{ __('Buat dan publikasikan jadwal event atau skirmish airsoft Anda di sini.') }}</p>
               <a href="{{ route('event.create') }}" class="btn btn-primary btn-sm px-4">
                  <i class="bi bi-plus-circle me-1"></i> {{ __('Create Event Button') }}
               </a>
            </div>
         </div>
      @endforelse
   </div>

   {{-- PAGINATION --}}
   @if($events->hasPages())
      <div class="mt-4 d-flex justify-content-center">
         {{ $events->links() }}
      </div>
   @endif
</div>
@endsection
