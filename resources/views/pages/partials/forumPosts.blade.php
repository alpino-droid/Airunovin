@foreach ($forums as $post)
    @php
        $author = $post->user;
        $canManagePost = Auth::check() && (int) $post->id_user === (int) Auth::id();
        $categoryLabels = [
            'semua' => __('Umum'),
            'unit' => __('Unit & Upgrade'),
            'gear' => __('Tactical Gear'),
            'event' => __('Skirmish & Event'),
            'qna' => __('Tanya Jawab'),
            'lounge' => __('Coffee Lounge'),
        ];
        $isLiked = in_array($post->id, $likedForumIds, true);
    @endphp
    <article class="fb-post-card {{ $post->pinned ? 'pinned' : '' }}" id="post-item-{{ $post->id }}">
        <div class="d-flex justify-content-between align-items-start mb-2">
            <div class="d-flex align-items-center gap-2">
                <img loading="lazy" decoding="async"
                     src="{{ $author && $author->profile_picture ? asset('storage/' . $author->profile_picture) : asset('img/blankPhotoProfile.png') }}"
                     alt="Avatar" class="post-avatar">
                <div>
                    <div class="d-flex align-items-center flex-wrap gap-1">
                        <span class="post-author-name">{{ $author->nama ?? __('Pengguna') }}</span>
                        @if ($post->pinned)
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">{{ __('PINNED') }}</span>
                        @endif
                        <span class="badge bg-secondary-subtle text-dark border">
                            {{ $categoryLabels[$post->category] ?? ucfirst($post->category) }}
                        </span>
                    </div>
                    <div class="post-meta-time">
                        <span>{{ $post->time_ago }}</span>
                        <span>&bull;</span>
                        <i class="bi bi-globe-americas" title="{{ __('Publik') }}"></i>
                    </div>
                </div>
            </div>
            @if ($canManagePost)
                <div class="dropdown">
                    <button class="dropdown-post-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-three-dots"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                        <li>
                            <a class="dropdown-item small" href="#edit-post-{{ $post->id }}"
                               onclick="document.getElementById('edit-post-{{ $post->id }}').open = true">
                                <i class="bi bi-pencil me-2 text-success"></i> {{ __('Edit Diskusi') }}
                            </a>
                        </li>
                        <li>
                            <form method="POST" action="{{ route('forum.destroy', $post) }}"
                                  onsubmit="return confirm('{{ __('Hapus diskusi ini?') }}')">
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

        <p class="discussion-excerpt" style="white-space: pre-line;">{{ $post->content }}</p>
        @if ($post->img_url)
            <img loading="lazy" decoding="async" src="{{ $post->img_url }}" alt="{{ __('Lampiran diskusi') }}" class="img-fluid rounded mb-3">
        @endif

        @if ($canManagePost)
            <details class="mb-3" id="edit-post-{{ $post->id }}">
                <summary class="small text-muted" style="cursor: pointer;">{{ __('Edit Diskusi') }}</summary>
                <form method="POST" action="{{ route('forum.update', $post) }}" enctype="multipart/form-data" class="mt-2">
                    @csrf
                    @method('PUT')
                    <div class="mb-2">
                        <select class="form-select" name="category" required>
                            @foreach ($categoryLabels as $categoryId => $categoryLabel)
                                <option value="{{ $categoryId }}" @selected($post->category === $categoryId)>{{ $categoryLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <textarea class="form-control" name="content" rows="3" required>{{ $post->content }}</textarea>
                    </div>
                    <div class="mb-2">
                        <input type="file" class="form-control" name="img" accept="image/jpeg,image/png,image/webp">
                    </div>
                    <button class="btn btn-sm btn-outline-danger" type="submit">{{ __('Simpan Perubahan') }}</button>
                </form>
            </details>
        @endif

        <div class="fb-stats-row">
            <span class="likes-summary"><i class="bi bi-hand-thumbs-up-fill text-danger"></i>
                <span class="like-count-num">{{ $post->likes }}</span> {{ __('Suka') }}
            </span>
            <span><span class="comment-count-val">{{ $post->comments_count }}</span> {{ __('Komentar') }}</span>
        </div>
        <div class="fb-action-bar">
            @auth
                <form method="POST" action="{{ route('forum.like', $post) }}" class="m-0" data-forum-like-form>
                    @csrf
                    <button type="submit" class="fb-action-btn {{ $isLiked ? 'liked' : '' }}" aria-pressed="{{ $isLiked ? 'true' : 'false' }}">
                        <i class="bi bi-hand-thumbs-up{{ $isLiked ? '-fill' : '' }}"></i>
                        {{ $isLiked ? __('Disukai') : __('Suka') }}
                    </button>
                    <span class="like-error small text-danger d-none" role="alert"></span>
                </form>
                <button type="button" class="fb-action-btn" data-bs-toggle="collapse"
                        data-bs-target="#comments-{{ $post->id }}" aria-expanded="false">
                    <i class="bi bi-chat-left-text"></i> {{ __('Komentar') }}
                </button>
            @else
                <a class="fb-action-btn text-decoration-none" href="{{ route('login') }}">
                    <i class="bi bi-hand-thumbs-up"></i> {{ __('Suka') }}
                </a>
                <button type="button" class="fb-action-btn" data-bs-toggle="collapse"
                        data-bs-target="#comments-{{ $post->id }}" aria-expanded="false">
                    <i class="bi bi-chat-left-text"></i> {{ __('Komentar') }}
                </button>
            @endauth
        </div>

        <div class="collapse border-top pt-3 mt-2" id="comments-{{ $post->id }}">
            @forelse ($post->comments as $comment)
                <div class="d-flex align-items-start gap-2 mb-3">
                    <img loading="lazy" decoding="async"
                         src="{{ $comment->user && $comment->user->profile_picture ? asset('storage/' . $comment->user->profile_picture) : asset('img/blankPhotoProfile.png') }}"
                         alt="Avatar" class="post-avatar" style="width: 34px; height: 34px;">
                    <div class="flex-grow-1">
                        <div class="comment-bubble">
                            <strong class="d-block text-dark" style="font-size: 0.85rem;">{{ $comment->user->nama ?? __('Pengguna') }}</strong>
                            <span>{{ $comment->comment }}</span>
                            @if ($comment->img_url)
                                <img loading="lazy" decoding="async" src="{{ $comment->img_url }}" alt="{{ __('Lampiran komentar') }}" class="img-fluid rounded mt-2">
                            @endif
                        </div>
                        <small class="text-muted ms-2">{{ $comment->time_ago }}</small>
                        @if (Auth::check() && (int) $comment->id_user === (int) Auth::id())
                            <form method="POST" action="{{ route('forum.comments.destroy', [$post, $comment]) }}" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-link btn-sm p-0 ms-2 text-danger"
                                        onclick="return confirm('{{ __('Hapus komentar ini?') }}')">{{ __('Hapus') }}</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="small text-muted mb-3">{{ __('Belum ada komentar.') }}</p>
            @endforelse

            @auth
                <form method="POST" action="{{ route('forum.comments.store', $post) }}" class="d-flex gap-2 align-items-start" autocomplete="off">
                    @csrf
                    <input type="text" name="comment" class="form-control" maxlength="5000"
                           placeholder="{{ __('Tulis komentar...') }}" autocomplete="off" required>
                    <button type="submit" class="btn btn-danger rounded-pill">{{ __('Kirim') }}</button>
                </form>
            @else
                <a class="small text-danger" href="{{ route('login') }}">{{ __('Login untuk berkomentar') }}</a>
            @endauth
        </div>
    </article>
@endforeach
