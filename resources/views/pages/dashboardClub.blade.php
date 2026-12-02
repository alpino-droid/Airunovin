@extends('layout/dashboard')

@section('title', __('Dashboard Club'))

@section('content')
<div class="container-fluid px-3 px-lg-5 py-4">
   {{-- Header Halaman --}}
   <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
      <div>
         <p class="text-uppercase text-primary fw-semibold small mb-1">{{ __('Dashboard Club') }}</p>
         <h1 class="h2 fw-bold mb-1">
            @if($club)
               {{ $club->nama }}
            @else
               Club Airsoft
            @endif
         </h1>
         <p class="text-muted mb-0">
            @if(Auth::user()->isClubOwner())
               {{ __('Kelola profil, anggota, dan forum club Anda.') }}
            @elseif(Auth::user()->isClubMember())
               {{ __('Informasi dan forum club yang Anda ikuti.') }}
            @else
               {{ __('Daftar club baru atau gabung dengan club yang tersedia.') }}
            @endif
         </p>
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

   @if($club)
      {{-- KONDISI 1 & 2: USER ADALAH PEMILIK ATAU MEMBER KLUB --}}
      <div class="row g-4">
         {{-- Sidebar Kiri: Kartu Profil Klub & Identitas Peran --}}
         <div class="col-12 col-xl-4">
            <section class="card border-0 shadow-sm h-100">
               <div class="card-body p-4">
                  <div class="text-center mb-3">
                     <div class="mx-auto rounded-circle overflow-hidden bg-white p-1 border shadow-sm mb-3" style="width: 110px; height: 110px;">
                        <img src="{{ $club->logo_url }}"
                             class="w-100 h-100 object-fit-cover rounded-circle"
                             alt="Logo {{ $club->nama }}"
                             id="clubLogoPreview"
                             onerror="this.src='{{ asset('img/balnkLogo.png') }}'">
                     </div>

                     @if(Auth::user()->isClubOwner())
                        <div class="mb-3">
                           <label class="btn btn-outline-primary btn-sm mb-0" for="logo">
                              <i class="bi bi-camera me-1"></i> {{ __('Ganti Logo') }}
                           </label>
                           <input type="file" id="logo" name="logo" form="clubForm" class="d-none" accept="image/jpeg,image/png,image/jpg,image/webp">
                        </div>
                     @endif

                     <h2 class="h5 fw-bold mb-1 text-dark">{{ $club->nama }}</h2>
                     <p class="text-muted small mb-2">{{ $club->city ?? 'Indonesia' }} &bull; {{ $club->induk_organisasi }}</p>

                     {{-- Badge Peran User --}}
                     <div class="d-flex justify-content-center gap-2 mb-3">
                        @if(Auth::user()->isClubOwner())
                           <span class="badge bg-primary px-3 py-2">
                              <i class="bi bi-award-fill me-1"></i> {{ __('Pemilik Club') }}
                           </span>
                        @elseif(Auth::user()->isPendingClubMember())
                           <span class="badge bg-warning text-dark px-3 py-2">
                              <i class="bi bi-hourglass-split me-1"></i> {{ __('Menunggu Verifikasi') }}
                           </span>
                        @else
                           <span class="badge bg-success px-3 py-2">
                              <i class="bi bi-person-check-fill me-1"></i> {{ __('Member Club') }}
                           </span>
                        @endif

                        @if($club->status === 'diterima')
                           <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-2">{{ __('Terverifikasi') }}</span>
                        @elseif($club->status === 'panding')
                           <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2 py-2">{{ __('Menunggu Persetujuan') }}</span>
                        @endif
                     </div>

                     {{-- Tombol Aksi Club --}}
                     <div class="d-grid gap-2 mb-3">
                        <a href="{{ route('club.forum', $club->id) }}" class="btn btn-warning text-dark fw-bold">
                           <i class="bi bi-chat-dots-fill me-1"></i> {{ __('Forum Club') }}
                        </a>
                        <a href="{{ route('isiClub', $club->id) }}" class="btn btn-outline-secondary btn-sm">
                           <i class="bi bi-eye me-1"></i> {{ __('Lihat Halaman Club') }}
                        </a>
                     </div>
                  </div>

                  <hr class="my-3">
                  <div class="row text-center">
                     <div class="col-4 border-end">
                        <strong class="d-block h5 mb-0 text-dark">{{ isset($members) ? $members->count() : 0 }}</strong>
                        <small class="text-muted">{{ __('Anggota') }}</small>
                     </div>
                     <div class="col-4 border-end">
                        <strong class="d-block h5 mb-0 text-dark">{{ $forumsCount ?? 0 }}</strong>
                        <small class="text-muted">{{ __('Diskusi') }}</small>
                     </div>
                     <div class="col-4">
                        <strong class="d-block h5 mb-0 text-dark">0</strong>
                        <small class="text-muted">{{ __('Event') }}</small>
                     </div>
                  </div>

                  {{-- Tombol Keluar dari Klub untuk Member Biasa --}}
                  @if(Auth::user()->isClubMember())
                     <div class="mt-4 pt-3 border-top text-center">
                        <form method="POST" action="{{ route('club.leave') }}" onsubmit="return confirm('{{ __('Yakin ingin keluar dari club :nama?', ['nama' => $club->nama]) }}');">
                           @csrf
                           <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                              <i class="bi bi-box-arrow-right me-1"></i> {{ __('Keluar Club') }}
                           </button>
                        </form>
                     </div>
                  @endif
               </div>
            </section>
         </div>

         {{-- Kolom Kanan: Detail & Pengaturan --}}
         <div class="col-12 col-xl-8">
            @if(Auth::user()->isClubOwner())
               {{-- TAMPILAN KHUSUS PEMILIK KLUB: TABS PROFIL & ANGGOTA --}}
               <div class="card border-0 shadow-sm mb-4">
                  <div class="card-header bg-white p-3 border-bottom">
                     <ul class="nav nav-pills card-header-pills" id="ownerClubTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                           <button class="nav-link active" id="tab-profile-btn" data-bs-toggle="pill" data-bs-target="#tab-profile" type="button" role="tab">
                              <i class="bi bi-gear-fill me-1"></i> {{ __('Profil Club') }}
                           </button>
                        </li>
                        <li class="nav-item" role="presentation">
                           <button class="nav-link" id="tab-members-btn" data-bs-toggle="pill" data-bs-target="#tab-members" type="button" role="tab">
                              <i class="bi bi-people-fill me-1"></i> {{ __('Anggota') }} ({{ isset($members) ? $members->count() : 0 }})
                           </button>
                        </li>
                        <li class="nav-item" role="presentation">
                           <button class="nav-link position-relative" id="tab-pending-btn" data-bs-toggle="pill" data-bs-target="#tab-pending" type="button" role="tab">
                              <i class="bi bi-person-check-fill me-1"></i> {{ __('Permintaan Masuk') }}
                              @if(($pendingMembers ?? collect())->isNotEmpty())
                                 <span class="badge rounded-pill bg-danger ms-1">
                                    {{ $pendingMembers->count() }}
                                 </span>
                              @endif
                           </button>
                        </li>
                     </ul>
                  </div>

                  <div class="card-body p-4">
                     <div class="tab-content" id="ownerClubTabsContent">
                        {{-- Tab 1: Form Profil Club --}}
                        <div class="tab-pane fade show active" id="tab-profile" role="tabpanel">
                           <div class="d-flex justify-content-between align-items-center mb-4">
                              <div>
                                 <h2 class="h5 fw-bold mb-1">{{ __('Informasi Club') }}</h2>
                                 <p class="text-muted small mb-0">{{ __('Ubah data informasi club Anda.') }}</p>
                              </div>
                              <span class="badge bg-light text-muted border">{{ __('Pemilik Club') }}</span>
                           </div>

                           <form id="clubForm" class="row g-3" action="{{ route('dashboardClub.update', $club->id) }}" method="POST" enctype="multipart/form-data">
                              @csrf
                              @method('PUT')
                              <div class="col-md-6">
                                 <label class="form-label fw-semibold" for="clubName">{{ __('Nama Club') }}</label>
                                 <input type="text" class="form-control" id="clubName" name="nama" value="{{ old('nama', $club->nama) }}" placeholder="{{ __('Nama club') }}" required>
                              </div>
                              <div class="col-md-6">
                                 <label class="form-label fw-semibold" for="organization">{{ __('Induk Organisasi') }}</label>
                                 <input type="text" class="form-control" id="organization" name="induk_organisasi" value="{{ old('induk_organisasi', $club->induk_organisasi) }}" placeholder="{{ __('Contoh: Perbakin, FAI, dll') }}" required>
                              </div>
                              <div class="col-md-6">
                                 <label class="form-label fw-semibold" for="province">{{ __('Province') }}</label>
                                 <select class="form-select" id="province" name="id_provinsi" required>
                                    <option value="">{{ __('Pilih Provinsi...') }}</option>
                                    @foreach($provinsi as $prov)
                                       <option value="{{ $prov->id }}" @selected(old('id_provinsi', $club->id_provinsi) == $prov->id)>{{ $prov->provinsi }}</option>
                                    @endforeach
                                 </select>
                              </div>
                              <div class="col-md-6">
                                 <label class="form-label fw-semibold" for="city">{{ __('City') }}</label>
                                 <select class="form-select" id="city" name="id_kota" required>
                                    <option value="">{{ __('Pilih Kota...') }}</option>
                                    @foreach($allKota ?? [] as $k)
                                       <option value="{{ $k->id }}" data-provinsi="{{ $k->id_provinsi }}" @selected(old('id_kota', $club->id_kota) == $k->id || old('city', $club->city) == $k->kota)>{{ $k->kota }}</option>
                                    @endforeach
                                 </select>
                              </div>
                              <div class="col-12">
                                 <label class="form-label fw-semibold" for="description">{{ __('Deskripsi Club') }}</label>
                                 <textarea class="form-control" id="description" name="deskripsi" rows="3" placeholder="{{ __('Deskripsi singkat mengenai club Anda...') }}" required>{{ old('deskripsi', $club->deskripsi) }}</textarea>
                              </div>
                              <div class="col-12">
                                 <label class="form-label fw-semibold" for="registrationLink">{{ __('Link Formulir Pendaftaran (Opsional)') }}</label>
                                 <input type="url" class="form-control" id="registrationLink" name="gform_link" value="{{ old('gform_link', $club->gform_link) }}" placeholder="https://forms.gle/...">
                                 <div class="form-text">{{ __('Member juga dapat bergabung langsung lewat tombol di halaman club.') }}</div>
                              </div>
                              <div class="d-flex justify-content-end mt-4">
                                 <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save me-1"></i> {{ __('Simpan Perubahan') }}
                                 </button>
                              </div>
                           </form>
                        </div>

                        {{-- Tab 2: Anggota Club --}}
                        <div class="tab-pane fade" id="tab-members" role="tabpanel">
                           <div class="d-flex justify-content-between align-items-center mb-3">
                              <div>
                                 <h2 class="h5 fw-bold mb-1">{{ __('Daftar Anggota') }}</h2>
                                 <p class="text-muted small mb-0">{{ __('Anggota yang tergabung di :nama.', ['nama' => $club->nama]) }}</p>
                              </div>
                              <a href="{{ route('club.forum', $club->id) }}" class="btn btn-warning text-dark btn-sm fw-semibold">
                                 <i class="bi bi-chat-dots-fill me-1"></i> {{ __('Forum Club') }}
                              </a>
                           </div>

                           <div class="table-responsive">
                              <table class="table table-hover align-middle">
                                 <thead class="table-light">
                                    <tr>
                                       <th>{{ __('Anggota') }}</th>
                                       <th>Email</th>
                                       <th>WhatsApp</th>
                                       <th>{{ __('Peran') }}</th>
                                       <th class="text-end">{{ __('Aksi') }}</th>
                                    </tr>
                                 </thead>
                                 <tbody>
                                    @forelse($members ?? [] as $m)
                                       <tr>
                                          <td>
                                             <div class="d-flex align-items-center gap-2">
                                                <img src="{{ $m->profile_picture_url }}" class="rounded-circle" style="width: 36px; height: 36px; object-fit: cover;" onerror="this.src='{{ asset('img/blankPhotoProfile.png') }}'">
                                                <div>
                                                   <strong class="d-block small">{{ $m->nama }}</strong>
                                                   <small class="text-muted">{{ '@' . $m->username }}</small>
                                                </div>
                                             </div>
                                          </td>
                                          <td class="small">{{ $m->email }}</td>
                                          <td class="small">
                                             @if($m->phone)
                                                <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $m->phone) }}" target="_blank" class="text-success text-decoration-none">
                                                   <i class="bi bi-whatsapp me-1"></i>{{ $m->phone }}
                                                </a>
                                             @else
                                                <span class="text-muted">-</span>
                                             @endif
                                          </td>
                                          <td>
                                             <span class="badge {{ $m->role_club === 'pemilik' ? 'bg-primary' : 'bg-success' }}">
                                                {{ $m->role_club === 'pemilik' ? __('Pemilik') : __('Member') }}
                                             </span>
                                          </td>
                                          <td class="text-end">
                                             @if($m->id !== Auth::id() && $m->role_club === 'member')
                                                <form method="POST" action="{{ route('club.kick', [$club->id, $m->id]) }}" onsubmit="return confirm('{{ __('Keluarkan :nama dari klub?', ['nama' => $m->nama]) }}');" class="d-inline">
                                                   @csrf
                                                   @method('DELETE')
                                                   <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2 small" title="{{ __('Keluarkan member') }}">
                                                      <i class="bi bi-person-x"></i> {{ __('Keluarkan') }}
                                                   </button>
                                                </form>
                                             @else
                                                <span class="text-muted small">{{ __('Pemilik') }}</span>
                                             @endif
                                          </td>
                                       </tr>
                                    @empty
                                       <tr>
                                          <td colspan="5" class="text-center text-muted py-4">{{ __('Belum ada anggota lain yang bergabung.') }}</td>
                                       </tr>
                                    @endforelse
                                 </tbody>
                              </table>
                           </div>
                        </div>

                        {{-- Tab 3: Permintaan Anggota (Pending Verification) --}}
                        <div class="tab-pane fade" id="tab-pending" role="tabpanel">
                           <div class="d-flex justify-content-between align-items-center mb-3">
                              <div>
                                 <h2 class="h5 fw-bold mb-1">{{ __('Permintaan Pendaftaran Anggota') }}</h2>
                                 <p class="text-muted small mb-0">{{ __('Calon anggota yang telah mengajukan pendaftaran ke :nama.', ['nama' => $club->nama]) }}</p>
                              </div>
                              @if($club->gform_link)
                                 <a href="{{ $club->gform_link }}" target="_blank" class="btn btn-outline-primary btn-sm">
                                    <i class="bi bi-box-arrow-up-right me-1"></i> {{ __('Buka Respon GForm') }}
                                 </a>
                              @endif
                           </div>

                           <div class="alert alert-info py-2 px-3 small d-flex align-items-center gap-2 mb-3">
                              <i class="bi bi-info-circle-fill fs-5"></i>
                              <div>
                                 {{ __('Silakan cocokkan nama, email, atau nomor WhatsApp pelamar dengan respon yang masuk di formulir Google Form club Anda sebelum menyetujui keanggotaan.') }}
                              </div>
                           </div>

                           <div class="table-responsive">
                              <table class="table table-hover align-middle">
                                 <thead class="table-light">
                                    <tr>
                                       <th>{{ __('Calon Anggota') }}</th>
                                       <th>Email</th>
                                       <th>WhatsApp</th>
                                       <th>{{ __('Tanggal Diajukan') }}</th>
                                       <th class="text-end">{{ __('Aksi Verifikasi') }}</th>
                                    </tr>
                                 </thead>
                                 <tbody>
                                    @forelse($pendingMembers ?? [] as $p)
                                       <tr>
                                          <td>
                                             <div class="d-flex align-items-center gap-2">
                                                <img src="{{ $p->profile_picture_url }}" class="rounded-circle" style="width: 36px; height: 36px; object-fit: cover;" onerror="this.src='{{ asset('img/blankPhotoProfile.png') }}'">
                                                <div>
                                                   <strong class="d-block small">{{ $p->nama }}</strong>
                                                   <small class="text-muted">{{ '@' . $p->username }}</small>
                                                </div>
                                             </div>
                                          </td>
                                          <td class="small">{{ $p->email }}</td>
                                          <td class="small">
                                             @if($p->phone)
                                                <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $p->phone) }}" target="_blank" class="text-success text-decoration-none fw-semibold">
                                                   <i class="bi bi-whatsapp me-1"></i>{{ $p->phone }}
                                                </a>
                                             @else
                                                <span class="text-muted">-</span>
                                             @endif
                                          </td>
                                          <td class="small text-muted">
                                             {{ $p->updated_at ? $p->updated_at->translatedFormat('d M Y, H:i') : '-' }}
                                          </td>
                                          <td class="text-end">
                                             <div class="d-flex justify-content-end gap-1">
                                                <form method="POST" action="{{ route('club.member.approve', [$club->id, $p->id]) }}" onsubmit="return confirm('{{ __('Terima :nama sebagai anggota resmi :club?', ['nama' => $p->nama, 'club' => $club->nama]) }}');">
                                                   @csrf
                                                   <button type="submit" class="btn btn-success btn-sm py-1 px-2 small" title="{{ __('Terima Pendaftaran') }}">
                                                      <i class="bi bi-check-lg me-1"></i> {{ __('Terima') }}
                                                   </button>
                                                </form>
                                                <form method="POST" action="{{ route('club.member.reject', [$club->id, $p->id]) }}" onsubmit="return confirm('{{ __('Tolak pendaftaran :nama?', ['nama' => $p->nama]) }}');">
                                                   @csrf
                                                   <button type="submit" class="btn btn-outline-danger btn-sm py-1 px-2 small" title="{{ __('Tolak Pendaftaran') }}">
                                                      <i class="bi bi-x-lg me-1"></i> {{ __('Tolak') }}
                                                   </button>
                                                </form>
                                             </div>
                                          </td>
                                       </tr>
                                    @empty
                                       <tr>
                                          <td colspan="5" class="text-center text-muted py-4">
                                             <i class="bi bi-person-check fs-2 d-block mb-1 text-muted"></i>
                                             {{ __('Tidak ada permintaan pendaftaran anggota baru saat ini.') }}
                                          </td>
                                       </tr>
                                    @endforelse
                                 </tbody>
                              </table>
                           </div>
                        </div>
                     </div>
                  </div>
               </div>
            @elseif(Auth::user()->isPendingClubMember())
               {{-- TAMPILAN KHUSUS CALON MEMBER (PENDING) --}}
               <div class="card border-0 shadow-sm mb-4">
                  <div class="card-body p-4 text-center py-5">
                     <div class="display-5 text-warning mb-3">
                        <i class="bi bi-hourglass-split"></i>
                     </div>
                     <h2 class="h4 fw-bold">{{ __('Pendaftaran Sedang Ditinjau') }}</h2>
                     <p class="text-muted mb-4" style="max-width: 520px; margin: 0 auto;">
                        {!! __('Pengajuan Anda untuk bergabung ke :nama saat ini sedang ditinjau oleh pemilik club.', ['nama' => '<strong>' . e($club->nama) . '</strong>']) !!}
                     </p>
                     @if($club->gform_link)
                        <div class="p-3 bg-light rounded text-start mb-4" style="max-width: 550px; margin: 0 auto;">
                           <div class="d-flex align-items-center gap-2 mb-2">
                              <i class="bi bi-file-earmark-text-fill text-primary fs-5"></i>
                              <strong class="small">{{ __('Pastikan Anda Telah Mengisi Formulir Pendaftaran') }}</strong>
                           </div>
                           <p class="small text-muted mb-3">
                              {{ __('Pemilik club memverifikasi calon anggota berdasarkan respon yang masuk di Google Form resmi club.') }}
                           </p>
                           <a href="{{ $club->gform_link }}" target="_blank" class="btn btn-primary btn-sm">
                              <i class="bi bi-box-arrow-up-right me-1"></i> {{ __('Buka Google Form Club') }}
                           </a>
                        </div>
                     @endif
                     <div>
                        <form method="POST" action="{{ route('club.cancelJoin', $club->id) }}" onsubmit="return confirm('{{ __('Batalkan pengajuan pendaftaran ke club ini?') }}');" class="d-inline">
                           @csrf
                           <button type="submit" class="btn btn-outline-danger btn-sm">
                              <i class="bi bi-x-circle me-1"></i> {{ __('Batalkan Pengajuan') }}
                           </button>
                        </form>
                     </div>
                  </div>
               </div>
            @else
               {{-- TAMPILAN KHUSUS MEMBER BIASA --}}
               <div class="card border-0 shadow-sm mb-4">
                  <div class="card-body p-4">
                     <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                           <h2 class="h5 fw-bold mb-1">{{ __('Club Anda') }}</h2>
                           <p class="text-muted small mb-0">{{ __('Informasi club yang Anda ikuti.') }}</p>
                        </div>
                        <a href="{{ route('club.forum', $club->id) }}" class="btn btn-warning text-dark btn-sm fw-semibold">
                           <i class="bi bi-chat-dots-fill me-1"></i> {{ __('Forum Club') }}
                        </a>
                     </div>

                     <div class="p-3 bg-light rounded mb-4">
                        <h6 class="fw-bold mb-2">{{ __('Tentang :nama', ['nama' => $club->nama]) }}</h6>
                        <p class="text-dark small mb-2" style="white-space: pre-line;">{{ $club->deskripsi }}</p>
                        <div class="row g-2 small text-muted pt-2 border-top">
                           <div class="col-md-6"><strong>{{ __('Pemilik') }}:</strong> {{ $club->user?->nama ?? '-' }}</div>
                           <div class="col-md-6"><strong>{{ __('Induk Organisasi') }}:</strong> {{ $club->induk_organisasi }}</div>
                        </div>
                     </div>

                     <h6 class="fw-bold mb-3"><i class="bi bi-people me-1"></i> {{ __('Anggota Klub') }} ({{ isset($members) ? $members->count() : 0 }})</h6>
                     <div class="row g-2">
                        @forelse($members ?? [] as $m)
                           <div class="col-12 col-md-6">
                              <div class="d-flex align-items-center gap-2 p-2 rounded border bg-white">
                                 <img src="{{ $m->profile_picture_url }}" class="rounded-circle" style="width: 36px; height: 36px; object-fit: cover;" onerror="this.src='{{ asset('img/blankPhotoProfile.png') }}'">
                                 <div class="flex-grow-1 min-w-0">
                                    <strong class="d-block small text-truncate">{{ $m->nama }}</strong>
                                    <span class="badge {{ $m->role_club === 'pemilik' ? 'bg-primary' : 'bg-light text-muted border' }}" style="font-size: 0.65rem;">
                                       {{ $m->role_club === 'pemilik' ? __('Pemilik') : __('Member') }}
                                    </span>
                                 </div>
                              </div>
                           </div>
                        @empty
                           <div class="col-12 text-muted small">{{ __('Belum ada anggota lain.') }}</div>
                        @endforelse
                     </div>
                  </div>
               </div>
            @endif
         </div>
      </div>
   @else
      {{-- KONDISI 3: USER BELUM MEMILIKI KLUB / BELUM TERDAFTAR --}}
      <div class="row g-4 justify-content-center">
         <div class="col-12 col-xl-8">
            <div class="card border-0 shadow-sm mb-4">
               <div class="card-body p-4 p-md-5">
                  <div class="text-center mb-4">
                     <div class="display-5 text-primary mb-2"><i class="bi bi-shield-shaded"></i></div>
                     <h2 class="h4 fw-bold">{{ __('Belum Memiliki Club') }}</h2>
                     <p class="text-muted small">{{ __('Gabung dengan club yang tersedia atau buat club baru.') }}</p>
                  </div>

                  <div class="row g-3 mb-4">
                     <div class="col-md-6">
                        <div class="card border h-100 p-3 text-center bg-light">
                           <i class="bi bi-compass fs-2 text-primary mb-2"></i>
                           <h6 class="fw-bold mb-1">{{ __('Jelajahi Club') }}</h6>
                           <p class="text-muted small mb-3">{{ __('Temukan club dan bergabung untuk mengakses forum club.') }}</p>
                           <a href="{{ route('club') }}" class="btn btn-outline-primary btn-sm mt-auto">
                              {{ __('Lihat Daftar Club') }}
                           </a>
                        </div>
                     </div>
                     <div class="col-md-6">
                        <div class="card border h-100 p-3 text-center bg-light">
                           <i class="bi bi-plus-circle fs-2 text-success mb-2"></i>
                           <h6 class="fw-bold mb-1">{{ __('Buat Club Baru') }}</h6>
                           <p class="text-muted small mb-3">{{ __('Daftarkan club Anda dan kelola anggota sendiri.') }}</p>
                           <button type="button" class="btn btn-success btn-sm mt-auto" onclick="document.getElementById('formBuatKlubBaru').scrollIntoView({behavior: 'smooth'});">
                              {{ __('Buat Club') }}
                           </button>
                        </div>
                     </div>
                  </div>

                  {{-- Form Pembuatan Klub Baru --}}
                  <div id="formBuatKlubBaru" class="pt-4 border-top">
                     <h5 class="fw-bold mb-3"><i class="bi bi-pencil-square me-1"></i> {{ __('Formulir Club Baru') }}</h5>
                     <form id="clubForm" class="row g-3" action="{{ route('dashboardClub.store') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="col-md-6">
                           <label class="form-label fw-semibold" for="clubName">{{ __('Nama Club') }}</label>
                           <input type="text" class="form-control" id="clubName" name="nama" value="{{ old('nama') }}" placeholder="{{ __('Contoh: Delta Force Airsoft') }}" required>
                        </div>
                        <div class="col-md-6">
                           <label class="form-label fw-semibold" for="organization">{{ __('Induk Organisasi') }}</label>
                           <input type="text" class="form-control" id="organization" name="induk_organisasi" value="{{ old('induk_organisasi') }}" placeholder="{{ __('Contoh: Perbakin, FAI, dll') }}" required>
                        </div>
                        <div class="col-md-6">
                           <label class="form-label fw-semibold" for="newClubProvince">{{ __('Province') }}</label>
                           <select class="form-select" id="newClubProvince" name="id_provinsi" required>
                              <option value="">{{ __('Pilih provinsi') }}</option>
                              @foreach($provinsi as $prov)
                                 <option value="{{ $prov->id }}" @selected(old('id_provinsi') == $prov->id)>{{ $prov->provinsi }}</option>
                              @endforeach
                           </select>
                        </div>
                        <div class="col-md-6">
                           <label class="form-label fw-semibold" for="newClubCity">{{ __('Kota') }}</label>
                           <select class="form-select" id="newClubCity" name="id_kota" required>
                              <option value="">{{ __('Pilih kota') }}</option>
                              @foreach($allKota ?? [] as $k)
                                 <option value="{{ $k->id }}" data-provinsi="{{ $k->id_provinsi }}" @selected(old('id_kota') == $k->id || old('city') == $k->kota)>{{ $k->kota }}</option>
                              @endforeach
                           </select>
                        </div>
                        <div class="col-12">
                           <label class="form-label fw-semibold" for="description">{{ __('Deskripsi Club') }}</label>
                           <textarea class="form-control" id="description" name="deskripsi" rows="3" placeholder="{{ __('Deskripsi singkat club Anda...') }}" required>{{ old('deskripsi') }}</textarea>
                        </div>
                        <div class="col-md-6">
                           <label class="form-label fw-semibold" for="logoFile">{{ __('Logo Club (Opsional)') }}</label>
                           <input type="file" class="form-control" id="logoFile" name="logo" accept="image/jpeg,image/png,image/jpg,image/webp">
                        </div>
                        <div class="col-md-6">
                           <label class="form-label fw-semibold" for="gform_link">{{ __('Link Formulir Pendaftaran (Opsional)') }}</label>
                           <input type="url" class="form-control" id="gform_link" name="gform_link" value="{{ old('gform_link') }}" placeholder="https://forms.gle/...">
                        </div>
                        <div class="d-flex justify-content-end mt-4">
                           <button type="submit" class="btn btn-primary px-4">
                              <i class="bi bi-check-circle me-1"></i> {{ __('Buat Club') }}
                           </button>
                        </div>
                     </form>
                  </div>
               </div>
            </div>
         </div>
      </div>
   @endif
</div>

<script>
   document.addEventListener('DOMContentLoaded', function () {
      function setupProvKotaPair(provId, cityId, defaultVal) {
         const provSelect = document.getElementById(provId);
         const citySelect = document.getElementById(cityId);
         if (!provSelect || !citySelect) return;

         const allCityOptions = Array.from(citySelect.querySelectorAll('option')).filter(opt => opt.value !== '');

         function filterCities() {
            const selectedProv = provSelect.value;
            const currentCity = citySelect.value;
            citySelect.innerHTML = '<option value="">' + @json(__('Pilih kota')) + '</option>';

            allCityOptions.forEach(opt => {
               if (!selectedProv || opt.dataset.provinsi === selectedProv) {
                  const clone = opt.cloneNode(true);
                  if (clone.value === currentCity || (!currentCity && (clone.value === defaultVal || clone.textContent === defaultVal))) {
                     clone.selected = true;
                  }
                  citySelect.appendChild(clone);
               }
            });
         }

         provSelect.addEventListener('change', filterCities);
         if (provSelect.value) {
            filterCities();
         }
      }

      // Owner Form
      setupProvKotaPair('province', 'city', "{{ old('id_kota', $club->id_kota ?? ($club->city ?? '')) }}");

      // Non-member Create Form
      setupProvKotaPair('newClubProvince', 'newClubCity', "{{ old('id_kota', old('city', '')) }}");

      // Preview logo jika upload
      const logoInput = document.getElementById('logo') || document.getElementById('logoFile');
      const previewImg = document.getElementById('clubLogoPreview');
      if (logoInput && previewImg) {
         logoInput.addEventListener('change', function () {
            if (this.files && this.files[0]) {
               const reader = new FileReader();
               reader.onload = function (e) {
                  previewImg.src = e.target.result;
               };
               reader.readAsDataURL(this.files[0]);
            }
         });
      }
   });
</script>
@endsection
