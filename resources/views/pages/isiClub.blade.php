@extends('layout/app')

@php
    $namaClub = $club->nama;
    $deskripsi = $club->deskripsi ?: __('Informasi lengkap mengenai club belum tersedia.');
    $wilayah = collect([$club->kota?->kota ?? $club->city, $provinsi?->provinsi])->filter()->implode(', ');
    $kontributor = $club->user?->nama ?? __('Kontributor');
@endphp

@section('title', $namaClub . ' - Airunovin')

@push('styles')
<style>
    .club-detail__hero,
    .club-detail__panel {
        border: 1px solid #dfe5e8;
        background: #fff;
        box-shadow: 0 10px 28px rgba(31, 49, 58, .07);
    }

    .club-detail__logo {
        min-height: 360px;
        background: linear-gradient(135deg, #eef7f4, #f7f9f8);
    }

    .club-detail__logo img {
        max-width: 82%;
        max-height: 330px;
        object-fit: contain;
    }

    .club-detail__stat {
        background: #f7faf9;
        border: 1px solid #e6eeeb;
    }
</style>
@endpush

@section('content')
    <div class="container py-4 py-lg-5">
        <nav aria-label="Breadcrumb" class="mb-4">
            <a href="{{ route('club') }}" class="text-decoration-none">{{ __('Daftar Club') }}</a>
            <span class="text-muted mx-2">/</span>
            <span class="text-muted">{{ $club->nama }}</span>
        </nav>

        {{-- Flash Messages --}}
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if(session('info'))
            <div class="alert alert-info alert-dismissible fade show mb-4" role="alert">
                <i class="bi bi-info-circle-fill me-2"></i> {{ session('info') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="club-detail__hero rounded-3 p-3 p-lg-4 row g-4 g-lg-5 align-items-start">
            <div class="col-12 col-lg-5">
            <div class="club-detail__logo rounded overflow-hidden d-flex align-items-center justify-content-center">
                    <img src="{{ $club->logo_url }}"
                        alt="Logo {{ $namaClub }}"
                        class="img-fluid"
                        style="max-height: 360px; object-fit: contain;">
                </div>
            </div>

            <div class="col-12 col-lg-7">
                <p class="text-uppercase text-primary small fw-semibold mb-2">{{ __('Profil Club') }}</p>
                <h1 class="display-6 fw-bold mb-3">{{ $namaClub }}</h1>
                <p class="lead text-muted mb-4">{{ $deskripsi }}</p>

                <div class="row g-3 mb-4">
                    <div class="col-sm-6">
                        <div class="club-detail__stat rounded p-3 h-100">
                            <small class="text-muted d-block mb-1">{{ __('Wilayah') }}</small>
                            <strong>{{ $wilayah ?: '-' }}</strong>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="club-detail__stat rounded p-3 h-100">
                            <small class="text-muted d-block mb-1">{{ __('Organisasi induk') }}</small>
                            <strong>{{ $club->induk_organisasi ?: __('Mandiri') }}</strong>
                        </div>
                    </div>
                </div>

                {{-- STATUS KEANGGOTAAN & AKSI BERGABUNG / FORUM CLUB --}}
                <div class="mb-4">
                    @auth
                        @if(Auth::user()->canAccessClubForum($club))
                            <div class="alert alert-success d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 mb-3">
                                <div>
                                    <i class="bi bi-shield-check-fill fs-5 text-success me-2"></i>
                                    <strong>{{ __('Status:') }}</strong> {{ Auth::user()->isOwnerOf($club) ? __('Anda adalah Pemilik Club.') : __('Anda adalah Member Resmi Club.') }}
                                </div>
                                <a href="{{ route('club.forum', $club->id) }}" class="btn btn-warning text-dark btn-sm fw-bold">
                                    <i class="bi bi-chat-dots-fill me-1"></i> {{ __('Forum Club') }}
                                </a>
                            </div>
                        @elseif(Auth::user()->isPendingClubMember($club->id))
                            <div class="alert alert-warning border-warning p-3 mb-3">
                                <div class="d-flex align-items-start gap-2 mb-2">
                                    <i class="bi bi-hourglass-split fs-4 text-warning"></i>
                                    <div>
                                        <strong class="d-block">{{ __('Pengajuan Anda Sedang Ditinjau') }}</strong>
                                        <span class="small text-muted">
                                            {!! __('Pendaftaran Anda ke :nama sedang menunggu verifikasi oleh pemilik club.', ['nama' => '<strong>' . e($club->nama) . '</strong>']) !!}
                                        </span>
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap gap-2 mt-2 pt-2 border-top">
                                    @if ($club->gform_link)
                                        <a href="{{ $club->gform_link }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-box-arrow-up-right me-1"></i> {{ __('Buka Google Form Club') }}
                                        </a>
                                    @endif
                                    <form method="POST" action="{{ route('club.cancelJoin', $club->id) }}" onsubmit="return confirm('{{ __('Batalkan pengajuan pendaftaran ke club ini?') }}');">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-x-circle me-1"></i> {{ __('Batalkan Pengajuan') }}
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @elseif(Auth::user()->id_club)
                            <div class="alert alert-info py-2 px-3 small mb-3">
                                <i class="bi bi-info-circle-fill me-1"></i> {!! __('Anda saat ini terdaftar di :nama.', ['nama' => '<strong>' . e(Auth::user()->club?->nama ?? __('club lain')) . '</strong>']) !!}
                            </div>
                        @else
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalDaftarClub">
                                    <i class="bi bi-person-plus-fill me-1"></i> {{ __('Daftar / Gabung Club') }}
                                </button>
                            </div>
                        @endif
                    @else
                        <div class="alert alert-light border py-2 px-3 small mb-3">
                            <a href="{{ route('login') }}" class="fw-bold text-decoration-none">{{ __('Masuk') }}</a> {{ __('untuk mendaftar ke club ini.') }}
                        </div>
                    @endauth

                    <div class="d-flex flex-wrap gap-2">
                        @if (Auth::check() && Auth::user()->canAccessClubForum($club))
                            <a href="{{ route('club.forum', $club->id) }}" class="btn btn-warning text-dark fw-semibold">
                                <i class="bi bi-chat-dots-fill me-1"></i> {{ __('Forum Club') }}
                            </a>
                        @endif

                        @if ($club->gform_link)
                            <a href="{{ $club->gform_link }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary">
                                <i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i> {{ __('Formulir Pendaftaran') }}
                            </a>
                        @endif
                        <a href="{{ route('club') }}" class="btn btn-outline-secondary">{{ __('Daftar Club') }}</a>
                    </div>
                </div>

                <section aria-labelledby="deskripsi-club" class="mt-4">
                    <h2 id="deskripsi-club" class="h5">{{ __('Tentang Club') }}</h2>
                    <p class="mb-0" style="white-space: pre-line;">{{ $deskripsi }}</p>
                </section>

                <section class="mt-4" aria-labelledby="kontributor-club">
                    <h2 id="kontributor-club" class="h5">{{ __('Kontributor') }}</h2>
                    <div class="d-flex align-items-center gap-2">
                        <img src="{{ $club->user?->profile_picture_url ?? asset('img/blankPhotoProfile.png') }}"
                            alt="Profil {{ $kontributor }}"
                            width="40"
                            height="40"
                            class="rounded-circle object-fit-cover">
                        <span class="fw-semibold">{{ $kontributor }}</span>
                    </div>
                </section>
            </div>
        </div>

        @if($clubs->isNotEmpty())
            <section class="mt-5" aria-labelledby="club-lainnya">
                <div class="d-flex justify-content-between align-items-end mb-3">
                    <div>
                        <p class="text-uppercase text-muted small fw-semibold mb-1">{{ __('Komunitas lain') }}</p>
                        <h2 id="club-lainnya" class="h4 fw-bold mb-0">{{ __('Club lainnya') }}</h2>
                    </div>
                    <a href="{{ route('club') }}" class="small text-decoration-none">{{ __('Lihat Semua') }}</a>
                </div>
                <div class="row justify-content-center g-2">
                    @foreach($clubs as $relatedClub)
                        <div class="col-auto mb-2">
                            <a href="{{ route('isiClub', $relatedClub) }}" class="text-decoration-none text-dark">
                                <div class="card h-100" style="width: 13rem;">
                                    <div class="card-img-top d-flex align-items-center justify-content-center bg-light" style="height: 200px; overflow: hidden; border-radius: 8px 8px 0 0;">
                                        <img src="{{ $relatedClub?->logo_url ?? asset('img/balnkLogo.png') }}" alt="Organization logo" class="img-fluid" style="width: 100%; height: 100%; object-fit: cover;" loading="lazy" onerror="this.onerror=null; this.src='{{ asset('img/balnkLogo.png') }}'">
                                    </div>
                                    <div class="card-body d-flex flex-column">
                                        <h5 class="card-title fw-bold text-truncate" title="{{ $relatedClub->nama }}">{{ $relatedClub->nama }}</h5>
                                        <ul class="list-unstyled small mb-0">
                                            <li class="mb-1">
                                                <span class="d-inline-flex align-items-center justify-content-center rounded bg-light text-muted me-1" style="width: 24px; height: 24px;"><i class="bi bi-geo-alt" aria-hidden="true"></i></span>
                                                <span class="text-muted">{{ $relatedClub->kota?->kota ?? $relatedClub->city }}</span>
                                            </li>
                                            <li>
                                                <span class="d-inline-flex align-items-center justify-content-center rounded bg-light text-muted me-1" style="width: 24px; height: 24px;"><i class="bi bi-building" aria-hidden="true"></i></span>
                                                <span class="text-muted">{{ $relatedClub->induk_organisasi}}</span>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
    </div>

    {{-- MODAL PENDAFTARAN CLUB DENGAN FORMULIR GFORM --}}
    @auth
    @if(!Auth::user()->id_club)
    <div class="modal fade" id="modalDaftarClub" tabindex="-1" aria-labelledby="modalDaftarClubLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="modalDaftarClubLabel">
                        <i class="bi bi-shield-plus text-success me-1"></i> {{ __('Pendaftaran :nama', ['nama' => $club->nama]) }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
                </div>
                <form method="POST" action="{{ route('club.join', $club->id) }}">
                    @csrf
                    <div class="modal-body">
                        <p class="text-muted small mb-3">
                            {!! __('Untuk bergabung sebagai anggota resmi :nama, silakan ikuti tahapan pendaftaran dan verifikasi berikut:', ['nama' => '<strong>' . e($club->nama) . '</strong>']) !!}
                        </p>

                        <div class="card bg-light border p-3 mb-3">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="badge bg-primary rounded-circle" style="width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center;">1</span>
                                <strong class="small">{{ __('Lengkapi Formulir Resmi Club (GForm)') }}</strong>
                            </div>
                            <p class="small text-muted mb-2">
                                {{ __('Isi data diri, unit airsoft, dan identitas Anda pada formulir eksternal club.') }}
                            </p>
                            @if ($club->gform_link)
                                <a href="{{ $club->gform_link }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-sm w-100">
                                    <i class="bi bi-box-arrow-up-right me-1"></i> {{ __('Buka Google Form Pendaftaran') }}
                                </a>
                            @else
                                <div class="text-muted small fst-italic">
                                    {{ __('(Club ini tidak menyematkan link GForm eksternal, pengajuan akan langsung dikirim ke pemilik).') }}
                                </div>
                            @endif
                        </div>

                        <div class="card bg-light border p-3 mb-3">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="badge bg-primary rounded-circle" style="width: 24px; height: 24px; display: inline-flex; align-items: center; justify-content: center;">2</span>
                                <strong class="small">{{ __('Verifikasi oleh Pemilik Club') }}</strong>
                            </div>
                            <p class="small text-muted mb-0">
                                {{ __('Setelah Anda mengirim pengajuan, pemilik club akan mencocokkan data formulir Anda di dashboard. Anda akan menerima notifikasi begitu pendaftaran disetujui.') }}
                            </p>
                        </div>

                        <div class="form-check p-2 bg-white border rounded">
                            <input class="form-check-input ms-1 me-2" type="checkbox" id="checkGformFilled" required>
                            <label class="form-check-label small fw-semibold" for="checkGformFilled">
                                {{ __('Saya telah melengkapi formulir pendaftaran resmi club di atas dan bersedia mematuhi aturan club.') }}
                            </label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                        <button type="submit" class="btn btn-success btn-sm">
                            <i class="bi bi-send-check me-1"></i> {{ __('Kirim Pengajuan Pendaftaran') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif
    @endauth
@endsection
