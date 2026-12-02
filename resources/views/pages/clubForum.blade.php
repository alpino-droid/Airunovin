@extends('layout.app')

@section('title', __('Forum Club') . ' - ' . $club->nama)

@push('styles')
<style>
   .club-forum-hero {
      background: linear-gradient(135deg, #1e1e1e 0%, #3a0d0d 100%);
      color: #fff;
      border-radius: 16px;
   }
   .member-avatar {
      width: 38px;
      height: 38px;
      border-radius: 50%;
      object-fit: cover;
   }
   .post-avatar {
      width: 44px;
      height: 44px;
      border-radius: 50%;
      object-fit: cover;
   }
   .comment-avatar {
      width: 32px;
      height: 32px;
      border-radius: 50%;
      object-fit: cover;
   }
   .post-card {
      border-radius: 12px;
      transition: box-shadow 0.2s ease;
   }
   .post-card:hover {
      box-shadow: 0 4px 16px rgba(0,0,0,0.06);
   }
   .sticky-club-sidebar {
      position: sticky;
      top: 80px;
   }
</style>
@endpush

@section('content')
<div class="container py-4">
   {{-- Breadcrumb --}}
   <nav aria-label="breadcrumb" class="mb-3">
      <ol class="breadcrumb mb-0 small">
         <li class="breadcrumb-item"><a href="{{ route('home') }}" class="text-decoration-none">{{ __('Beranda') }}</a></li>
         <li class="breadcrumb-item"><a href="{{ route('club') }}" class="text-decoration-none">{{ __('Club') }}</a></li>
         <li class="breadcrumb-item"><a href="{{ route('isiClub', $club->id) }}" class="text-decoration-none">{{ $club->nama }}</a></li>
         <li class="breadcrumb-item active" aria-current="page">{{ __('Forum Club') }}</li>
      </ol>
   </nav>

   {{-- Flash Message --}}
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

   {{-- Header Banner Klub --}}
   <div class="club-forum-hero p-4 p-md-5 mb-4 shadow-sm position-relative overflow-hidden">
      <div class="row align-items-center g-3">
         <div class="col-auto">
            <div class="rounded-circle overflow-hidden bg-white p-1 shadow" style="width: 80px; height: 80px;">
               <img src="{{ $club->logo_url }}" alt="{{ $club->nama }}" class="w-100 h-100 object-fit-cover rounded-circle" loading="lazy" decoding="async" onerror="this.src='{{ asset('img/balnkLogo.png') }}'">
            </div>
         </div>
         <div class="col">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
               <span class="badge bg-warning text-dark fw-semibold">
                  <i class="bi bi-chat-dots-fill me-1"></i> {{ __('Forum Club') }}
               </span>
               <span class="badge bg-light text-dark">{{ $club->city ?? 'Indonesia' }}</span>
            </div>
            <h1 class="h3 fw-bold mb-1 text-white">{{ $club->nama }}</h1>
            <p class="text-white-50 mb-0 small">
               {{ __('Ruang diskusi terbuka club :nama. Semua anggota komunitas dapat berdiskusi di sini.', ['nama' => $club->nama]) }}
            </p>
         </div>
         <div class="col-12 col-md-auto d-flex gap-2">
            @auth
               <a href="{{ route('dashboardClub') }}" class="btn btn-outline-light btn-sm">
                  <i class="bi bi-speedometer2 me-1"></i> {{ __('Dashboard Club') }}
               </a>
            @endauth
            <a href="{{ route('isiClub', $club->id) }}" class="btn btn-light btn-sm">
               <i class="bi bi-eye me-1"></i> {{ __('Lihat Club') }}
            </a>
         </div>
      </div>
   </div>

   <div class="row g-4">
      {{-- Kolom Kiri: Sidebar Informasi & Daftar Anggota --}}
      <div class="col-12 col-lg-4">
         <div class="sticky-club-sidebar d-flex flex-column gap-3">
            {{-- Kartu Info Status Anda --}}
            @auth
               <div class="card border-0 shadow-sm">
                  <div class="card-body p-3">
                     <span class="text-muted small fw-semibold d-block mb-1">{{ __('Status Keanggotaan Anda:') }}</span>
                     <div class="d-flex align-items-center justify-content-between">
                        <div class="d-flex align-items-center gap-2">
                           <img src="{{ Auth::user()->profile_picture_url }}" class="member-avatar" alt="{{ Auth::user()->nama }}" loading="lazy" decoding="async">
                           <div>
                              <strong class="d-block small text-dark">{{ Auth::user()->nama }}</strong>
                              @if(Auth::id() === $club->id_user || (Auth::user()->role_club === 'pemilik' && Auth::user()->id_club === $club->id))
                                 <span class="badge bg-primary small">
                                    <i class="bi bi-award-fill me-1"></i> {{ __('Pemilik Club') }}
                                 </span>
                              @elseif(Auth::user()->id_club === $club->id)
                                 <span class="badge bg-success small">
                                    <i class="bi bi-person-check-fill me-1"></i> {{ __('Member Club') }}
                                 </span>
                              @else
                                 <span class="badge bg-secondary small">
                                    <i class="bi bi-person me-1"></i> {{ __('Komunitas') }}
                                 </span>
                              @endif
                           </div>
                        </div>
                        @if(Auth::user()->role_club === 'member' && Auth::user()->id_club === $club->id)
                           <form method="POST" action="{{ route('club.leave') }}" onsubmit="return confirm('{{ __('Apakah Anda yakin ingin keluar dari klub ini?') }}');">
                              @csrf
                              <button type="submit" class="btn btn-outline-danger btn-xs py-1 px-2" style="font-size: 0.75rem;">
                                 {{ __('Keluar') }}
                              </button>
                           </form>
                        @endif
                     </div>
                     @if(!Auth::user()->id_club)
                        <div class="mt-2 pt-2 border-top">
                           <form method="POST" action="{{ route('club.join', $club->id) }}" onsubmit="return confirm('{{ __('Gabung menjadi member resmi :nama?', ['nama' => $club->nama]) }}');">
                              @csrf
                              <button type="submit" class="btn btn-outline-success btn-sm w-100 py-1" style="font-size: 0.8rem;">
                                 <i class="bi bi-person-plus-fill me-1"></i> {{ __('Gabung Club Ini') }}
                              </button>
                           </form>
                        </div>
                     @endif
                  </div>
               </div>
            @else
               <div class="card border-0 shadow-sm text-center p-3">
                  <i class="bi bi-person-circle fs-3 text-muted mb-1"></i>
                  <p class="small text-muted mb-2">{{ __('Masuk untuk ikut memposting atau berkomentar di forum ini.') }}</p>
                  <a href="{{ route('login') }}" class="btn btn-primary btn-sm">{{ __('Masuk / Login') }}</a>
               </div>
            @endauth

            {{-- Kartu Daftar Member Klub --}}
            <div class="card border-0 shadow-sm">
               <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                  <h6 class="fw-bold mb-0 text-dark">
                     <i class="bi bi-people-fill text-primary me-2"></i> {{ __('Anggota Klub') }}
                  </h6>
                  <span class="badge bg-light text-dark border">{{ $members->count() }} {{ __('Orang') }}</span>
               </div>
               <div class="card-body p-3" style="max-height: 400px; overflow-y: auto;">
                  <div class="d-flex flex-column gap-2">
                     @forelse($members as $m)
                        <div class="d-flex align-items-center justify-content-between p-2 rounded bg-light">
                           <div class="d-flex align-items-center gap-2">
                              <img src="{{ $m->profile_picture_url }}" class="member-avatar" alt="{{ $m->nama }}" loading="lazy" decoding="async" onerror="this.src='{{ asset('img/blankPhotoProfile.png') }}'">
                              <div>
                                 <strong class="d-block text-dark small">{{ $m->nama }}</strong>
                                 <span class="badge {{ $m->role_club === 'pemilik' ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-success-subtle text-success border border-success-subtle' }}" style="font-size: 0.7rem;">
                                    {{ $m->role_club === 'pemilik' ? __('Pemilik Club') : __('Member Club') }}
                                 </span>
                              </div>
                           </div>
                           @if(Auth::check() && $m->id === Auth::id())
                              <span class="badge bg-secondary-subtle text-secondary small" style="font-size: 0.7rem;">{{ __('Anda') }}</span>
                           @elseif(Auth::check() && (Auth::id() === $club->id_user || Auth::user()->role_club === 'pemilik') && $m->role_club === 'member')
                              <form method="POST" action="{{ route('club.kick', [$club->id, $m->id]) }}" onsubmit="return confirm('{{ __('Keluarkan :nama dari klub?', ['nama' => $m->nama]) }}');">
                                 @csrf
                                 @method('DELETE')
                                 <button type="submit" class="btn btn-outline-danger btn-sm p-1 py-0" title="{{ __('Keluarkan member') }}">
                                    <i class="bi bi-person-x"></i>
                                 </button>
                              </form>
                           @endif
                        </div>
                     @empty
                        <div class="text-center text-muted py-3 small">{{ __('Belum ada anggota lain.') }}</div>
                     @endforelse
                  </div>
               </div>
            </div>
         </div>
      </div>

      {{-- Kolom Kanan: Forum Postingan Club --}}
      <div class="col-12 col-lg-8">
         {{-- Form Buat Postingan Baru --}}
         @auth
            <div class="card border-0 shadow-sm mb-4">
               <div class="card-body p-3 p-md-4">
                  <div class="d-flex gap-3">
                     <img src="{{ Auth::user()->profile_picture_url }}" class="post-avatar flex-shrink-0" alt="{{ Auth::user()->nama }}" loading="lazy" decoding="async" onerror="this.src='{{ asset('img/blankPhotoProfile.png') }}'">
                     <div class="flex-grow-1">
                        <form method="POST" action="{{ route('club.forum.store', $club->id) }}" enctype="multipart/form-data" id="formCreatePost" autocomplete="off">
                           @csrf
                           <div class="mb-2">
                              <textarea class="form-control border-light-subtle bg-light" id="postContent" name="content" rows="3" placeholder="{{ __('Apa yang ingin Anda bagikan atau tanyakan di forum :nama?', ['nama' => $club->nama]) }}" required style="font-size: 0.95rem;"></textarea>
                           </div>

                           {{-- Pratinjau Gambar jika dipilih --}}
                           <div id="imagePreviewContainer" class="position-relative d-none mb-3">
                              <div class="border rounded p-1 bg-white d-inline-block position-relative shadow-sm">
                                 <img id="imagePreview" src="#" alt="{{ __('Pratinjau Foto') }}" class="rounded" style="max-height: 220px; max-width: 100%; object-fit: contain;">
                                 <button type="button" id="btnRemoveImage" class="btn btn-sm btn-dark position-absolute top-0 end-0 m-1 rounded-circle p-0 d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;" title="{{ __('Hapus Gambar') }}">
                                    <i class="bi bi-x fs-6"></i>
                                 </button>
                              </div>
                           </div>

                           <div class="d-flex flex-wrap align-items-center justify-content-between pt-2 border-top gap-2">
                              <div class="d-flex align-items-center gap-2 flex-wrap">
                                 {{-- Tombol Lampirkan Foto --}}
                                 <input type="file" class="d-none" id="postImg" name="img" accept="image/jpeg,image/png,image/jpg,image/webp">
                                 <label for="postImg" class="btn btn-sm btn-outline-secondary rounded-pill px-3 mb-0" style="cursor: pointer;">
                                    <i class="bi bi-image text-success me-1"></i> {{ __('Foto') }}
                                 </label>

                                 {{-- Kategori --}}
                                 <select class="form-select form-select-sm rounded-pill" name="category" style="width: auto; font-size: 0.8rem;">
                                    <option value="lounge" selected>{{ __('Santai') }}</option>
                                    <option value="event">{{ __('Latihan / Event') }}</option>
                                    <option value="unit">{{ __('Unit & Modif') }}</option>
                                    <option value="gear">{{ __('Tactical Gear') }}</option>
                                    <option value="qna">{{ __('Tanya Jawab') }}</option>
                                 </select>
                              </div>

                              <button type="submit" id="btnSubmitPost" class="btn btn-primary btn-sm px-4 rounded-pill fw-semibold">
                                 <i class="bi bi-send-fill me-1"></i> {{ __('Posting') }}
                              </button>
                           </div>
                        </form>
                     </div>
                  </div>
               </div>
            </div>
         @else
            <div class="card border-0 shadow-sm mb-4 text-center p-4 bg-white">
               <i class="bi bi-chat-heart fs-2 text-primary mb-2"></i>
               <h6 class="fw-bold mb-1">{{ __('Ingin Berbagi di Forum :nama?', ['nama' => $club->nama]) }}</h6>
               <p class="text-muted small mb-3">{{ __('Semua pengguna terdaftar dapat langsung membuat postingan dan berdiskusi bersama.') }}</p>
               <div>
                  <a href="{{ route('login') }}" class="btn btn-primary btn-sm px-4 rounded-pill">{{ __('Masuk untuk Posting') }}</a>
               </div>
            </div>
         @endauth

         {{-- Filter & Pencarian Postingan --}}
         <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-3">
               <form method="GET" action="{{ route('club.forum', $club->id) }}" class="row g-2 align-items-center">
                  <div class="col-12 col-md-7">
                     <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" name="q" class="form-control" placeholder="{{ __('Cari postingan forum...') }}" value="{{ request('q') }}" autocomplete="off">
                     </div>
                  </div>
                  <div class="col-7 col-md-3">
                     <select name="category" class="form-select form-select-sm">
                        <option value="semua">{{ __('Semua Diskusi') }}</option>
                        <option value="lounge" @selected(request('category') === 'lounge')>{{ __('Santai') }}</option>
                        <option value="event" @selected(request('category') === 'event')>{{ __('Latihan / Event') }}</option>
                        <option value="unit" @selected(request('category') === 'unit')>{{ __('Unit & Modifikasi') }}</option>
                        <option value="gear" @selected(request('category') === 'gear')>{{ __('Tactical Gear') }}</option>
                        <option value="qna" @selected(request('category') === 'qna')>{{ __('Tanya Jawab') }}</option>
                     </select>
                  </div>
                  <div class="col-5 col-md-2 d-flex gap-1">
                     <button type="submit" class="btn btn-primary btn-sm w-100">{{ __('Cari') }}</button>
                     @if(request()->hasAny(['q', 'category']))
                        <a href="{{ route('club.forum', $club->id) }}" class="btn btn-outline-secondary btn-sm" title="{{ __('Reset') }}">
                           <i class="bi bi-arrow-counterclockwise"></i>
                        </a>
                     @endif
                  </div>
               </form>
            </div>
         </div>

         {{-- Header Feed Postingan --}}
         <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="h6 fw-bold mb-0 text-dark">
               <i class="bi bi-chat-square-text me-1 text-primary"></i> {{ __('Semua Diskusi') }}
            </h5>
            <span class="badge bg-light text-muted border">{{ $posts->total() }} {{ __('Diskusi') }}</span>
         </div>

         {{-- Daftar Postingan Forum (Lazy Loaded Feed) --}}
         <div id="forumPostsFeed" class="d-flex flex-column gap-3 mb-3">
            @include('pages.partials.clubForumPosts', ['posts' => $posts, 'club' => $club, 'likedForumIds' => $likedForumIds ?? []])
         </div>

         {{-- Lazy Load Trigger & Indikator Loading / Tombol Muat Lebih Banyak --}}
         <div id="forumLazyLoadTrigger" class="text-center my-4 {{ $posts->hasMorePages() ? '' : 'd-none' }}">
            <div id="forumLazyLoadingSpinner" class="d-none py-3">
               <div class="spinner-border text-primary spinner-border-sm me-2" role="status" aria-hidden="true"></div>
               <span class="text-muted small fw-semibold">{{ __('Memuat postingan lainnya...') }}</span>
            </div>
            <button type="button" id="btnLoadMorePosts" class="btn btn-outline-primary btn-sm px-4 rounded-pill fw-semibold shadow-sm" data-next-url="{{ $posts->nextPageUrl() }}">
               <i class="bi bi-arrow-down-circle me-1"></i> {{ __('Muat Postingan Lainnya') }}
            </button>
         </div>

         {{-- Status Akhir Postingan --}}
         <div id="forumEndOfFeed" class="text-center py-3 text-muted small {{ $posts->hasMorePages() ? 'd-none' : '' }}">
            @if($posts->total() > 0)
               <i class="bi bi-check2-circle text-success me-1"></i> {{ __('Anda telah melihat semua postingan di forum club ini.') }}
            @endif
         </div>
      </div>
   </div>
</div>
@endsection


@push('scripts')
<script>
const CLUB_FORUM_I18N = {
   maxFileSize: @json(__('Ukuran file foto maksimal adalah 5MB.')),
   posting: @json(__('Memposting...')),
   sending: @json(__('Mengirim...')),
   loadMore: @json(__('Muat Postingan Lainnya')),
   loadFailed: @json(__('Gagal memuat. Klik untuk coba lagi')),
   postButton: @json(__('Posting')),
   likeError: @json(__('Like gagal diproses. Silakan coba lagi.')),
   liked: @json(__('Disukai')),
   like: @json(__('Suka')),
};

document.addEventListener('submit', async function (event) {
   const form = event.target.closest('[data-club-like-form]');
   if (!form) return;

   event.preventDefault();

   const button = form.querySelector('button[type="submit"]');
   const card = form.closest('.post-card');
   const countEl = card && card.querySelector('.club-like-count-num');
   const errorEl = form.querySelector('.club-like-error');
   if (!button || !countEl) return;

   const originalHtml = button.innerHTML;
   button.disabled = true;
   if (errorEl) {
      errorEl.classList.add('d-none');
      errorEl.textContent = '';
   }

   try {
      const response = await fetch(form.action, {
         method: 'POST',
         headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
         },
         body: new FormData(form)
      });
      const result = await response.json();
      if (!response.ok) {
         throw new Error(result.message || CLUB_FORUM_I18N.likeError);
      }

      button.classList.toggle('btn-danger-subtle', result.liked);
      button.classList.toggle('text-danger', result.liked);
      button.classList.toggle('fw-semibold', result.liked);
      button.classList.toggle('btn-light', !result.liked);
      button.classList.toggle('text-muted', !result.liked);
      button.setAttribute('aria-pressed', result.liked ? 'true' : 'false');
      button.innerHTML = result.liked
         ? '<i class="bi bi-hand-thumbs-up-fill me-1"></i> ' + CLUB_FORUM_I18N.liked
         : '<i class="bi bi-hand-thumbs-up me-1"></i> ' + CLUB_FORUM_I18N.like;
      countEl.textContent = result.likes;
   } catch (error) {
      button.innerHTML = originalHtml;
      if (errorEl) {
         errorEl.textContent = error.message || CLUB_FORUM_I18N.likeError;
         errorEl.classList.remove('d-none');
      }
   } finally {
      button.disabled = false;
   }
});

document.addEventListener('DOMContentLoaded', function () {
   // 1. Pratinjau Foto Postingan
   const postImgInput = document.getElementById('postImg');
   const previewContainer = document.getElementById('imagePreviewContainer');
   const imagePreview = document.getElementById('imagePreview');
   const btnRemoveImage = document.getElementById('btnRemoveImage');

   if (postImgInput && previewContainer && imagePreview && btnRemoveImage) {
      postImgInput.addEventListener('change', function () {
         const file = this.files[0];
         if (file) {
            if (file.size > 5 * 1024 * 1024) {
               alert(CLUB_FORUM_I18N.maxFileSize);
               this.value = '';
               previewContainer.classList.add('d-none');
               return;
            }
            const reader = new FileReader();
            reader.onload = function (e) {
               imagePreview.src = e.target.result;
               previewContainer.classList.remove('d-none');
            };
            reader.readAsDataURL(file);
         } else {
            previewContainer.classList.add('d-none');
         }
      });

      btnRemoveImage.addEventListener('click', function () {
         postImgInput.value = '';
         previewContainer.classList.add('d-none');
         imagePreview.src = '#';
      });
   }

   // 2. Mencegah double submit saat memposting
   const postForm = document.getElementById('formCreatePost');
   const submitBtn = document.getElementById('btnSubmitPost');

   if (postForm && submitBtn) {
      postForm.addEventListener('submit', function (e) {
         if (!postForm.checkValidity()) {
            return;
         }

         if (postForm.dataset.submitting === 'true') {
            e.preventDefault();
            return false;
         }

         postForm.dataset.submitting = 'true';
         submitBtn.classList.add('disabled');
         submitBtn.style.pointerEvents = 'none';
         submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> ' + CLUB_FORUM_I18N.posting;

         setTimeout(function () {
            submitBtn.disabled = true;
         }, 10);
      });
   }

   // 3. Mencegah double click pada balasan komentar (Dapat dipanggil ulang untuk elemen dinamis)
   function initCommentForms(rootElement) {
      const scope = rootElement || document;
      const commentForms = scope.querySelectorAll('.form-comment-reply');
      commentForms.forEach(function (form) {
         if (form.dataset.listenerAttached === 'true') return;
         form.dataset.listenerAttached = 'true';

         form.addEventListener('submit', function (e) {
            if (!form.checkValidity()) {
               return;
            }

            if (form.dataset.submitting === 'true') {
               e.preventDefault();
               return false;
            }

            form.dataset.submitting = 'true';
            const btn = form.querySelector('.btn-comment-reply') || form.querySelector('button[type="submit"]');
            if (btn) {
               btn.classList.add('disabled');
               btn.style.pointerEvents = 'none';
               btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> ' + CLUB_FORUM_I18N.sending;
               setTimeout(function () {
                  btn.disabled = true;
               }, 10);
            }
         });
      });
   }
   initCommentForms(document);

   // 4. Lazy Load Infinite Scroll & Load More Posts
   const feedContainer = document.getElementById('forumPostsFeed');
   const triggerWrapper = document.getElementById('forumLazyLoadTrigger');
   const spinnerEl = document.getElementById('forumLazyLoadingSpinner');
   const btnLoadMore = document.getElementById('btnLoadMorePosts');
   const endOfFeedEl = document.getElementById('forumEndOfFeed');

   let isLoadingPosts = false;
   let observer = null;

   function fetchMorePosts() {
      if (isLoadingPosts) return;
      if (!btnLoadMore) return;

      const nextUrl = btnLoadMore.getAttribute('data-next-url');
      if (!nextUrl) {
         if (triggerWrapper) triggerWrapper.classList.add('d-none');
         if (endOfFeedEl) endOfFeedEl.classList.remove('d-none');
         return;
      }

      isLoadingPosts = true;
      if (btnLoadMore) btnLoadMore.classList.add('d-none');
      if (spinnerEl) spinnerEl.classList.remove('d-none');

      fetch(nextUrl, {
         method: 'GET',
         headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'Accept': 'application/json'
         }
      })
      .then(response => {
         if (!response.ok) {
            throw new Error('Network error');
         }
         return response.json();
      })
      .then(data => {
         if (data && data.html) {
            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = data.html;

            // Inisialisasi event listener komentar untuk postingan yang baru ditambahkan
            initCommentForms(tempDiv);

            // Tambahkan elemen baru ke feed
            while (tempDiv.firstChild) {
               feedContainer.appendChild(tempDiv.firstChild);
            }
         }

         if (data && data.hasMore && data.nextPageUrl) {
            btnLoadMore.setAttribute('data-next-url', data.nextPageUrl);
            btnLoadMore.classList.remove('d-none');
            btnLoadMore.innerHTML = '<i class="bi bi-arrow-down-circle me-1"></i> ' + CLUB_FORUM_I18N.loadMore;
            if (triggerWrapper) triggerWrapper.classList.remove('d-none');
         } else {
            btnLoadMore.removeAttribute('data-next-url');
            if (triggerWrapper) triggerWrapper.classList.add('d-none');
            if (endOfFeedEl) endOfFeedEl.classList.remove('d-none');
            if (observer) observer.disconnect();
         }
      })
      .catch(err => {
         console.error('Error fetching forum posts:', err);
         if (btnLoadMore) {
            btnLoadMore.classList.remove('d-none');
            btnLoadMore.innerHTML = '<i class="bi bi-arrow-clockwise me-1"></i> ' + CLUB_FORUM_I18N.loadFailed;
         }
      })
      .finally(() => {
         isLoadingPosts = false;
         if (spinnerEl) spinnerEl.classList.add('d-none');
      });
   }

   if (btnLoadMore) {
      btnLoadMore.addEventListener('click', function () {
         fetchMorePosts();
      });
   }

   // Intersection Observer untuk otomatis lazy load postingan saat scroll mendekat
   if ('IntersectionObserver' in window && triggerWrapper) {
      observer = new IntersectionObserver((entries) => {
         entries.forEach(entry => {
            if (entry.isIntersecting && !isLoadingPosts) {
               const nextUrl = btnLoadMore ? btnLoadMore.getAttribute('data-next-url') : null;
               if (nextUrl) {
                  fetchMorePosts();
               }
            }
         });
      }, {
         rootMargin: '250px 0px',
         threshold: 0.01
      });

      observer.observe(triggerWrapper);
   }

   // 5. Reset status tombol jika pengguna menavigasi kembali via browser bfcache
   window.addEventListener('pageshow', function () {
      if (postForm && submitBtn) {
         delete postForm.dataset.submitting;
         submitBtn.disabled = false;
         submitBtn.classList.remove('disabled');
         submitBtn.style.pointerEvents = '';
         submitBtn.innerHTML = '<i class="bi bi-send-fill me-1"></i> ' + CLUB_FORUM_I18N.postButton;
      }
   });
});
</script>
@endpush