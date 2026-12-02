@forelse($posts as $post)
   @php
      $canManagePost = Auth::check() && (int) Auth::id() === (int) $post->id_user;
      $likedIds = $likedForumIds ?? [];
      $isLiked = in_array((int) $post->id, $likedIds, true);
      $catConfigs = [
         'event'  => ['icon' => 'bi-calendar-event', 'label' => __('Latihan / Event')],
         'unit'   => ['icon' => 'bi-crosshair', 'label' => __('Unit & Modif')],
         'gear'   => ['icon' => 'bi-shield-check', 'label' => __('Tactical Gear')],
         'lounge' => ['icon' => 'bi-chat-dots', 'label' => __('Santai')],
         'qna'    => ['icon' => 'bi-question-circle', 'label' => __('Tanya Jawab')],
      ];
      $catConf = $catConfigs[$post->category] ?? null;
   @endphp
   <article class="card border-0 shadow-sm post-card mb-3" data-post-id="{{ $post->id }}" id="club-post-item-{{ $post->id }}">
      <div class="card-body p-3 p-md-4">
         {{-- Info Penulis & Kategori --}}
         <div class="d-flex justify-content-between align-items-start mb-3">
            <div class="d-flex align-items-center gap-2">
               <img src="{{ $post->user?->profile_picture_url }}" 
                    class="post-avatar" 
                    alt="{{ $post->user?->nama ?? __('Anggota') }}" 
                    loading="lazy" 
                    decoding="async"
                    onerror="this.src='{{ asset('img/blankPhotoProfile.png') }}'">
               <div>
                  <div class="d-flex align-items-center gap-2">
                     <strong class="text-dark small mb-0">{{ $post->user?->nama ?? __('Anggota') }}</strong>
                     @if($post->user?->id === $club->id_user || ($post->user?->id_club === $club->id && $post->user?->role_club === 'pemilik'))
                        <span class="badge bg-primary" style="font-size: 0.65rem;">{{ __('Pemilik Club') }}</span>
                     @elseif($post->user?->id_club === $club->id)
                        <span class="badge bg-success" style="font-size: 0.65rem;">{{ __('Member Club') }}</span>
                     @else
                        <span class="badge bg-secondary" style="font-size: 0.65rem;">{{ __('Komunitas') }}</span>
                     @endif
                  </div>
                  <div class="d-flex align-items-center gap-1 mt-1">
                     <span class="text-muted small" style="font-size: 0.75rem;">{{ $post->created_at->diffForHumans() }}</span>
                     @if($catConf)
                        <span class="text-muted" style="font-size: 0.75rem;">&bull;</span>
                        <span class="badge bg-light text-dark border py-0 px-2" style="font-size: 0.68rem; font-weight: 500;">
                           <i class="bi {{ $catConf['icon'] }} me-1" style="color: var(--deep-red, #8B1E1E);"></i>{{ $catConf['label'] }}
                        </span>
                     @endif
                  </div>
               </div>
            </div>

            {{-- Menu Edit & Hapus Post (Hanya untuk pembuat postingan sendiri) --}}
            @if($canManagePost)
               <div class="dropdown">
                  <button class="btn btn-sm btn-light rounded-circle border-0" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="{{ __('Aksi') }}">
                     <i class="bi bi-three-dots"></i>
                  </button>
                  <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                     <li>
                        <a class="dropdown-item small" href="#edit-club-post-{{ $post->id }}"
                           onclick="document.getElementById('edit-club-post-{{ $post->id }}').open = true">
                           <i class="bi bi-pencil me-2 text-success"></i> {{ __('Edit Diskusi') }}
                        </a>
                     </li>
                     <li>
                        <form method="POST" action="{{ route('club.forum.destroy', [$club->id, $post->id]) }}" onsubmit="return confirm('{{ __('Hapus postingan ini?') }}');">
                           @csrf
                           @method('DELETE')
                           <button type="submit" class="dropdown-item small text-danger">
                              <i class="bi bi-trash3 me-2"></i> {{ __('Hapus Postingan') }}
                           </button>
                        </form>
                     </li>
                  </ul>
               </div>
            @endif
         </div>

         {{-- Isi Postingan --}}
         <div class="text-dark mb-3" style="white-space: pre-line; font-size: 0.95rem; line-height: 1.6;">{{ $post->content }}</div>

         {{-- Gambar Lampiran jika ada (dengan Lazy Load) --}}
         @if($post->img_url)
            <div class="rounded border overflow-hidden mb-3 bg-light text-center" style="max-height: 420px;">
               <img src="{{ $post->img_url }}" 
                    class="img-fluid rounded forum-lazy-img" 
                    loading="lazy" 
                    decoding="async" 
                    style="max-height: 420px; width: auto; object-fit: contain;" 
                    alt="{{ __('Lampiran Foto') }}">
            </div>
         @endif

         {{-- Form Edit Inline (Hanya untuk pembuat postingan) --}}
         @if($canManagePost)
            <details class="mb-3" id="edit-club-post-{{ $post->id }}">
               <summary class="small text-muted" style="cursor: pointer;">{{ __('Edit Diskusi') }}</summary>
               <form method="POST" action="{{ route('club.forum.update', [$club->id, $post->id]) }}" enctype="multipart/form-data" class="mt-2">
                  @csrf
                  @method('PUT')
                  <div class="mb-2">
                     <select class="form-select form-select-sm" name="category" required>
                        @foreach($catConfigs as $catKey => $catMeta)
                           <option value="{{ $catKey }}" @selected($post->category === $catKey)>{{ $catMeta['label'] }}</option>
                        @endforeach
                     </select>
                  </div>
                  <div class="mb-2">
                     <textarea class="form-control form-control-sm" name="content" rows="3" required>{{ $post->content }}</textarea>
                  </div>
                  <div class="mb-2">
                     <input type="file" class="form-control form-control-sm" name="img" accept="image/jpeg,image/png,image/webp">
                  </div>
                  <button class="btn btn-sm btn-outline-danger" type="submit">{{ __('Simpan Perubahan') }}</button>
               </form>
            </details>
         @endif

         {{-- Statistik & Aksi Suka + Komentar (Konsisten dengan Forum Umum) --}}
         <div class="d-flex align-items-center justify-content-between small text-muted pb-2 border-bottom mb-2">
            <span>
               <i class="bi bi-hand-thumbs-up-fill text-danger me-1"></i>
               <span class="club-like-count-num">{{ (int) $post->likes }}</span> {{ __('Suka') }}
            </span>
            <span>
               <i class="bi bi-chat-dots me-1 text-primary"></i> {{ $post->comments_count }} {{ __('Tanggapan') }}
            </span>
         </div>

         <div class="d-flex justify-content-around gap-2 pb-2 border-bottom mb-3">
            @auth
               <form method="POST" action="{{ route('club.forum.like', [$club->id, $post->id]) }}" class="m-0 flex-grow-1" data-club-like-form>
                  @csrf
                  <button type="submit" class="btn btn-sm w-100 {{ $isLiked ? 'btn-danger-subtle text-danger fw-semibold' : 'btn-light text-muted' }}" aria-pressed="{{ $isLiked ? 'true' : 'false' }}">
                     <i class="bi bi-hand-thumbs-up{{ $isLiked ? '-fill' : '' }} me-1"></i>
                     {{ $isLiked ? __('Disukai') : __('Suka') }}
                  </button>
                  <span class="club-like-error small text-danger d-none" role="alert"></span>
               </form>
            @endauth
            <button type="button" class="btn btn-sm btn-light text-muted flex-grow-1" data-bs-toggle="collapse" data-bs-target="#club-comments-{{ $post->id }}" aria-expanded="true">
               <i class="bi bi-chat-left-text me-1"></i> {{ __('Komentar') }}
            </button>
         </div>

         {{-- Daftar Komentar --}}
         <div class="collapse show" id="club-comments-{{ $post->id }}">
            <div class="d-flex flex-column gap-2 mb-3">
               @foreach($post->comments as $comment)
                  <div class="p-2 rounded bg-light d-flex align-items-start gap-2">
                     <img src="{{ $comment->user?->profile_picture_url }}" 
                          class="comment-avatar mt-1" 
                          alt="{{ $comment->user?->nama ?? __('Anggota') }}" 
                          loading="lazy" 
                          decoding="async"
                          onerror="this.src='{{ asset('img/blankPhotoProfile.png') }}'">
                     <div class="flex-grow-1 min-w-0">
                        <div class="d-flex align-items-center justify-content-between">
                           <div>
                              <strong class="small text-dark">{{ $comment->user?->nama ?? __('Anggota') }}</strong>
                               @if($comment->user?->id === $club->id_user || ($comment->user?->id_club === $club->id && $comment->user?->role_club === 'pemilik'))
                                  <span class="badge bg-primary" style="font-size: 0.6rem;">{{ __('Pemilik Club') }}</span>
                               @elseif($comment->user?->id_club === $club->id)
                                  <span class="badge bg-success" style="font-size: 0.6rem;">{{ __('Member Club') }}</span>
                               @else
                                  <span class="badge bg-secondary" style="font-size: 0.6rem;">{{ __('Komunitas') }}</span>
                               @endif
                              <span class="text-muted" style="font-size: 0.7rem;">&bull; {{ $comment->created_at->diffForHumans() }}</span>
                           </div>
                           {{-- Hapus komentar hanya untuk pembuat komentar sendiri --}}
                           @if(Auth::check() && (int) Auth::id() === (int) $comment->id_user)
                              <form method="POST" action="{{ route('club.forum.comment.destroy', [$club->id, $comment->id]) }}" onsubmit="return confirm('{{ __('Hapus tanggapan ini?') }}');">
                                 @csrf
                                 @method('DELETE')
                                 <button type="submit" class="btn text-danger p-0 border-0" style="font-size: 0.75rem;" title="{{ __('Hapus') }}">
                                    <i class="bi bi-x-circle"></i>
                                 </button>
                              </form>
                           @endif
                        </div>
                        <p class="small text-dark mb-1 mt-1">{{ $comment->comment }}</p>
                        @if($comment->img)
                           <div class="rounded border overflow-hidden mt-1" style="max-width: 200px; max-height: 150px;">
                              <img src="{{ asset('storage/' . $comment->img) }}" 
                                   class="w-100 h-100 object-fit-cover forum-lazy-img" 
                                   loading="lazy" 
                                   decoding="async" 
                                   alt="{{ __('Lampiran') }}">
                           </div>
                        @endif
                     </div>
                  </div>
               @endforeach
            </div>

            {{-- Form Kirim Komentar --}}
            @auth
               <form method="POST" action="{{ route('club.forum.comment', [$club->id, $post->id]) }}" enctype="multipart/form-data" class="d-flex gap-2 align-items-center form-comment-reply" autocomplete="off">
                  @csrf
                  <input type="text" name="comment" class="form-control form-control-sm" placeholder="{{ __('Tulis tanggapan atau pesan...') }}" autocomplete="off" required>
                  <button type="submit" class="btn btn-outline-primary btn-sm flex-shrink-0 btn-comment-reply">
                     <i class="bi bi-reply-fill"></i> {{ __('Balas') }}
                  </button>
               </form>
            @else
               <div class="text-center py-2 bg-light rounded">
                  <a href="{{ route('login') }}" class="small text-decoration-none fw-semibold">
                     <i class="bi bi-box-arrow-in-right me-1"></i> {{ __('Masuk untuk memberikan tanggapan') }}
                  </a>
               </div>
            @endauth
         </div>
      </div>
   </article>
@empty
   @if(!request()->ajax())
      <div class="card border-0 shadow-sm py-5 text-center">
         <div class="card-body">
            <div class="display-6 text-muted mb-3"><i class="bi bi-chat-square-dots"></i></div>
            <h5 class="fw-bold text-dark mb-1">{{ __('Belum Ada Postingan') }}</h5>
            <p class="text-muted small mb-0">{{ __('Jadilah yang pertama membuat postingan di forum club ini!') }}</p>
         </div>
      </div>
   @endif
@endforelse
