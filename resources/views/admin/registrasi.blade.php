@extends('layout.admin')

@section('title', 'Kelola Pengguna - Admin')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
    <div>
        <h1 class="page-title">{{ __('Kelola Pengguna') }}</h1>
        <p class="subtitle mb-0">{{ __('Kelola akun pengguna, hak akses, dan status peran (User / Admin).') }}</p>
    </div>
</div>

{{-- Flash Messages --}}
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-4 d-flex align-items-center justify-content-between" role="alert">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-check-circle-fill fs-5"></i>
            <div>{{ session('success') }}</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show mb-4 d-flex align-items-center justify-content-between" role="alert">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-triangle-fill fs-5"></i>
            <div>{{ session('error') }}</div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

{{-- Stat Cards --}}
<div class="row g-4 mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="stat-icon blue"><i class="bi bi-people-fill fs-4"></i></div>
                <span class="pill success">Total</span>
            </div>
            <div class="stat-label">Total Pengguna</div>
            <p class="stat-value">{{ $totalUsers ?? ($users instanceof \Illuminate\Pagination\LengthAwarePaginator ? $users->total() : count($users)) }}</p>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="stat-icon purple"><i class="bi bi-shield-lock-fill fs-4"></i></div>
                <span class="pill danger">Admin</span>
            </div>
            <div class="stat-label">Administrator</div>
            <p class="stat-value">{{ $totalAdmins ?? 0 }}</p>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="stat-icon green"><i class="bi bi-person-check-fill fs-4"></i></div>
                <span class="pill success">User</span>
            </div>
            <div class="stat-label">User Reguler</div>
            <p class="stat-value">{{ $totalRegularUsers ?? 0 }}</p>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="stat-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="stat-icon orange"><i class="bi bi-calendar-plus fs-4"></i></div>
                <span class="pill warning">Baru</span>
            </div>
            <div class="stat-label">Bulan Ini</div>
            <p class="stat-value">{{ $newUsersThisMonth ?? 0 }}</p>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h2 class="panel-title mb-0">Daftar Akun Pengguna</h2>
        
        {{-- Filter Status & Pencarian --}}
        <form action="{{ route('admin.registrasi') }}" method="GET" class="d-flex align-items-center gap-2 flex-wrap">
            <select name="status" class="form-select form-select-sm" style="min-width: 140px;" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="admin" {{ request('status') === 'admin' ? 'selected' : '' }}>Admin</option>
                <option value="user" {{ request('status') === 'user' ? 'selected' : '' }}>User</option>
            </select>

            <div class="input-group input-group-sm" style="max-width: 220px;">
                <input type="text" name="search" class="form-control" placeholder="Cari nama/email..." value="{{ request('search') ?? request('q') }}">
                <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
            </div>

            @if(request('status') || request('search') || request('q'))
                <a href="{{ route('admin.registrasi') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
            @endif
        </form>
    </div>

    <div class="panel-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th style="min-width: 220px;">Pengguna</th>
                        <th>Email</th>
                        <th>Username</th>
                        <th>Nomor WhatsApp</th>
                        <th class="text-center">Status</th>
                        <th>Terdaftar</th>
                        <th class="text-end" style="min-width: 240px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $usr)
                    @php
                        $userStatus = $usr->status ?? 'user';
                        $isAdmin = $userStatus === 'admin';
                    @endphp
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img src="{{ $usr->profile_picture_url }}" alt="Avatar" class="rounded-circle object-fit-cover border" style="width: 38px; height: 38px;" onerror="this.onerror=null; this.src='{{ asset('img/blankPhotoProfile.png') }}';">
                                <div>
                                    <div class="fw-bold text-dark">{{ $usr->nama }}</div>
                                    <small class="text-muted">ID: #{{ $usr->id }}</small>
                                </div>
                            </div>
                        </td>
                        <td>{{ $usr->email }}</td>
                        <td><code>{{ $usr->username }}</code></td>
                        <td>{{ $usr->phone ?? '-' }}</td>
                        <td class="text-center">
                            @if($isAdmin)
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1">
                                    <i class="bi bi-shield-lock-fill me-1"></i> Admin
                                </span>
                            @else
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                    <i class="bi bi-person-fill me-1"></i> User
                                </span>
                            @endif
                        </td>
                        <td>
                            <small class="text-muted">
                                {{ $usr->created_at ? $usr->created_at->format('d M Y') : '-' }}
                            </small>
                        </td>
                        <td class="text-end">
                            {{-- Ubah Status (Admin <-> User) --}}
                            @if(Auth::id() !== $usr->id)
                                <form action="{{ route('admin.user.status', $usr->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    @if($isAdmin)
                                        <input type="hidden" name="status" value="user">
                                        <button type="submit" class="btn btn-sm btn-outline-warning me-1" title="Ubah menjadi User Biasa" onclick="return confirm('Ubah status pengguna \'{{ addslashes($usr->nama) }}\' menjadi User biasa?')">
                                            <i class="bi bi-person-dash"></i> Jadi User
                                        </button>
                                    @else
                                        <input type="hidden" name="status" value="admin">
                                        <button type="submit" class="btn btn-sm btn-outline-success me-1" title="Promosikan menjadi Administrator" onclick="return confirm('Promosikan pengguna \'{{ addslashes($usr->nama) }}\' menjadi Admin?')">
                                            <i class="bi bi-shield-plus"></i> Jadi Admin
                                        </button>
                                    @endif
                                </form>
                            @else
                                <span class="badge bg-light text-muted border me-1 py-1 px-2" title="Akun Anda yang sedang aktif">Akun Anda</span>
                            @endif

                            {{-- Tombol Detail --}}
                            <button type="button" class="btn btn-sm btn-outline-secondary btn-detail-user me-1"
                                    data-bs-toggle="modal" data-bs-target="#modalDetailUser"
                                    data-id="{{ $usr->id }}"
                                    data-nama="{{ $usr->nama }}"
                                    data-username="{{ $usr->username }}"
                                    data-email="{{ $usr->email }}"
                                    data-phone="{{ $usr->phone ?? '-' }}"
                                    data-status="{{ $userStatus }}"
                                    data-kota="{{ $usr->city ?? '-' }}"
                                    data-provinsi="{{ $usr->province ?? ($usr->provinsi?->provinsi ?? '-') }}"
                                    data-alamat="{{ $usr->alamat ?? '-' }}"
                                    data-foto="{{ $usr->profile_picture_url }}"
                                    data-created="{{ $usr->created_at ? $usr->created_at->format('d M Y H:i') : '-' }}"
                                    title="Lihat Detail">
                                <i class="bi bi-eye"></i> Detail
                            </button>

                            {{-- Tombol Hapus --}}
                            @if(Auth::id() !== $usr->id)
                                <form action="{{ route('admin.user.destroy', $usr->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Pengguna" onclick="return confirm('Apakah Anda yakin ingin menghapus akun \'{{ addslashes($usr->nama) }}\'? Data terkait pengguna ini mungkin juga akan terhapus.')">
                                        <i class="bi bi-trash"></i> Hapus
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-people fs-2 d-block mb-2"></i>
                            Tidak ada data pengguna yang ditemukan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->hasPages())
            <div class="p-3 border-top d-flex justify-content-center">
                {{ $users->links('pagination::bootstrap-5') }}
            </div>
        @endif
    </div>
</div>

{{-- Modal Detail User --}}
<div class="modal fade" id="modalDetailUser" tabindex="-1" aria-labelledby="modalDetailUserLabel" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalDetailUserLabel">
                    <i class="bi bi-person-badge text-primary me-1"></i> Rincian Akun Pengguna
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-4">
                    <img id="detailUserAvatar" src="" alt="Avatar" class="rounded-circle border p-1 mb-2" style="width: 80px; height: 80px; object-fit: cover;">
                    <h5 id="detailUserNama" class="fw-bold mb-0 text-dark"></h5>
                    <small id="detailUserUsername" class="text-muted"></small>
                </div>
                <table class="table table-sm table-borderless">
                    <tbody>
                        <tr>
                            <td class="text-muted" style="width: 140px;">Status / Role</td>
                            <td class="fw-bold" id="detailUserStatus"></td>
                        </tr>
                        <tr>
                            <td class="text-muted">User ID</td>
                            <td class="fw-semibold" id="detailUserId"></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Email</td>
                            <td id="detailUserEmail"></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Nomor WhatsApp</td>
                            <td id="detailUserPhone"></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Kota</td>
                            <td id="detailUserKota"></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Provinsi</td>
                            <td id="detailUserProvinsi"></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Alamat</td>
                            <td id="detailUserAlamat"></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Terdaftar Sejak</td>
                            <td id="detailUserCreated"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const detailModal = document.getElementById('modalDetailUser');
        if (detailModal) {
            detailModal.addEventListener('show.bs.modal', function (event) {
                const btn = event.relatedTarget;
                if (!btn) return;

                document.getElementById('detailUserAvatar').src = btn.getAttribute('data-foto') || '{{ asset('img/blankPhotoProfile.png') }}';
                document.getElementById('detailUserNama').textContent = btn.getAttribute('data-nama') || '-';
                document.getElementById('detailUserUsername').textContent = '@' + (btn.getAttribute('data-username') || '-');
                document.getElementById('detailUserId').textContent = '#' + (btn.getAttribute('data-id') || '-');
                document.getElementById('detailUserEmail').textContent = btn.getAttribute('data-email') || '-';
                document.getElementById('detailUserPhone').textContent = btn.getAttribute('data-phone') || '-';
                document.getElementById('detailUserKota').textContent = btn.getAttribute('data-kota') || '-';
                document.getElementById('detailUserProvinsi').textContent = btn.getAttribute('data-provinsi') || '-';
                document.getElementById('detailUserAlamat').textContent = btn.getAttribute('data-alamat') || '-';
                document.getElementById('detailUserCreated').textContent = btn.getAttribute('data-created') || '-';

                const status = btn.getAttribute('data-status');
                const statusBadge = status === 'admin'
                    ? '<span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1"><i class="bi bi-shield-lock-fill me-1"></i> Admin</span>'
                    : '<span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1"><i class="bi bi-person-fill me-1"></i> User</span>';
                document.getElementById('detailUserStatus').innerHTML = statusBadge;
            });
        }
    });
</script>
@endpush
@endsection
