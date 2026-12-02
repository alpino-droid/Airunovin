@extends('layout.admin')

@section('title', 'Dashboard Admin')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h1 class="page-title">{{ __('Dashboard Admin') }}</h1>
        <p class="subtitle mb-0">{{ __('Summary and management of club and event platform activity today.') }}</p>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-primary px-3" data-bs-toggle="modal" data-bs-target="#modalTambahEvent">
            + {{ __('Tambah Event') }}
        </button>
        <button type="button" class="btn btn-outline-primary px-3" data-bs-toggle="modal" data-bs-target="#modalTambahClub">
            + {{ __('Tambah Club') }}
        </button>
    </div>
</div>

{{-- Flash Notification Messages --}}
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-check-circle-fill"></i>
            <div><strong>Berhasil!</strong> {{ session('success') }}</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div><strong>Gagal!</strong> {{ session('error') }}</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(isset($errors) && $errors->any())
    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
        <div class="d-flex align-items-center gap-2 mb-1">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <div><strong>Terjadi kesalahan input:</strong></div>
        </div>
        <ul class="mb-0 ps-3">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

{{-- Stat Cards --}}
<div class="row g-4 mb-4">
    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="stat-icon blue"><i class="bi bi-shield-shaded fs-4"></i></div>
                <span class="pill success">+12.4%</span>
            </div>
            <div class="stat-label">{{ __('Total Club') }}</div>
            <p class="stat-value">{{ count($clubs) }}</p>
            <div class="trend up"><i class="bi bi-arrow-up-short"></i> {{ count($clubs) }} club terdaftar</div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="stat-icon green"><i class="bi bi-calendar-event fs-4"></i></div>
                <span class="pill success">+8.2%</span>
            </div>
            <div class="stat-label">{{ __('Active Events') }}</div>
            <p class="stat-value">{{ count($events) }}</p>
            <div class="trend up"><i class="bi bi-arrow-up-short"></i> {{ count($events) }} event aktif</div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="stat-icon orange"><i class="bi bi-box-seam fs-4"></i></div>
                <span class="pill warning">+5.1%</span>
            </div>
            <div class="stat-label">{{ __('Total Produk') }}</div>
            <p class="stat-value">{{ $totalProducts ?? 0 }}</p>
            <div class="trend up"><i class="bi bi-arrow-up-short"></i> Produk marketplace</div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="stat-icon purple"><i class="bi bi-people-fill fs-4"></i></div>
                <span class="pill success">+11%</span>
            </div>
            <div class="stat-label">{{ __('Total Pendaftar') }}</div>
            <p class="stat-value">{{ $totalUsers ?? 0 }}</p>
            <div class="trend up"><i class="bi bi-arrow-up-short"></i> Pengguna terdaftar</div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-xl-8">
        <div class="panel h-100">
            <div class="panel-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2">
                    <h2 class="panel-title mb-0">{{ __('Tren Aktivitas') }}</h2>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1 small" id="trendYearBadge">
                        Tahun {{ $selectedYear }} &bull; {{ $yearTotalActivity }} Aktivitas
                    </span>
                </div>

                {{-- Year Switcher (Dropdown & Navigation) --}}
                <div class="d-flex align-items-center gap-1">
                    <form action="{{ route('admin.dashboard') }}" method="GET" class="d-flex align-items-center gap-1 m-0" id="yearFilterForm">
                        @if(request('search'))
                            <input type="hidden" name="search" value="{{ request('search') }}">
                        @endif
                        @if(request('q'))
                            <input type="hidden" name="q" value="{{ request('q') }}">
                        @endif
                        
                        <a href="{{ route('admin.dashboard', array_merge(request()->query(), ['year' => $selectedYear - 1])) }}" 
                           class="btn btn-sm btn-outline-secondary px-2 py-1 btn-year-nav" 
                           data-year="{{ $selectedYear - 1 }}"
                           title="Tahun Sebelumnya ({{ $selectedYear - 1 }})">
                            <i class="bi bi-chevron-left"></i>
                        </a>

                        <select name="year" id="dashboardYearSelect" class="form-select form-select-sm fw-bold border-secondary-subtle" style="width: auto; min-width: 95px; cursor: pointer;">
                            @foreach($availableYears as $yr)
                                <option value="{{ $yr }}" {{ (int)$yr === (int)$selectedYear ? 'selected' : '' }}>
                                    {{ $yr }}
                                </option>
                            @endforeach
                        </select>

                        <a href="{{ route('admin.dashboard', array_merge(request()->query(), ['year' => $selectedYear + 1])) }}" 
                           class="btn btn-sm btn-outline-secondary px-2 py-1 btn-year-nav" 
                           data-year="{{ $selectedYear + 1 }}"
                           title="Tahun Berikutnya ({{ $selectedYear + 1 }})">
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    </form>
                </div>
            </div>

            <div class="panel-body d-flex flex-column justify-content-between">
                {{-- Legend ringkas --}}
                <div class="d-flex align-items-center justify-content-end gap-3 mb-2 small text-muted">
                    <span class="d-inline-flex align-items-center gap-1">
                        <span style="width: 10px; height: 10px; border-radius: 2px; background: linear-gradient(180deg, #93c5fd 0%, #2563eb 100%);"></span>
                        Aktivitas Platform
                    </span>
                    <span class="d-inline-flex align-items-center gap-1">
                        <span style="width: 10px; height: 10px; border-radius: 2px; background: #e2e8f0;"></span>
                        Nol (0)
                    </span>
                </div>

                {{-- Bar Chart 12 Bulan --}}
                <div class="bar-chart" id="dashboardBarChart">
                    @foreach($monthlyTrend as $m)
                        <div class="bar-col position-relative" 
                             data-month="{{ $m['month'] }}"
                             data-bs-toggle="tooltip" 
                             data-bs-placement="top" 
                             data-bs-html="true"
                             title="<div class='text-start'><strong>{{ $m['full'] }} {{ $selectedYear }}</strong><br><span class='badge bg-light text-dark mb-1'>Total: {{ $m['total'] }} Aktivitas</span><br>&bull; Event: {{ $m['events'] }}<br>&bull; Club: {{ $m['clubs'] }}<br>&bull; User: {{ $m['users'] }}<br>&bull; Produk: {{ $m['products'] }}</div>">
                            
                            {{-- Angka Total Di Atas Batang --}}
                            <span class="bar-val">
                                {{ $m['total'] > 0 ? $m['total'] : '' }}
                            </span>

                            {{-- Batang Grafik --}}
                            <div class="bar {{ $m['total'] === 0 ? 'bar-empty' : '' }} {{ $m['is_current'] ? 'bar-current' : '' }}" 
                                 style="height: {{ $m['height'] }}%;">
                            </div>

                            {{-- Label Singkatan Bulan --}}
                            <div class="bar-label {{ $m['is_current'] ? 'fw-bold text-primary' : '' }}">
                                {{ $m['short'] }}
                                @if($m['is_current'])
                                    <span class="current-dot" style="display: block; width: 4px; height: 4px; background: #2563eb; border-radius: 50%; margin: 2px auto 0;"></span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="panel h-100">
            <div class="panel-header">
                <h2 class="panel-title">{{ __('Recent activity') }}</h2>
            </div>
            <div class="panel-body">
                <ul class="activity-list">
                    @forelse(($latestClubs ?? $clubs)->take(2) as $latestClub)
                        <li class="activity-item">
                            <span class="dot blue"></span>
                            <div>
                                <div class="activity-text">Club <strong>{{ $latestClub->nama }}</strong> aktif di {{ $latestClub->city }}.</div>
                                <div class="activity-time">{{ $latestClub->created_at ? $latestClub->created_at->diffForHumans() : 'Baru saja' }}</div>
                            </div>
                        </li>
                    @empty
                    @endforelse

                    @forelse(($latestEvents ?? $events)->take(2) as $latestEvent)
                        <li class="activity-item">
                            <span class="dot green"></span>
                            <div>
                                <div class="activity-text">Event <strong>{{ $latestEvent->nama }}</strong> dijadwalkan di {{ $latestEvent->kota }}.</div>
                                <div class="activity-time">{{ $latestEvent->created_at ? $latestEvent->created_at->diffForHumans() : 'Baru saja' }}</div>
                            </div>
                        </li>
                    @empty
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>

{{-- CRUD PANEL UNTUK EVENT & CLUB --}}
<div class="panel">
    <div class="panel-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <h2 class="panel-title">{{ __('Manajemen Data (CRUD)') }}</h2>
            @php
                $isClubTabActive = request()->has('clubs_page') && !request()->has('events_page');
            @endphp
            <ul class="nav nav-pills" id="crudTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ !$isClubTabActive ? 'active' : '' }} py-1 px-3" id="tab-events" data-bs-toggle="pill" data-bs-target="#content-events" type="button" role="tab" aria-controls="content-events" aria-selected="{{ !$isClubTabActive ? 'true' : 'false' }}">
                        Event ({{ $events instanceof \Illuminate\Pagination\LengthAwarePaginator ? $events->total() : count($events) }})
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link {{ $isClubTabActive ? 'active' : '' }} py-1 px-3" id="tab-clubs" data-bs-toggle="pill" data-bs-target="#content-clubs" type="button" role="tab" aria-controls="content-clubs" aria-selected="{{ $isClubTabActive ? 'true' : 'false' }}">
                        Club ({{ $clubs instanceof \Illuminate\Pagination\LengthAwarePaginator ? $clubs->total() : count($clubs) }})
                    </button>
                </li>
            </ul>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambahEvent">
                + Tambah Event
            </button>
            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalTambahClub">
                + Tambah Club
            </button>
        </div>
    </div>

    <div class="panel-body p-0">
        <div class="tab-content" id="crudTabsContent">
            
            {{-- TAB 1: CRUD EVENT --}}
            <div class="tab-pane fade {{ !$isClubTabActive ? 'show active' : '' }}" id="content-events" role="tabpanel" aria-labelledby="tab-events">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Nama Event</th>
                                <th>Penyelenggara</th>
                                <th>Kota & Provinsi</th>
                                <th>Tanggal</th>
                                <th>HTM</th>
                                <th class="text-center" style="width: 190px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($events as $event)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="member-name">{{ $event->nama }}</span>
                                    </div>
                                </td>
                                <td>{{ $event->penyelenggara }}</td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $event->kota ?: '-' }}</div>
                                    <small class="text-muted">{{ $event->provinsi ?? '-' }}</small>
                                </td>
                                <td>{{ \Carbon\Carbon::parse($event->tanggal)->format('d M Y') }}</td>
                                <td>
                                    @if($event->htm)
                                        Rp {{ number_format($event->htm, 0, ',', '.') }}
                                    @else
                                        <span class="pill success">Gratis</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex justify-content-center gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-info btn-detail-event" 
                                            data-id="{{ $event->id }}"
                                            data-nama="{{ $event->nama }}"
                                            data-penyelenggara="{{ $event->penyelenggara }}"
                                            data-tanggal="{{ \Carbon\Carbon::parse($event->tanggal)->format('Y-m-d') }}"
                                            data-kota="{{ $event->kota }}"
                                            data-provinsi="{{ $event->provinsi ?? '-' }}"
                                            data-lokasi="{{ $event->lokasi ?? '-' }}"
                                            data-htm="{{ $event->htm ?? 0 }}"
                                            data-kelas="{{ $event->kelasPertandingan ?? '-' }}"
                                            data-sumber="{{ $event->sumber ?? '-' }}"
                                            data-deskripsi="{{ $event->deskripsi ?? '-' }}"
                                            data-posters="{{ json_encode($event->poster ?? []) }}">
                                            Detail
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-primary btn-edit-event"
                                            data-id="{{ $event->id }}"
                                            data-nama="{{ $event->nama }}"
                                            data-penyelenggara="{{ $event->penyelenggara }}"
                                            data-tanggal="{{ \Carbon\Carbon::parse($event->tanggal)->format('Y-m-d') }}"
                                            data-kota="{{ $event->kota }}"
                                            data-provinsi="{{ $event->provinsi ?? '-' }}"
                                            data-lokasi="{{ $event->lokasi }}"
                                            data-provinsi="{{ $event->id_provinsi }}"
                                            data-id-kota="{{ $event->id_kota }}"
                                            data-htm="{{ $event->htm }}"
                                            data-kelas="{{ $event->kelasPertandingan }}"
                                            data-sumber="{{ $event->sumber }}"
                                            data-deskripsi="{{ $event->deskripsi }}">
                                            Edit
                                        </button>
                                        <form action="{{ route('admin.event.destroy', $event->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus event \'{{ addslashes($event->nama) }}\'?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    Belum ada data event. Klik "+ Tambah Event" untuk menambahkan.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($events->hasPages())
                    <div class="p-3 border-top d-flex justify-content-center">
                        {{ $events->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>

            {{-- TAB 2: CRUD CLUB --}}
            <div class="tab-pane fade {{ $isClubTabActive ? 'show active' : '' }}" id="content-clubs" role="tabpanel" aria-labelledby="tab-clubs">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead>
                            <tr>
                                <th>Nama Club</th>
                                <th>Induk Organisasi</th>
                                <th>Kota & Provinsi</th>
                                <th>Pemilik / User</th>
                                <th class="text-center" style="width: 190px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($clubs as $club)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        @if($club->logo && $club->logo !== 'default_club.png')
                                            <img src="{{ asset('storage/' . $club->logo) }}" alt="Logo" style="width: 28px; height: 28px; border-radius: 6px; object-fit: cover;">
                                        @else
                                            <div style="width: 28px; height: 28px; border-radius: 6px; background: #e2e8f0; display: inline-flex; align-items: center; justify-content: center; font-size: 11px; font-weight: bold;">CL</div>
                                        @endif
                                        <span class="member-name">{{ $club->nama }}</span>
                                    </div>
                                </td>
                                <td>{{ $club->induk_organisasi }}</td>
                                <td>{{ $club->city }}</td>
                                <td>{{ $club->user->nama ?? $club->user->username ?? 'Admin' }}</td>
                                <td>
                                    <div class="d-flex justify-content-center gap-1">
                                        <button type="button" class="btn btn-sm btn-outline-info btn-detail-club"
                                            data-id="{{ $club->id }}"
                                            data-nama="{{ $club->nama }}"
                                            data-induk="{{ $club->induk_organisasi }}"
                                            data-city="{{ $club->kota?->kota ?? $club->city }}"
                                            data-id-kota="{{ $club->id_kota }}"
                                            data-provinsi="{{ $club->id_provinsi }}"
                                            data-gform="{{ $club->gform_link ?? '-' }}"
                                            data-deskripsi="{{ $club->deskripsi }}"
                                            data-pemilik="{{ $club->user->nama ?? '-' }}"
                                            data-logo="{{ $club->logo && $club->logo !== 'default_club.png' ? asset('storage/' . $club->logo) : '' }}">
                                            Detail
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-primary btn-edit-club"
                                            data-id="{{ $club->id }}"
                                            data-nama="{{ $club->nama }}"
                                            data-induk="{{ $club->induk_organisasi }}"
                                            data-city="{{ $club->kota?->kota ?? $club->city }}"
                                            data-id-kota="{{ $club->id_kota }}"
                                            data-provinsi="{{ $club->id_provinsi }}"
                                            data-gform="{{ $club->gform_link }}"
                                            data-deskripsi="{{ $club->deskripsi }}">
                                            Edit
                                        </button>
                                        <form action="{{ route('admin.club.destroy', $club->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus club \'{{ addslashes($club->nama) }}\'?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    Belum ada data club. Klik "+ Tambah Club" untuk menambahkan.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($clubs->hasPages())
                    <div class="p-3 border-top d-flex justify-content-center">
                        {{ $clubs->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</div>

{{-- ======================================================== --}}
{{-- MODALS EVENT                                              --}}
{{-- ======================================================== --}}

{{-- Modal Tambah Event --}}
<div class="modal fade" id="modalTambahEvent" tabindex="-1" aria-labelledby="modalTambahEventLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="{{ route('admin.event.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTambahEventLabel">Tambah Event Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Nama Event <span class="text-danger">*</span></label>
                        <input type="text" name="nama" class="form-control" required placeholder="Contoh: Tactical Airsoft Challenge">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tanggal <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Penyelenggara <span class="text-danger">*</span></label>
                        <input type="text" name="penyelenggara" class="form-control" required placeholder="Contoh: Komunitas Airsoft Jabar">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Provinsi</label>
                        <select name="id_provinsi" id="dashCreateEventProvinsi" class="form-select" required>
                            <option value="">Pilih Provinsi...</option>
                            @foreach($provinsi as $prov)
                                <option value="{{ $prov->id }}">{{ $prov->provinsi }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Kota <span class="text-danger">*</span></label>
                        <select name="id_kota" id="dashCreateEventKota" class="form-select" required>
                            <option value="">Pilih Kota...</option>
                            @foreach($allKota ?? [] as $k)
                                <option value="{{ $k->id }}" data-provinsi="{{ $k->id_provinsi }}">{{ $k->kota }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Lokasi Lengkap</label>
                        <input type="text" name="lokasi" class="form-control" placeholder="Contoh: Lapangan Tembak Sentul">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">HTM (Rp)</label>
                        <input type="number" name="htm" class="form-control" min="0" placeholder="Kosongkan jika gratis">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Kelas Pertandingan</label>
                        <input type="text" name="kelasPertandingan" class="form-control" placeholder="Contoh: Open, Junior, Pro">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Sumber / Tautan Pendaftaran</label>
                        <input type="text" name="sumber" class="form-control" placeholder="https://...">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="deskripsi" class="form-control" rows="3" placeholder="Rincian informasi event..."></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Poster Event (Maks. 3)</label>
                        <input type="file" name="poster[]" class="form-control" multiple accept="image/*">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Event</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Edit Event --}}
<div class="modal fade" id="modalEditEvent" tabindex="-1" aria-labelledby="modalEditEventLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="formEditEvent" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEditEventLabel">Edit Event</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Nama Event <span class="text-danger">*</span></label>
                        <input type="text" id="editEventNama" name="nama" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tanggal <span class="text-danger">*</span></label>
                        <input type="date" id="editEventTanggal" name="tanggal" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Penyelenggara <span class="text-danger">*</span></label>
                        <input type="text" id="editEventPenyelenggara" name="penyelenggara" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Provinsi</label>
                        <select id="editEventProvinsi" name="id_provinsi" class="form-select">
                            <option value="">Pilih Provinsi...</option>
                            @foreach($provinsi as $prov)
                                <option value="{{ $prov->id }}">{{ $prov->provinsi }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Kota <span class="text-danger">*</span></label>
                        <select id="editEventKota" name="id_kota" class="form-select" required>
                            <option value="">Pilih Kota...</option>
                            @foreach($allKota ?? [] as $k)
                                <option value="{{ $k->id }}" data-provinsi="{{ $k->id_provinsi }}">{{ $k->kota }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Lokasi Lengkap</label>
                        <input type="text" id="editEventLokasi" name="lokasi" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">HTM (Rp)</label>
                        <input type="number" id="editEventHtm" name="htm" class="form-control" min="0">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Kelas Pertandingan</label>
                        <input type="text" id="editEventKelas" name="kelasPertandingan" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Sumber / Tautan Pendaftaran</label>
                        <input type="text" id="editEventSumber" name="sumber" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Deskripsi</label>
                        <textarea id="editEventDeskripsi" name="deskripsi" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Ganti Poster (Maks. 3, opsional)</label>
                        <input type="file" name="poster[]" class="form-control" multiple accept="image/*">
                        <small class="text-muted">Biarkan kosong jika tidak ingin mengubah poster saat ini.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Detail Event --}}
<div class="modal fade" id="modalDetailEvent" tabindex="-1" aria-labelledby="modalDetailEventLabel" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalDetailEventLabel">Detail Event</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3 text-center" id="detailEventPosterContainer" style="display: none;">
                    <img id="detailEventPoster" src="" alt="Poster" class="img-fluid rounded" style="max-height: 250px;">
                </div>
                <table class="table table-sm table-borderless">
                    <tbody>
                        <tr>
                            <td class="text-muted" style="width: 130px;">Nama Event</td>
                            <td class="fw-bold" id="detailEventNama">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Tanggal</td>
                            <td id="detailEventTanggal">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Penyelenggara</td>
                            <td id="detailEventPenyelenggara">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Kota & Provinsi</td>
                            <td id="detailEventWilayah">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Lokasi</td>
                            <td id="detailEventLokasi">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted">HTM</td>
                            <td id="detailEventHtm">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Kelas</td>
                            <td id="detailEventKelas">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Sumber</td>
                            <td id="detailEventSumber">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Deskripsi</td>
                            <td id="detailEventDeskripsi">-</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- ======================================================== --}}
{{-- MODALS CLUB                                               --}}
{{-- ======================================================== --}}

{{-- Modal Tambah Club --}}
<div class="modal fade" id="modalTambahClub" tabindex="-1" aria-labelledby="modalTambahClubLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="{{ route('admin.club.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTambahClubLabel">Tambah Club Baru</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Nama Club <span class="text-danger">*</span></label>
                        <input type="text" name="nama" class="form-control" required placeholder="Contoh: Ghost Squad Airsoft">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Induk Organisasi <span class="text-danger">*</span></label>
                        <input type="text" name="induk_organisasi" class="form-control" required placeholder="Contoh: Porgasi / FAI">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Provinsi <span class="text-danger">*</span></label>
                        <select name="id_provinsi" id="dashCreateClubProvinsi" class="form-select" required>
                            <option value="">Pilih Provinsi...</option>
                            @foreach($provinsi as $prov)
                                <option value="{{ $prov->id }}">{{ $prov->provinsi }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Kota / Daerah <span class="text-danger">*</span></label>
                        <select name="id_kota" id="dashCreateClubCity" class="form-select" required>
                            <option value="">Pilih Kota / Daerah...</option>
                            @foreach($allKota ?? [] as $k)
                                <option value="{{ $k->id }}" data-provinsi="{{ $k->id_provinsi }}" data-kota="{{ $k->kota }}">{{ $k->kota }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Link Formulir Pendaftaran (GForm / Web)</label>
                        <input type="text" name="gform_link" class="form-control" placeholder="https://forms.gle/...">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Deskripsi Club <span class="text-danger">*</span></label>
                        <textarea name="deskripsi" class="form-control" rows="3" required placeholder="Profil singkat dan aktivitas club..."></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Logo Club</label>
                        <input type="file" name="logo" class="form-control" accept="image/*">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Club</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Edit Club --}}
<div class="modal fade" id="modalEditClub" tabindex="-1" aria-labelledby="modalEditClubLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form id="formEditClub" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title" id="modalEditClubLabel">Edit Club</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Nama Club <span class="text-danger">*</span></label>
                        <input type="text" id="editClubNama" name="nama" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Induk Organisasi <span class="text-danger">*</span></label>
                        <input type="text" id="editClubInduk" name="induk_organisasi" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Provinsi <span class="text-danger">*</span></label>
                        <select id="editClubProvinsi" name="id_provinsi" class="form-select" required>
                            <option value="">Pilih Provinsi...</option>
                            @foreach($provinsi as $prov)
                                <option value="{{ $prov->id }}">{{ $prov->provinsi }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Kota / Daerah <span class="text-danger">*</span></label>
                        <select id="editClubCity" name="id_kota" class="form-select" required>
                            <option value="">Pilih Kota / Daerah...</option>
                            @foreach($allKota ?? [] as $k)
                                <option value="{{ $k->id }}" data-provinsi="{{ $k->id_provinsi }}" data-kota="{{ $k->kota }}">{{ $k->kota }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Link Formulir Pendaftaran</label>
                        <input type="text" id="editClubGform" name="gform_link" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Deskripsi Club <span class="text-danger">*</span></label>
                        <textarea id="editClubDeskripsi" name="deskripsi" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Ganti Logo Club (opsional)</label>
                        <input type="file" name="logo" class="form-control" accept="image/*">
                        <small class="text-muted">Biarkan kosong jika tidak ingin mengubah logo club.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal Detail Club --}}
<div class="modal fade" id="modalDetailClub" tabindex="-1" aria-labelledby="modalDetailClubLabel" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalDetailClubLabel">Detail Club</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3 text-center" id="detailClubLogoContainer" style="display: none;">
                    <img id="detailClubLogo" src="" alt="Logo" class="img-fluid rounded" style="max-height: 120px; object-fit: contain;">
                </div>
                <table class="table table-sm table-borderless">
                    <tbody>
                        <tr>
                            <td class="text-muted" style="width: 140px;">Nama Club</td>
                            <td class="fw-bold" id="detailClubNama">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Induk Organisasi</td>
                            <td id="detailClubInduk">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Kota & Provinsi</td>
                            <td id="detailClubCity">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Pemilik / User</td>
                            <td id="detailClubPemilik">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Form Pendaftaran</td>
                            <td id="detailClubGform">-</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Deskripsi</td>
                            <td id="detailClubDeskripsi">-</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // --- DYNAMIC PROVINSI -> KOTA FILTERING ---
    function bindSelectPair(provSelectId, citySelectId, placeholder = 'Pilih Kota...') {
        const pSel = document.getElementById(provSelectId);
        const cSel = document.getElementById(citySelectId);
        if (!pSel || !cSel) return () => {};
        const allOpts = Array.from(cSel.querySelectorAll('option')).filter(o => o.value !== '');

        function filter(selectedVal = null) {
            const provId = pSel.value;
            const activeVal = selectedVal !== null ? selectedVal : cSel.value;
            cSel.innerHTML = `<option value="">${placeholder}</option>`;
            allOpts.forEach(opt => {
                if (!provId || opt.dataset.provinsi === provId) {
                    const clone = opt.cloneNode(true);
                    if (clone.value === String(activeVal) || clone.dataset.kota === String(activeVal) || clone.textContent.trim() === String(activeVal)) {
                        clone.selected = true;
                    }
                    cSel.appendChild(clone);
                }
            });
        }

        pSel.addEventListener('change', () => filter());
        return filter;
    }

    const filterDashCreateEvent = bindSelectPair('dashCreateEventProvinsi', 'dashCreateEventKota', 'Pilih Kota...');
    const filterDashEditEvent = bindSelectPair('editEventProvinsi', 'editEventKota', 'Pilih Kota...');
    const filterDashCreateClub = bindSelectPair('dashCreateClubProvinsi', 'dashCreateClubCity', 'Pilih Kota / Daerah...');
    const filterDashEditClub = bindSelectPair('editClubProvinsi', 'editClubCity', 'Pilih Kota / Daerah...');
    // --- EVENT: EDIT MODAL ---
    document.querySelectorAll('.btn-edit-event').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const form = document.getElementById('formEditEvent');
            form.action = `/admin/event/${id}`;

            document.getElementById('editEventNama').value = this.dataset.nama || '';
            document.getElementById('editEventTanggal').value = this.dataset.tanggal || '';
            document.getElementById('editEventPenyelenggara').value = this.dataset.penyelenggara || '';
            const provId = this.dataset.provinsi || '';
            const kotaId = this.dataset.idKota || '';
            document.getElementById('editEventProvinsi').value = provId;
            if (typeof filterDashEditEvent === 'function') filterDashEditEvent(kotaId);
            document.getElementById('editEventLokasi').value = this.dataset.lokasi || '';

            document.getElementById('editEventHtm').value = this.dataset.htm || '';
            document.getElementById('editEventKelas').value = this.dataset.kelas || '';
            document.getElementById('editEventSumber').value = this.dataset.sumber || '';
            document.getElementById('editEventDeskripsi').value = this.dataset.deskripsi || '';

            const modal = new bootstrap.Modal(document.getElementById('modalEditEvent'));
            modal.show();
        });
    });

    // --- EVENT: DETAIL MODAL ---
    document.querySelectorAll('.btn-detail-event').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('detailEventNama').textContent = this.dataset.nama || '-';
            document.getElementById('detailEventTanggal').textContent = this.dataset.tanggal || '-';
            document.getElementById('detailEventPenyelenggara').textContent = this.dataset.penyelenggara || '-';
            const detailWilayah = document.getElementById('detailEventWilayah');
            if (detailWilayah) {
                detailWilayah.textContent = (this.dataset.kota || '-') + ' (' + (this.dataset.provinsi || '-') + ')';
            }
            document.getElementById('detailEventLokasi').textContent = this.dataset.lokasi || '-';
            
            const htm = parseInt(this.dataset.htm, 10);
            document.getElementById('detailEventHtm').textContent = (htm && htm > 0) ? 'Rp ' + htm.toLocaleString('id-ID') : 'Gratis';
            document.getElementById('detailEventKelas').textContent = this.dataset.kelas || '-';
            document.getElementById('detailEventSumber').textContent = this.dataset.sumber || '-';
            document.getElementById('detailEventDeskripsi').textContent = this.dataset.deskripsi || '-';

            const posterContainer = document.getElementById('detailEventPosterContainer');
            const posterImg = document.getElementById('detailEventPoster');
            let posters = [];
            try {
                posters = JSON.parse(this.dataset.posters || '[]');
            } catch(e) {
                posters = [];
            }
            if (posters && posters.length > 0) {
                posterImg.src = '/storage/' + posters[0];
                posterContainer.style.display = 'block';
            } else {
                posterContainer.style.display = 'none';
            }

            const modal = new bootstrap.Modal(document.getElementById('modalDetailEvent'));
            modal.show();
        });
    });

    // --- CLUB: EDIT MODAL ---
    document.querySelectorAll('.btn-edit-club').forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const form = document.getElementById('formEditClub');
            form.action = `/admin/club/${id}`;

            document.getElementById('editClubNama').value = this.dataset.nama || '';
            document.getElementById('editClubInduk').value = this.dataset.induk || '';
            const clubProv = this.dataset.provinsi || '';
            const clubCity = this.dataset.idKota || this.dataset.city || '';
            document.getElementById('editClubProvinsi').value = clubProv;
            if (typeof filterDashEditClub === 'function') filterDashEditClub(clubCity);

            document.getElementById('editClubGform').value = this.dataset.gform || '';
            document.getElementById('editClubDeskripsi').value = this.dataset.deskripsi || '';

            const modal = new bootstrap.Modal(document.getElementById('modalEditClub'));
            modal.show();
        });
    });

    // --- CLUB: DETAIL MODAL ---
    document.querySelectorAll('.btn-detail-club').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('detailClubNama').textContent = this.dataset.nama || '-';
            document.getElementById('detailClubInduk').textContent = this.dataset.induk || '-';
            document.getElementById('detailClubCity').textContent = this.dataset.city || '-';
            document.getElementById('detailClubPemilik').textContent = this.dataset.pemilik || '-';
            
            const gform = this.dataset.gform;
            const gformEl = document.getElementById('detailClubGform');
            if (gform && gform !== '-' && gform.startsWith('http')) {
                gformEl.innerHTML = `<a href="${gform}" target="_blank" class="text-primary">${gform}</a>`;
            } else {
                gformEl.textContent = gform || '-';
            }
            
            document.getElementById('detailClubDeskripsi').textContent = this.dataset.deskripsi || '-';

            const logoContainer = document.getElementById('detailClubLogoContainer');
            const logoImg = document.getElementById('detailClubLogo');
            const logo = this.dataset.logo;
            if (logo) {
                logoImg.src = logo;
                logoContainer.style.display = 'block';
            } else {
                logoContainer.style.display = 'none';
            }

            const modal = new bootstrap.Modal(document.getElementById('modalDetailClub'));
            modal.show();
        });
    });

    // --- ACTIVITY TREND TOOLTIPS & YEAR SWITCHER ---
    let trendTooltips = [];
    function initTrendTooltips() {
        trendTooltips.forEach(t => t.dispose());
        trendTooltips = [];
        const tooltipElements = document.querySelectorAll('#dashboardBarChart [data-bs-toggle="tooltip"]');
        tooltipElements.forEach(el => {
            trendTooltips.push(new bootstrap.Tooltip(el));
        });
    }
    initTrendTooltips();

    const yearSelect = document.getElementById('dashboardYearSelect');
    const yearForm = document.getElementById('yearFilterForm');
    const trendBadge = document.getElementById('trendYearBadge');
    const barChartContainer = document.getElementById('dashboardBarChart');
    const btnYearNavs = document.querySelectorAll('.btn-year-nav');

    function loadYearData(targetYear) {
        if (!targetYear) return;
        
        const url = new URL('{{ route('admin.dashboard') }}', window.location.origin);
        url.searchParams.set('year', targetYear);
        url.searchParams.set('ajax', '1');
        const currentSearch = new URLSearchParams(window.location.search).get('search') || new URLSearchParams(window.location.search).get('q');
        if (currentSearch) url.searchParams.set('search', currentSearch);

        if (barChartContainer) barChartContainer.style.opacity = '0.5';

        fetch(url.toString(), {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(res => {
            if (!res.ok) throw new Error('Network error');
            return res.json();
        })
        .then(data => {
            if (barChartContainer) barChartContainer.style.opacity = '1';

            if (trendBadge) {
                trendBadge.innerHTML = `Tahun ${data.selectedYear} &bull; ${data.yearTotalActivity} Aktivitas`;
            }

            if (yearSelect) {
                let optionExists = false;
                for (let i = 0; i < yearSelect.options.length; i++) {
                    if (parseInt(yearSelect.options[i].value) === parseInt(data.selectedYear)) {
                        yearSelect.selectedIndex = i;
                        optionExists = true;
                        break;
                    }
                }
                if (!optionExists) {
                    const newOpt = new Option(data.selectedYear, data.selectedYear, true, true);
                    yearSelect.add(newOpt);
                }
            }

            btnYearNavs.forEach(btn => {
                const isPrev = btn.querySelector('.bi-chevron-left');
                const nextYear = isPrev ? parseInt(data.selectedYear) - 1 : parseInt(data.selectedYear) + 1;
                btn.dataset.year = nextYear;
                btn.title = isPrev ? `Tahun Sebelumnya (${nextYear})` : `Tahun Berikutnya (${nextYear})`;
                const btnUrl = new URL(btn.href, window.location.origin);
                btnUrl.searchParams.set('year', nextYear);
                btn.href = btnUrl.toString();
            });

            if (barChartContainer && data.monthlyTrend) {
                let html = '';
                data.monthlyTrend.forEach(m => {
                    const tooltipContent = `<div class='text-start'><strong>${m.full} ${data.selectedYear}</strong><br><span class='badge bg-light text-dark mb-1'>Total: ${m.total} Aktivitas</span><br>&bull; Event: ${m.events}<br>&bull; Club: ${m.clubs}<br>&bull; User: ${m.users}<br>&bull; Produk: ${m.products}</div>`;
                    const emptyClass = m.total === 0 ? 'bar-empty' : '';
                    const currentClass = m.is_current ? 'bar-current' : '';
                    const labelClass = m.is_current ? 'fw-bold text-primary' : '';
                    const dotHtml = m.is_current ? '<span class="current-dot" style="display: block; width: 4px; height: 4px; background: #2563eb; border-radius: 50%; margin: 2px auto 0;"></span>' : '';
                    const valText = m.total > 0 ? m.total : '';

                    html += `
                        <div class="bar-col position-relative" 
                             data-month="${m.month}"
                             data-bs-toggle="tooltip" 
                             data-bs-placement="top" 
                             data-bs-html="true"
                             title="${tooltipContent.replace(/"/g, '&quot;')}">
                            <span class="bar-val">${valText}</span>
                            <div class="bar ${emptyClass} ${currentClass}" style="height: ${m.height}%;"></div>
                            <div class="bar-label ${labelClass}">
                                ${m.short}
                                ${dotHtml}
                            </div>
                        </div>
                    `;
                });
                barChartContainer.innerHTML = html;
                initTrendTooltips();
            }

            const pageUrl = new URL(window.location.href);
            pageUrl.searchParams.set('year', data.selectedYear);
            window.history.pushState({ year: data.selectedYear }, '', pageUrl.toString());
        })
        .catch(() => {
            if (yearForm) yearForm.submit();
        });
    }

    if (yearSelect) {
        yearSelect.addEventListener('change', function() {
            loadYearData(this.value);
        });
    }

    btnYearNavs.forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            loadYearData(this.dataset.year);
        });
    });
});
</script>
@endpush
@endsection
