@extends('layout.app')

@section('title', __('Forum Komunitas Airsoft') . ' - Airunovin')

@push('styles')
<style>
    /* ==========================================================================
       FORUM AIRUNOVIN - FACEBOOK INSPIRED LAYOUT & EXISTING PALETTE
       Colors: --deep-red: #8B1E1E, --bone: #F9F9F9, --black: #1E1E1E,
               --panel: #ffffff, --bone-strong: #f2f0ee, --line-soft: rgba(30,30,30,0.12)
       ========================================================================== */

    .forum-page-wrapper {
        background-color: var(--bone, #f9f9f9);
        min-height: calc(100vh - 120px);
        padding-top: 1.25rem;
        padding-bottom: 2.5rem;
    }

    /* Sticky Sidebar Layout */
    .sticky-forum-sidebar {
        position: sticky;
        top: 80px;
        max-height: calc(100vh - 90px);
        overflow-y: auto;
        scrollbar-width: thin;
        scrollbar-color: var(--line-soft) transparent;
    }

    .sticky-forum-sidebar::-webkit-scrollbar {
        width: 6px;
    }
    .sticky-forum-sidebar::-webkit-scrollbar-thumb {
        background: var(--line-soft);
        border-radius: 4px;
    }

    /* Left Sidebar Menu (Matching PHP reference) */
    .sidebar-card {
        background: var(--panel, #ffffff);
        border: 1px solid var(--line-soft, rgba(30,30,30,0.1));
        border-radius: 12px;
        padding: 1.25rem;
        box-shadow: 0 1px 3px var(--shadow-soft, rgba(0,0,0,0.04));
    }

    .new-discussion-btn {
        width: 100%;
        background-color: var(--deep-red, #8B1E1E);
        color: #ffffff !important;
        font-weight: 600;
        font-size: 0.95rem;
        padding: 0.75rem 1rem;
        border-radius: 10px;
        text-align: center;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        border: none;
        box-shadow: 0 4px 12px rgba(139, 30, 30, 0.25);
        transition: all 0.2s ease;
        text-decoration: none;
        cursor: pointer;
    }

    .new-discussion-btn:hover {
        background-color: #6f1616;
        color: #ffffff;
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(139, 30, 30, 0.35);
    }

    .forum-menu {
        display: flex;
        flex-direction: column;
        gap: 4px;
    }

    .forum-menu-item {
        display: flex;
        align-items: center;
        padding: 9px 12px;
        border-radius: 8px;
        color: var(--black, #1e1e1e);
        font-size: 0.9rem;
        font-weight: 500;
        transition: all 0.2s ease;
        text-decoration: none;
    }

    .forum-menu-item:hover {
        background-color: var(--bone-strong, #f2f0ee);
        color: var(--deep-red, #8B1E1E);
    }

    .forum-menu-item.active {
        background-color: #fceeee;
        color: var(--deep-red, #8B1E1E);
        font-weight: 600;
    }

    .icon-placeholder {
        display: inline-block;
        width: 12px;
        height: 12px;
        border-radius: 3px;
        margin-right: 12px;
        flex-shrink: 0;
    }

    .color-red .icon-placeholder { background-color: #F44336; }
    .color-blue .icon-placeholder { background-color: #2196F3; }
    .color-purple .icon-placeholder { background-color: #9C27B0; }
    .color-yellow .icon-placeholder { background-color: #FFC107; }
    .color-green .icon-placeholder { background-color: #4CAF50; }
    .color-teal .icon-placeholder { background-color: #009688; }
    .forum-menu-item.active .icon-placeholder { background-color: var(--deep-red, #8B1E1E); }

    /* Facebook Composer Card */
    .fb-composer-card {
        background: var(--panel, #ffffff);
        border: 1px solid var(--line-soft, rgba(30,30,30,0.1));
        border-radius: 12px;
        padding: 1rem 1.25rem;
        margin-bottom: 1rem;
        box-shadow: 0 1px 3px var(--shadow-soft, rgba(0,0,0,0.04));
    }

    .fb-composer-input-btn {
        background-color: var(--bone-strong, #f2f0ee);
        border: 1px solid var(--line-soft, rgba(30,30,30,0.08));
        color: var(--text-muted, #6b6b6b);
        border-radius: 25px;
        padding: 0.65rem 1.25rem;
        width: 100%;
        text-align: left;
        font-size: 0.92rem;
        transition: all 0.2s ease;
        cursor: pointer;
    }

    .fb-composer-input-btn:hover {
        background-color: #eae7e4;
        color: var(--black, #1e1e1e);
    }

    .fb-composer-action-btn {
        background: transparent;
        border: none;
        color: var(--text-muted, #6b6b6b);
        font-weight: 600;
        font-size: 0.88rem;
        padding: 0.5rem 0.75rem;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        transition: background-color 0.18s;
        cursor: pointer;
    }

    .fb-composer-action-btn:hover {
        background-color: var(--bone-strong, #f2f0ee);
        color: var(--black, #1e1e1e);
    }

    /* Facebook Feed Post Card */
    .fb-post-card {
        background: var(--panel, #ffffff);
        border: 1px solid var(--line-soft, rgba(30,30,30,0.1));
        border-radius: 12px;
        padding: 1.25rem;
        margin-bottom: 1rem;
        box-shadow: 0 1px 4px var(--shadow-soft, rgba(0,0,0,0.04));
        transition: box-shadow 0.2s ease;
    }

    .fb-post-card:hover {
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
    }

    .fb-post-card.pinned {
        border-left: 4px solid var(--deep-red, #8B1E1E);
        background: linear-gradient(to right, #fffafa, #ffffff);
    }

    .post-avatar {
        width: 44px;
        height: 44px;
        border-radius: 50%;
        object-fit: cover;
        background-color: var(--bone-strong, #f2f0ee);
        border: 1px solid var(--line-soft, rgba(30,30,30,0.1));
        flex-shrink: 0;
    }

    .post-author-name {
        font-weight: 700;
        font-size: 0.95rem;
        color: var(--black, #1e1e1e);
        text-decoration: none;
    }

    .post-author-name:hover {
        color: var(--deep-red, #8B1E1E);
    }

    .post-meta-time {
        font-size: 0.78rem;
        color: var(--text-muted, #6b6b6b);
        display: flex;
        align-items: center;
        gap: 0.3rem;
    }

    .discussion-title {
        font-size: 1.08rem;
        font-weight: 700;
        color: var(--black, #1e1e1e);
        margin-top: 0.75rem;
        margin-bottom: 0.45rem;
        display: block;
        text-decoration: none;
        line-height: 1.4;
    }

    .discussion-title:hover {
        color: var(--deep-red, #8B1E1E);
    }

    .discussion-excerpt {
        font-size: 0.91rem;
        color: #444444;
        line-height: 1.55;
        margin-bottom: 0.75rem;
    }

    /* Stats & FB Reaction Row */
    .fb-stats-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 0.82rem;
        color: var(--text-muted, #6b6b6b);
        padding-bottom: 0.6rem;
        border-bottom: 1px solid var(--line-soft, rgba(30,30,30,0.08));
        margin-bottom: 0.35rem;
    }

    .fb-action-bar {
        display: flex;
        justify-content: space-around;
        padding-top: 0.2rem;
        padding-bottom: 0.2rem;
    }

    .fb-action-btn {
        flex: 1;
        background: transparent;
        border: none;
        color: var(--text-muted, #6b6b6b);
        font-weight: 600;
        font-size: 0.88rem;
        padding: 0.5rem 0.25rem;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.45rem;
        transition: all 0.18s ease;
        cursor: pointer;
    }

    .fb-action-btn:hover {
        background-color: var(--bone-strong, #f2f0ee);
        color: var(--black, #1e1e1e);
    }

    .fb-action-btn.liked {
        color: var(--deep-red, #8B1E1E);
    }

    /* Comment Bubble & Input */
    .comment-bubble {
        background-color: var(--bone-strong, #f2f0ee);
        border-radius: 16px;
        padding: 0.55rem 0.95rem;
        display: inline-block;
        max-width: 100%;
    }

    .comment-input-box {
        background-color: var(--bone-strong, #f2f0ee);
        border: 1px solid var(--line-soft, rgba(30,30,30,0.1));
        border-radius: 20px;
        padding: 0.55rem 1.15rem;
        font-size: 0.9rem;
        outline: none;
        width: 100%;
        transition: border-color 0.2s;
    }

    .comment-input-box:focus {
        border-color: var(--deep-red, #8B1E1E);
        background-color: #ffffff;
    }

    /* Right Sidebar Search Bar (from PHP Reference) */
    .search-widget-bar {
        margin-bottom: 1.25rem;
    }

    .search-widget-bar form {
        display: flex;
        gap: 6px;
    }

    .search-widget-bar input {
        padding: 9px 14px;
        border-radius: 20px;
        border: 1px solid var(--line-soft, rgba(30,30,30,0.15));
        flex: 1;
        font-size: 0.88rem;
        background-color: var(--bone, #f9f9f9);
        outline: none;
        transition: all 0.2s ease;
    }

    .search-widget-bar input:focus {
        border-color: var(--deep-red, #8B1E1E);
        background-color: #ffffff;
    }

    .search-widget-bar button {
        background-color: var(--deep-red, #8B1E1E);
        color: #ffffff;
        border-radius: 20px;
        padding: 0 16px;
        font-size: 0.85rem;
        font-weight: 600;
        border: none;
        cursor: pointer;
        transition: background-color 0.2s;
    }

    .search-widget-bar button:hover {
        background-color: #6f1616;
    }

    .search-info-alert {
        background-color: #fceeee;
        border: 1px solid #f5caca;
        color: var(--deep-red, #8B1E1E);
        padding: 10px 15px;
        border-radius: 10px;
        margin-bottom: 1rem;
        font-size: 0.9rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }

    .clear-search-link {
        color: #b71c1c;
        text-decoration: underline;
        font-weight: 600;
        cursor: pointer;
    }

    /* Custom Dropdown Styling */
    .dropdown-post-btn {
        background: transparent;
        border: none;
        color: var(--text-muted, #6b6b6b);
        width: 32px;
        height: 32px;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: background-color 0.18s;
        cursor: pointer;
    }

    .dropdown-post-btn:hover {
        background-color: var(--bone-strong, #f2f0ee);
        color: var(--black, #1e1e1e);
    }

    /* Category Pill Header for Mobile */
    .mobile-category-scroll {
        display: flex;
        gap: 8px;
        overflow-x: auto;
        padding-bottom: 6px;
        margin-bottom: 1rem;
        scrollbar-width: none;
    }
    .mobile-category-scroll::-webkit-scrollbar {
        display: none;
    }

    .mobile-cat-pill {
        white-space: nowrap;
        background: var(--panel, #ffffff);
        border: 1px solid var(--line-soft, rgba(30,30,30,0.12));
        color: var(--black, #1e1e1e);
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 0.82rem;
        font-weight: 500;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .mobile-cat-pill.active,
    .mobile-cat-pill:hover {
        background: var(--deep-red, #8B1E1E);
        color: #ffffff;
        border-color: var(--deep-red, #8B1E1E);
    }
</style>
@endpush

@section('content')
@php
    $currentPage = request('page', 'semua');
    $currentKeyword = request('q', '');
    $currentSort = request('sort', 'latest');
@endphp

<div class="forum-page-wrapper">
    <div class="container-xl">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Forum Top Bar --}}
        <div class="mb-3">
            <h1 class="h4 fw-bold mb-0 text-dark">{{ __('Forum Komunitas Airsoft') }}</h1>
            <small class="text-muted">{{ __('Ruang diskusi, tanya jawab, dan berbagi seputar dunia airsoft.') }}</small>
        </div>

        {{-- MOBILE ONLY CATEGORY SCROLLER --}}
        <div class="d-lg-none mobile-category-scroll">
            <a href="{{ route('forum', ['page' => 'semua']) }}" class="mobile-cat-pill {{ $currentPage == 'semua' ? 'active' : '' }}">
                <span class="icon-placeholder" style="background-color: var(--deep-red);"></span> {{ __('Semua Diskusi') }}
            </a>
            <a href="{{ route('forum', ['page' => 'unit']) }}" class="mobile-cat-pill {{ $currentPage == 'unit' ? 'active' : '' }}">
                <span class="icon-placeholder" style="background-color: #F44336;"></span> {{ __('Unit & Upgrade') }}
            </a>
            <a href="{{ route('forum', ['page' => 'gear']) }}" class="mobile-cat-pill {{ $currentPage == 'gear' ? 'active' : '' }}">
                <span class="icon-placeholder" style="background-color: #2196F3;"></span> {{ __('Tactical Gear') }}
            </a>
            <a href="{{ route('forum', ['page' => 'event']) }}" class="mobile-cat-pill {{ $currentPage == 'event' ? 'active' : '' }}">
                <span class="icon-placeholder" style="background-color: #9C27B0;"></span> {{ __('Skirmish & Event') }}
            </a>
            <a href="{{ route('forum', ['page' => 'qna']) }}" class="mobile-cat-pill {{ $currentPage == 'qna' ? 'active' : '' }}">
                <span class="icon-placeholder" style="background-color: #FFC107;"></span> {{ __('Tanya Jawab') }}
            </a>
            <a href="{{ route('forum', ['page' => 'lounge']) }}" class="mobile-cat-pill {{ $currentPage == 'lounge' ? 'active' : '' }}">
                <span class="icon-placeholder" style="background-color: #009688;"></span> {{ __('Coffee Lounge') }}
            </a>
        </div>

        {{-- 3-COLUMN FACEBOOK BODY LAYOUT --}}
        <div class="row g-3 g-lg-4">

            {{-- =========================================================================
                 KOLOM KIRI: SIDEBAR NAVIGASI (FACEBOOK LEFT SIDEBAR)
                 ========================================================================= --}}
            <aside class="col-lg-3 d-none d-lg-block">
                <div class="sticky-forum-sidebar">

                    {{-- Profil Singkat User --}}
                    <div class="sidebar-card mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <img loading="lazy" decoding="async" src="{{ Auth::check() && Auth::user()->profile_picture ? asset('storage/' . Auth::user()->profile_picture) : asset('img/blankPhotoProfile.png') }}" 
                                 alt="Avatar" class="post-avatar">
                            <div class="overflow-hidden">
                                <strong class="d-block text-truncate" style="font-size: 0.95rem;">
                                    {{ Auth::check() ? Auth::user()->nama : __('Tamu Airunovin') }}
                                </strong>
                                <small class="text-muted d-block" style="font-size: 0.78rem;">
                                    {{ Auth::check() ? (Auth::user()->isAdmin() ? __('Administrator') : __('Komunitas Airsoft')) : __('Silakan login') }}
                                </small>
                            </div>
                        </div>
                    </div>

                    {{-- Tombol Mulai Diskusi (Matching PHP Reference) --}}
                    @auth
                        <button class="new-discussion-btn mb-3" data-bs-toggle="modal" data-bs-target="#discussionModal">
                            <i class="bi bi-plus-circle-fill"></i> {{ __('Mulai Diskusi') }}
                        </button>
                    @else
                        <a class="new-discussion-btn mb-3" href="{{ route('login') }}">
                            <i class="bi bi-box-arrow-in-right"></i> {{ __('Login untuk berdiskusi') }}
                        </a>
                    @endauth

                    {{-- Menu Kategori Diskusi dengan Icon Placeholder Warna --}}
                    <div class="sidebar-card mb-3">
                        <h6 class="fw-bold mb-3 text-dark" style="font-size: 0.85rem; letter-spacing: 0.5px; text-transform: uppercase;">
                            {{ __('Kategori Komunitas') }}
                        </h6>
                        <div class="forum-menu">
                            <a href="{{ route('forum', ['page' => 'semua', 'q' => $currentKeyword ?: null, 'sort' => $currentSort]) }}"
                               class="forum-menu-item category-menu-link {{ $currentPage == 'semua' ? 'active' : '' }}" 
                               data-cat="semua">
                                <span class="icon-placeholder"></span> {{ __('Semua Diskusi') }}
                            </a>

                            <hr class="my-2" style="border-color: var(--line-soft);">

                            <a href="{{ route('forum', ['page' => 'unit', 'q' => $currentKeyword ?: null, 'sort' => $currentSort]) }}"
                               class="forum-menu-item color-red category-menu-link {{ $currentPage == 'unit' ? 'active' : '' }}" 
                               data-cat="unit">
                                <span class="icon-placeholder"></span> {{ __('Unit & Upgrade (AEG/GBB)') }}
                            </a>
                            <a href="{{ route('forum', ['page' => 'gear', 'q' => $currentKeyword ?: null, 'sort' => $currentSort]) }}"
                               class="forum-menu-item color-blue category-menu-link {{ $currentPage == 'gear' ? 'active' : '' }}" 
                               data-cat="gear">
                                <span class="icon-placeholder"></span> {{ __('Tactical Gear & Armor') }}
                            </a>
                            <a href="{{ route('forum', ['page' => 'event', 'q' => $currentKeyword ?: null, 'sort' => $currentSort]) }}"
                               class="forum-menu-item color-purple category-menu-link {{ $currentPage == 'event' ? 'active' : '' }}" 
                               data-cat="event">
                                <span class="icon-placeholder"></span> {{ __('Skirmish & Event Milsim') }}
                            </a>
                            <a href="{{ route('forum', ['page' => 'qna', 'q' => $currentKeyword ?: null, 'sort' => $currentSort]) }}"
                               class="forum-menu-item color-yellow category-menu-link {{ $currentPage == 'qna' ? 'active' : '' }}" 
                               data-cat="qna">
                                <span class="icon-placeholder"></span> {{ __('Tanya Jawab Pemula') }}
                            </a>
                            <a href="{{ route('forum', ['page' => 'lounge', 'q' => $currentKeyword ?: null, 'sort' => $currentSort]) }}"
                               class="forum-menu-item color-teal category-menu-link {{ $currentPage == 'lounge' ? 'active' : '' }}" 
                               data-cat="lounge">
                                <span class="icon-placeholder"></span> {{ __('Coffee Lounge & Santai') }}
                            </a>

                            <hr class="my-2" style="border-color: var(--line-soft);">

                            <span class="forum-menu-item text-muted" title="{{ __('Fitur topik tersimpan belum tersedia') }}">
                                <i class="bi bi-bookmark-fill me-2 text-secondary" style="font-size: 0.85rem;"></i> {{ __('Topik Tersimpan') }}
                            </span>
                            <a href="#pedomanForum" class="forum-menu-item">
                                <i class="bi bi-shield-check me-2 text-secondary" style="font-size: 0.85rem;"></i> {{ __('Pedoman & Etika') }}
                            </a>
                        </div>
                    </div>

                    {{-- Pintasan Statistik Forum --}}
                    <div class="sidebar-card text-muted small">
                        <div class="d-flex justify-content-between mb-1">
                            <span>{{ __('Total Diskusi') }}:</span>
                            <strong class="text-dark">{{ number_format($stats['total_discussions']) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span>{{ __('Balasan') }}:</span>
                            <strong class="text-dark">{{ number_format($stats['total_comments']) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span>{{ __('Anggota Komunitas') }}:</span>
                            <strong class="text-dark">{{ number_format($stats['total_members']) }}</strong>
                        </div>
                    </div>

                </div>
            </aside>

            {{-- =========================================================================
                 KOLOM TENGAH: FEED DISKUSI (FACEBOOK MAIN FEED)
                 ========================================================================= --}}
            <main class="col-12 col-lg-6">

                {{-- Banner Pencarian (Matching PHP Reference: search-info & clear-search) --}}
                <div id="searchInfoAlert" class="search-info-alert {{ empty($currentKeyword) ? 'd-none' : '' }}">
                    <div>
                        <i class="bi bi-search me-1"></i> {{ __('Menampilkan hasil pencarian untuk:') }}
                        <strong id="searchQueryLabel">{{ $currentKeyword }}</strong>
                    </div>
                    <a href="{{ route('forum', ['page' => $currentPage, 'sort' => $currentSort]) }}" class="clear-search-link">
                        <i class="bi bi-x-circle-fill me-1"></i> {{ __('Hapus pencarian') }}
                    </a>
                </div>

                {{-- FACEBOOK COMPOSER BOX ("Apa yang sedang Anda pikirkan?") --}}
                <div class="fb-composer-card">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <img loading="lazy" decoding="async" src="{{ Auth::check() && Auth::user()->profile_picture ? asset('storage/' . Auth::user()->profile_picture) : asset('img/blankPhotoProfile.png') }}" 
                             alt="Avatar" class="post-avatar">
                        <button type="button" class="fb-composer-input-btn" data-bs-toggle="modal" data-bs-target="#discussionModal">
                            {{ Auth::check() ? __('Apa yang ingin Anda tanyakan atau diskusikan, :name?', ['name' => Auth::user()->nama]) : __('Mulai diskusi atau tanyakan sesuatu seputar airsoft...') }}
                        </button>
                    </div>
                    <hr class="my-2" style="border-color: var(--line-soft);">
                    <div class="d-flex justify-content-around">
                        <button type="button" class="fb-composer-action-btn" data-bs-toggle="modal" data-bs-target="#discussionModal">
                            <i class="bi bi-image-fill text-success fs-5"></i> {{ __('Foto/Media') }}
                        </button>
                        <button type="button" class="fb-composer-action-btn" data-bs-toggle="modal" data-bs-target="#discussionModal">
                            <i class="bi bi-grid-fill text-primary fs-5"></i> {{ __('Kategori') }}
                        </button>
                        <button type="button" class="fb-composer-action-btn" data-bs-toggle="modal" data-bs-target="#discussionModal">
                            <i class="bi bi-chat-heart-fill text-danger fs-5"></i> {{ __('Topik Baru') }}
                        </button>
                    </div>
                </div>

                {{-- FEED HEADER & SORT OPTIONS --}}
                <div class="d-flex justify-content-between align-items-center mb-3 px-1 flex-wrap gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <h2 class="h6 fw-bold mb-0 text-dark"><i class="bi bi-chat-left-text me-1 text-primary"></i> {{ __('Semua Diskusi') }}</h2>
                        <span class="badge bg-light text-muted border">{{ $forums->total() }}</span>
                    </div>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle rounded-pill px-3 py-1 bg-white" 
                                type="button" id="dropdownSort" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.85rem;">
                            <i class="bi bi-sort-down me-1"></i>
                            <span id="sortLabel">{{ __('Urutkan') }}: {{ ['random' => __('Acak'), 'latest' => __('Terbaru'), 'popular' => __('Terpopuler'), 'unanswered' => __('Belum Dijawab')][$currentSort] ?? __('Acak') }}</span>
                        </button>
                        <ul class="dropdown-menu shadow-sm border-0" aria-labelledby="dropdownSort">
                            <li><a class="dropdown-item small" href="{{ route('forum', ['page' => $currentPage, 'q' => $currentKeyword ?: null, 'sort' => 'random']) }}">{{ __('Acak') }}</a></li>
                            <li><a class="dropdown-item small" href="{{ route('forum', ['page' => $currentPage, 'q' => $currentKeyword ?: null, 'sort' => 'latest']) }}">{{ __('Terbaru') }}</a></li>
                            <li><a class="dropdown-item small" href="{{ route('forum', ['page' => $currentPage, 'q' => $currentKeyword ?: null, 'sort' => 'popular']) }}">{{ __('Terpopuler') }}</a></li>
                            <li><a class="dropdown-item small" href="{{ route('forum', ['page' => $currentPage, 'q' => $currentKeyword ?: null, 'sort' => 'unanswered']) }}">{{ __('Belum Dijawab') }}</a></li>
                        </ul>
                    </div>
                </div>

                {{-- FEED POSTS CONTAINER (Lazy Loaded) --}}
                <div id="postsFeedContainer" class="d-flex flex-column">
                    @include('pages.partials.forumPosts', ['forums' => $forums, 'likedForumIds' => $likedForumIds])

                    
                    
                </div>

                {{-- EMPTY STATE KALAU HASIL PENCARIAN / FILTER KOSONG --}}
                <div id="emptySearchFeed" class="sidebar-card text-center py-5 {{ $forums->isEmpty() ? '' : 'd-none' }}">
                    <i class="bi bi-chat-square-dots text-muted fs-1 d-block mb-2"></i>
                    <h5 class="fw-bold text-dark mb-1">{{ __('Tidak ada diskusi yang ditemukan') }}</h5>
                    <p class="text-muted small mb-3">{{ __('Coba gunakan kata kunci pencarian lain atau pilih kategori yang berbeda.') }}</p>
                    <a class="btn btn-sm btn-outline-danger" href="{{ route('forum') }}">
                        <i class="bi bi-chat-left-text me-1"></i> {{ __('Semua Diskusi') }}
                    </a>
                </div>

                {{-- LAZY LOAD TRIGGER & LOADING SPINNER --}}
                <div id="publicForumLazyLoadTrigger" class="text-center my-4 {{ $forums->hasMorePages() ? '' : 'd-none' }}">
                    <div id="publicForumLazySpinner" class="d-none py-3">
                        <div class="spinner-border text-danger spinner-border-sm me-2" role="status" aria-hidden="true"></div>
                        <span class="text-muted small fw-semibold">{{ __('Memuat postingan lainnya...') }}</span>
                    </div>
                    <button type="button" id="btnLoadMorePublicPosts" class="btn btn-outline-danger btn-sm px-4 rounded-pill fw-semibold shadow-sm" data-next-url="{{ $forums->nextPageUrl() }}">
                        <i class="bi bi-arrow-down-circle me-1"></i> {{ __('Muat Postingan Lainnya') }}
                    </button>
                </div>

                {{-- STATUS AKHIR FEED --}}
                <div id="publicForumEndOfFeed" class="text-center py-3 text-muted small {{ $forums->hasMorePages() ? 'd-none' : '' }}">
                    @if($forums->total() > 0)
                        <i class="bi bi-check2-circle text-success me-1"></i> {{ __('Anda telah melihat semua diskusi di forum ini.') }}
                    @endif
                </div>

            </main>

            {{-- =========================================================================
                 KOLOM KANAN: WIDGET PENCARIAN & KLUB (FACEBOOK RIGHT SIDEBAR)
                 ========================================================================= --}}
            <aside class="col-lg-3 d-none d-lg-block">
                <div class="sticky-forum-sidebar">

                    {{-- SEARCH WIDGET (Matching PHP Reference: search-bar form) --}}
                    <div class="sidebar-card mb-3 search-widget-bar">
                        <form method="GET" action="{{ route('forum') }}">
                            <input type="hidden" name="page" value="{{ $currentPage }}">
                            <input type="hidden" name="sort" value="{{ $currentSort }}">
                            <input type="text" id="widgetSearchInput" name="q" placeholder="{{ __('Cari diskusi...') }}" 
                                   value="{{ $currentKeyword }}" autocomplete="off">
                            <button type="submit"><i class="bi bi-search me-1"></i> {{ __('Cari') }}</button>
                        </form>
                    </div>

                    {{-- KLUB TERPOPULER / PILIHAN DISKUSI LAINNYA --}}
                    <div class="sidebar-card mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold mb-0 text-dark" style="font-size: 0.85rem; letter-spacing: 0.5px; text-transform: uppercase;">
                                {{ __('Komunitas & Klub Aktif') }}
                            </h6>
                            <a href="{{ route('club') }}" class="text-decoration-none small text-danger fw-bold">{{ __('Lihat Semua') }}</a>
                        </div>

                        <div class="d-flex flex-column gap-3">
                            @forelse ($activeClubs as $activeClub)
                                @php
                                    $clubInitials = collect(explode(' ', trim($activeClub->nama)))
                                        ->filter()
                                        ->take(2)
                                        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
                                        ->implode('');
                                @endphp
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-2">
                                        @if ($activeClub->logo_url)
                                            <img src="{{ $activeClub->logo_url }}" alt="" class="rounded-circle"
                                                 style="width: 36px; height: 36px; object-fit: cover;">
                                        @else
                                            <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center fw-bold"
                                                 style="width: 36px; height: 36px; font-size: 0.8rem;">
                                                {{ $clubInitials ?: 'AC' }}
                                            </div>
                                        @endif
                                        <div>
                                            <div class="fw-bold small text-dark line-clamp-1">{{ $activeClub->nama }}</div>
                                            <small class="text-muted" style="font-size: 0.72rem;">{{ $activeClub->members_count }} {{ __('Anggota') }}</small>
                                        </div>
                                    </div>
                                    <a href="{{ route('isiClub', $activeClub) }}" class="btn btn-sm btn-outline-danger py-0 px-2 rounded-pill" style="font-size: 0.78rem;">{{ __('Lihat') }}</a>
                                </div>
                            @empty
                                <small class="text-muted">{{ __('Belum ada klub aktif.') }}</small>
                            @endforelse
                        </div>
                    </div>

                    {{-- ATURAN FORUM --}}
                    <div class="sidebar-card" id="pedomanForum">
                        <div class="d-flex align-items-center gap-2 mb-2 text-danger fw-bold">
                            <i class="bi bi-shield-check"></i>
                            <span class="text-dark fw-bold" style="font-size: 0.85rem;">{{ __('Etika Komunitas') }}</span>
                        </div>
                        <ul class="list-unstyled text-muted small mb-0 d-flex flex-column gap-2" style="font-size: 0.8rem;">
                            <li><i class="bi bi-check2 text-success me-1"></i> {{ __('Eye protection (kacamata z87.1) wajib selalu siap.') }}</li>
                            <li><i class="bi bi-check2 text-success me-1"></i> {{ __('Dilarang membahas senjata api atau peluru tajam.') }}</li>
                            <li><i class="bi bi-check2 text-success me-1"></i> {{ __('Jual beli unit wajib melalui menu Marketplace resmi.') }}</li>
                        </ul>
                    </div>

                </div>
            </aside>

        </div>
    </div>
</div>

{{-- =========================================================================
     MODAL POPUP KOMENTAR (DEDICATED POPUP FOR COMMENTS)
     ========================================================================= --}}
<div class="modal fade" id="commentPopupModal" tabindex="-1" aria-labelledby="commentPopupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content border-0 shadow">
            {{-- Header Modal --}}
            <div class="modal-header border-bottom py-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-chat-square-text-fill text-danger fs-5" style="color: var(--deep-red, #8B1E1E) !important;"></i>
                    <h5 class="modal-title fw-bold text-dark mb-0" id="commentPopupModalLabel">
                        {{ __('Komentar Diskusi') }}
                    </h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            {{-- Body Modal --}}
            <div class="modal-body p-3 p-md-4">
                {{-- Cuplikan Postingan Induk --}}
                <div class="p-3 rounded-3 mb-3" style="background-color: var(--bone-strong, #f2f0ee); border: 1px solid var(--line-soft, rgba(30,30,30,0.08));">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <img loading="lazy" decoding="async" src="{{ asset('img/blankPhotoProfile.png') }}" id="modalPostAuthorAvatar" alt="Avatar" class="post-avatar" style="width: 32px; height: 32px;">
                        <div>
                            <strong class="d-block text-dark small" id="modalPostAuthorName">{{ __('Nama Penulis') }}</strong>
                            <span class="text-muted" style="font-size: 0.72rem;" id="modalPostTime">2 jam lalu</span>
                        </div>
                    </div>
                    <h6 class="fw-bold text-dark mb-1" id="modalPostTitle" style="font-size: 0.95rem; line-height: 1.4;">{{ __('Judul Post') }}</h6>
                    <p class="text-muted small mb-0" id="modalPostExcerpt" style="line-height: 1.45;">{{ __('Cuplikan isi postingan...') }}</p>
                </div>

                {{-- Header Balasan --}}
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-dark" style="font-size: 0.9rem;">
                        <i class="bi bi-chat-dots me-1 text-danger"></i> {{ __('Balasan Komunitas') }} (<span id="modalCommentCount">0</span>)
                    </h6>
                    <small class="text-muted">{{ __('Semua komentar') }}</small>
                </div>

                {{-- Daftar Komentar Scrollable --}}
                <div id="modalCommentsList" class="d-flex flex-column gap-3">
                    {{-- Diisi secara dinamis via JavaScript --}}
                </div>
            </div>

            {{-- Footer / Input Kirim Komentar --}}
            <div class="modal-footer border-top p-3 bg-white">
                <form id="modalCommentForm" onsubmit="handlePopupCommentSubmit(event)" class="w-100 m-0">
                    <input type="hidden" id="modalActivePostId" value="">
                    <div class="d-flex align-items-center gap-2">
                        <img loading="lazy" decoding="async" src="{{ Auth::check() && Auth::user()->profile_picture ? asset('storage/' . Auth::user()->profile_picture) : asset('img/blankPhotoProfile.png') }}" 
                             alt="Avatar" class="post-avatar" style="width: 36px; height: 36px;">
                        <input type="text" id="modalCommentInput" class="comment-input-box" placeholder="{{ __('Tulis komentar publik Anda...') }}" required autocomplete="off">
                        <button type="submit" class="btn btn-danger px-3 rounded-pill fw-bold" style="background-color: var(--deep-red, #8B1E1E); border-color: var(--deep-red, #8B1E1E); white-space: nowrap;">
                            <i class="bi bi-send-fill me-1"></i> {{ __('Kirim') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

{{-- =========================================================================
     MODAL BUAT DISKUSI BARU (MATCHING PHP REFERENCE: discussionModal)
     ========================================================================= --}}
<div class="modal fade" id="discussionModal" tabindex="-1" aria-labelledby="discussionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header text-white" style="background-color: var(--deep-red, #8B1E1E);">
                <h5 class="modal-title fw-bold" id="discussionModalLabel">
                    <i class="bi bi-chat-square-quote me-2"></i> {{ __('Buat Diskusi Baru') }}
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                @auth
                <form id="newDiscussionForm" method="POST" action="{{ route('forum.store') }}" enctype="multipart/form-data" autocomplete="off">
                    @csrf
                    <div class="mb-3">
                        <label for="discussionCategory" class="form-label fw-bold">{{ __('Kategori') }}: <span class="text-danger">*</span></label>
                        <select class="form-select" id="discussionCategory" name="category" required>
                            <option value="semua">{{ __('Semua Diskusi') }} ({{ __('Umum') }})</option>
                            <option value="unit">{{ __('Unit & Upgrade (AEG/GBB/Spring)') }}</option>
                            <option value="gear">{{ __('Tactical Gear & Armor') }}</option>
                            <option value="event">{{ __('Skirmish & Event Milsim') }}</option>
                            <option value="qna">{{ __('Tanya Jawab Pemula') }}</option>
                            <option value="lounge">{{ __('Coffee Lounge & Santai') }}</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="discussionBody" class="form-label fw-bold">{{ __('Isi Diskusi') }}: <span class="text-danger">*</span></label>
                        <textarea class="form-control" id="discussionBody" name="content" rows="5" placeholder="{{ __('Tuliskan detail dan pertanyaan Anda di sini...') }}" required></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">{{ __('Lampiran Foto (Opsional)') }}:</label>
                        <input type="file" class="form-control" name="img" accept="image/jpeg,image/png,image/webp">
                        <small class="text-muted">{{ __('Format didukung: JPG, PNG, WEBP (Maksimal 3MB).') }}</small>
                    </div>

                    <div class="alert alert-light border small text-muted mb-0">
                        <i class="bi bi-info-circle text-primary me-1"></i>
                        {{ __('Pastikan isi postingan Anda ramah, mematuhi etika keselamatan bermain airsoft, dan tidak mengandung unsur provokasi.') }}
                    </div>

                    <div class="modal-footer border-0 px-0 pb-0 mt-3">
                        <button type="button" class="btn btn-secondary px-3" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                        <button type="submit" class="btn btn-danger px-4 fw-bold" style="background-color: var(--deep-red, #8B1E1E); border-color: var(--deep-red, #8B1E1E);">
                            <i class="bi bi-send-fill me-1"></i> {{ __('Kirim Diskusi') }}
                        </button>
                    </div>
                </form>
                @else
                    <div class="text-center">
                        <p class="mb-3">{{ __('Silakan login untuk membuat diskusi.') }}</p>
                        <a class="btn btn-danger" href="{{ route('login') }}">{{ __('Login') }}</a>
                    </div>
                @endauth
            </div>
        </div>
    </div>
</div>

{{-- =========================================================================
     MODAL KONFIRMASI HAPUS (MATCHING PHP REFERENCE: deleteModal)
     ========================================================================= --}}
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow text-center p-3">
            <div class="modal-body">
                <i class="bi bi-exclamation-triangle-fill text-danger fs-1 d-block mb-2"></i>
                <h5 class="fw-bold text-dark mb-2" id="deleteModalLabel">{{ __('Konfirmasi Hapus') }}</h5>
                <p class="text-muted small mb-2">{{ __('Apakah Anda yakin ingin menghapus postingan:') }}</p>
                <p class="mb-3"><strong id="deletePostTitle" class="text-dark"></strong>?</p>
                <p style="color: #d32f2f; font-size: 0.8rem; font-weight: 500;">{{ __('Tindakan ini tidak dapat dibatalkan!') }}</p>
                <input type="hidden" id="deletePostId">
                <div class="d-flex justify-content-center gap-2 mt-3">
                    <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="button" class="btn btn-danger btn-sm px-3 fw-bold" onclick="deletePost()">{{ __('Ya, Hapus') }}</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const FORUM_I18N = {
        likeError: @json(__('Like gagal diproses. Silakan coba lagi.')),
        liked: @json(__('Disukai')),
        like: @json(__('Suka')),
        loadMore: @json(__('Muat Postingan Lainnya')),
        loadFailed: @json(__('Gagal memuat. Klik untuk coba lagi')),
    };

    document.addEventListener('DOMContentLoaded', function () {
        const feedContainer = document.getElementById('postsFeedContainer');
        const triggerWrapper = document.getElementById('publicForumLazyLoadTrigger');
        const spinnerEl = document.getElementById('publicForumLazySpinner');
        const btnLoadMore = document.getElementById('btnLoadMorePublicPosts');
        const endOfFeedEl = document.getElementById('publicForumEndOfFeed');

        let isLoadingPosts = false;
        let observer = null;

        function fetchMorePublicPosts() {
            if (isLoadingPosts || !btnLoadMore || !feedContainer) return;

            const nextUrl = btnLoadMore.getAttribute('data-next-url');
            if (!nextUrl) {
                if (triggerWrapper) triggerWrapper.classList.add('d-none');
                if (endOfFeedEl) endOfFeedEl.classList.remove('d-none');
                return;
            }

            isLoadingPosts = true;
            btnLoadMore.classList.add('d-none');
            if (spinnerEl) spinnerEl.classList.remove('d-none');

            fetch(nextUrl, {
                method: 'GET',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(response => {
                if (!response.ok) throw new Error('Network error');
                return response.json();
            })
            .then(data => {
                if (data && data.html) {
                    const tempDiv = document.createElement('div');
                    tempDiv.innerHTML = data.html;
                    while (tempDiv.firstChild) {
                        feedContainer.appendChild(tempDiv.firstChild);
                    }
                }

                if (data && data.hasMore && data.nextPageUrl) {
                    btnLoadMore.setAttribute('data-next-url', data.nextPageUrl);
                    btnLoadMore.classList.remove('d-none');
                    btnLoadMore.innerHTML = '<i class="bi bi-arrow-down-circle me-1"></i> ' + FORUM_I18N.loadMore;
                    if (triggerWrapper) triggerWrapper.classList.remove('d-none');
                } else {
                    btnLoadMore.removeAttribute('data-next-url');
                    if (triggerWrapper) triggerWrapper.classList.add('d-none');
                    if (endOfFeedEl) endOfFeedEl.classList.remove('d-none');
                    if (observer) observer.disconnect();
                }
            })
            .catch(err => {
                console.error('Error loading more forum posts:', err);
                btnLoadMore.classList.remove('d-none');
                btnLoadMore.innerHTML = '<i class="bi bi-arrow-clockwise me-1"></i> ' + FORUM_I18N.loadFailed;
            })
            .finally(() => {
                isLoadingPosts = false;
                if (spinnerEl) spinnerEl.classList.add('d-none');
            });
        }

        if (btnLoadMore) {
            btnLoadMore.addEventListener('click', fetchMorePublicPosts);
        }

        if ('IntersectionObserver' in window && triggerWrapper) {
            observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting && !isLoadingPosts) {
                        const nextUrl = btnLoadMore ? btnLoadMore.getAttribute('data-next-url') : null;
                        if (nextUrl) {
                            fetchMorePublicPosts();
                        }
                    }
                });
            }, {
                rootMargin: '250px 0px',
                threshold: 0.01
            });

            observer.observe(triggerWrapper);
        }
    });

    document.addEventListener('submit', async function (event) {
        const form = event.target.closest('[data-forum-like-form]');
        if (!form) return;

        event.preventDefault();

        const button = form.querySelector('button[type="submit"]');
        const post = form.closest('.fb-post-card');
        const count = post && post.querySelector('.like-count-num');
        const errorMessage = form.querySelector('.like-error');
        if (!button || !count) return;

        const originalButtonContent = button.innerHTML;
        button.disabled = true;
        errorMessage.classList.add('d-none');
        errorMessage.textContent = '';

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
                throw new Error(result.message || FORUM_I18N.likeError);
            }

            button.classList.toggle('liked', result.liked);
            button.setAttribute('aria-pressed', result.liked ? 'true' : 'false');
            button.innerHTML = result.liked
                ? '<i class="bi bi-hand-thumbs-up-fill"></i> ' + FORUM_I18N.liked
                : '<i class="bi bi-hand-thumbs-up"></i> ' + FORUM_I18N.like;
            count.textContent = result.likes;
        } catch (error) {
            button.innerHTML = originalButtonContent;
            errorMessage.textContent = error.message || FORUM_I18N.likeError;
            errorMessage.classList.remove('d-none');
        } finally {
            button.disabled = false;
        }
    });
</script>
@endpush

{{-- Legacy mock-data JavaScript is intentionally disabled; this page now submits through web forms. --}}
{{-- @push('scripts')
<script>
    /* ==========================================================================
       FORUM JAVASCRIPT - FILTERING, SEARCHING & POPUP COMMENTS
       ========================================================================== */

    let activeCategory = '{{ $currentPage }}';
    let currentSearchQuery = '{{ $currentKeyword }}'.toLowerCase();

    // Data Simulasi Diskusi & Komentar Popup
    const forumPostData = {
        1: {
            title: "[PANDUAN UTAMA] Aturan Keselamatan & Etika Bermain Airsoft di Indonesia (Zero Orange Tip & Eye Protection)",
            author: "Admin Airunovin",
            time: "2 jam lalu",
            excerpt: "Wajib dibaca oleh seluruh airsofter! Sesuai arahan federasi resmi, seluruh unit airsoft hanya boleh dimainkan di arena skirmish resmi dengan kacamata berstandar ANSI Z87.1. Dilarang keras menenteng unit di tempat umum atau mengubah mekanisme menjadi peluru tajam. Jaga integritas komunitas kita!",
            comments: [
                { author: "Kapten Rangga", time: "1 jam lalu", text: "Siap min, safety first adalah nomor satu di setiap skirmish.", likes: 12 },
                { author: "Budi Gunawan", time: "45 menit lalu", text: "Sangat setuju min, sosialisasi ke pemain pemula di lapangan harus terus digalakkan.", likes: 8 },
                { author: "Reza Pratama", time: "15 menit lalu", text: "Mantap, gunbag tertutup mutlak hukumnya saat bawa unit keluar rumah.", likes: 5 }
            ]
        },
        2: {
            title: "Rekomendasi Upgrade Inner Barrel & Hop-Up Rubber untuk AEG M4 CQB agar FPS Stabil di 350?",
            author: "Budi \"Shadow\" Gunawan",
            time: "3 jam lalu",
            excerpt: "Halo agan-agan tuner, mau tanya setup inner barrel merk apa yang paling presisi untuk panjang 275mm? Saat ini pakai chamber standar plastik dan grouping di jarak 25 meter agak menyebar. Apakah ganti Maple Leaf Macaron 60° sudah cukup atau perlu ganti chamber metal sekalian?",
            comments: [
                { author: "Dian Gunsmith", time: "2 jam lalu", text: "Pakai inner barrel Prometheus EG 6.03mm panjang 275mm dipadu Maple Leaf Macaron 60° dan omega nub. Dijamin grouping rapat!", likes: 14 },
                { author: "Kevin Setiawan", time: "1 jam lalu", text: "Chamber ganti Prowin atau Maxx Model juga om biar kompresi kedap.", likes: 6 }
            ]
        },
        3: {
            title: "Review GBB Tokyo Marui Hi-Capa 5.1 Gold Match setelah 1 Tahun Pemakaian Rutin",
            author: "Reza Pratama",
            time: "5 jam lalu",
            excerpt: "Slide bawaan plastik ABS khas Jepang ternyata awet banget asalkan selalu pakai gas low-pressure (134a/Puff Dino 1100). Recoil renyah, trigger pull sangat responsif untuk speedsoft...",
            comments: [
                { author: "Budi Gunawan", time: "3 jam lalu", text: "TM Hi-Capa emang king of GBB om, cycling-nya kenceng banget.", likes: 9 },
                { author: "Kapten Rangga", time: "2 jam lalu", text: "Pernah coba ganti slide metal gak om? Berpengaruh ke efisiensi gas gak?", likes: 4 }
            ]
        },
        4: {
            title: "Persiapan Milsim Operasi Hutan 24 Jam: Roster & Checklist Perlengkapan Wajib",
            author: "Kapten Rangga",
            time: "8 jam lalu",
            excerpt: "Untuk rekan-rekan squad yang sudah terdaftar pada agenda milsim bulan depan, mohon perhatikan pembatasan amunisi real-cap/mid-cap (maksimal 300 BB), hydration pack 2 liter, dan dead rag merah...",
            comments: [
                { author: "Dian Gunsmith", time: "6 jam lalu", text: "Siap kapten, radio HT Baofeng frekuensi squad sudah di-sync.", likes: 7 },
                { author: "Reza Pratama", time: "4 jam lalu", text: "Baterai LiPo cadangan dan goggle night vision siap bertugas!", likes: 5 }
            ]
        },
        5: {
            title: "Share Rekomendasi Goggle & Mesh Mask yang Nyaman dan Anti-Fog untuk Pemain Berkacamata Minus?",
            author: "Kevin Setiawan",
            time: "1 hari lalu",
            excerpt: "Ijin bertanya para suhu, saya mata minus 4.5 dan kesulitan saat main indoor karena kacamata selalu berembun parah dalam 10 menit. Ada saran goggle yang ada fan blower atau model full face mask yang muat frame kacamata?",
            comments: [
                { author: "Admin Airunovin", time: "20 jam lalu", text: "Bisa coba goggle ESS Profile NVG dengan insert rx optik khusus minus, atau masker Dye i4/i5 yang busanya luas dan anti-fog thermal lens.", likes: 11 },
                { author: "Budi Gunawan", time: "18 jam lalu", text: "Pakai fan blower kecil yang dipasang di atas goggle juga ampuh om, dijamin embun hilang.", likes: 6 }
            ]
        },
        6: {
            title: "Momen Paling Berkesan & Lucu Saat Skirmish Pertama Kali? Yuk Cerita!",
            author: "Dian Gunsmith",
            time: "1 hari lalu",
            excerpt: "Hal paling seru sehabis main seharian adalah kumpul bareng squad di coffee shop basecamp, saling berbagi cerita lucu saat salah flanking atau kena ricochet BB sendiri. Apa momen paling berkesan agan-agan waktu pertama kali main?",
            comments: [
                { author: "Kapten Rangga", time: "22 jam lalu", text: "Momen paling lucu waktu flanking musuh dari belakang, pas mau nembak mag-nya malah copot jatuh ke semak-semak wkwk.", likes: 18 },
                { author: "Kevin Setiawan", time: "20 jam lalu", text: "Kena hit di ujung telinga karena nekat intip barrier tanpa pelindung kuping, langsung kapok dan beli mesh mask full!", likes: 12 }
            ]
        }
    };

    // 1. FILTER KATEGORI (Matching PHP Reference page=...)
    function filterCategory(category) {
        activeCategory = category;

        document.querySelectorAll('.category-menu-link').forEach(link => {
            if (link.getAttribute('data-cat') === category) {
                link.classList.add('active');
            } else {
                link.classList.remove('active');
            }
        });

        document.querySelectorAll('.mobile-cat-pill').forEach(pill => {
            const url = new URL(pill.href, window.location.origin);
            if (url.searchParams.get('page') === category) {
                pill.classList.add('active');
            } else {
                pill.classList.remove('active');
            }
        });

        applyFilters();
    }

    // 2. LIVE SEARCH & KEYWORD FILTER
    function handleSearchSubmit(e) {
        e.preventDefault();
        const input = document.getElementById('widgetSearchInput');
        const query = input.value.trim();
        applySearchQuery(query);
    }

    function applySearchQuery(query) {
        currentSearchQuery = query.toLowerCase();
        const alertEl = document.getElementById('searchInfoAlert');
        const labelEl = document.getElementById('searchQueryLabel');

        if (currentSearchQuery.length > 0) {
            alertEl.classList.remove('d-none');
            labelEl.textContent = query;
        } else {
            alertEl.classList.add('d-none');
        }

        applyFilters();
    }

    function clearSearchFilter() {
        document.getElementById('widgetSearchInput').value = '';
        currentSearchQuery = '';
        document.getElementById('searchInfoAlert').classList.add('d-none');
        filterCategory('semua');
    }

    // 3. GABUNGAN FILTER
    function applyFilters() {
        const posts = document.querySelectorAll('#postsFeedContainer .fb-post-card');
        let visibleCount = 0;

        posts.forEach(post => {
            const postCategory = post.getAttribute('data-category') || '';
            const postTitle = (post.getAttribute('data-title') || '').toLowerCase();
            const postContent = (post.getAttribute('data-content') || '').toLowerCase();
            const postText = post.innerText.toLowerCase();

            const matchCategory = (activeCategory === 'semua') || postCategory.includes(activeCategory);
            const matchSearch = (currentSearchQuery === '') || 
                                postTitle.includes(currentSearchQuery) || 
                                postContent.includes(currentSearchQuery) || 
                                postText.includes(currentSearchQuery);

            if (matchCategory && matchSearch) {
                post.classList.remove('d-none');
                visibleCount++;
            } else {
                post.classList.add('d-none');
            }
        });

        document.getElementById('visibleCountText').textContent = visibleCount;
        const emptyState = document.getElementById('emptySearchFeed');
        if (visibleCount === 0) {
            emptyState.classList.remove('d-none');
        } else {
            emptyState.classList.add('d-none');
        }
    }

    // 4. SORTING
    function setSortMode(mode, label) {
        document.getElementById('sortLabel').textContent = 'Urutkan: ' + label;
        const container = document.getElementById('postsFeedContainer');
        const posts = Array.from(container.children);

        if (mode === 'popular') {
            posts.sort((a, b) => {
                const likesA = parseInt(a.getAttribute('data-likes') || '0', 10);
                const likesB = parseInt(b.getAttribute('data-likes') || '0', 10);
                return likesB - likesA;
            });
            posts.forEach(p => container.appendChild(p));
        } else {
            posts.sort((a, b) => {
                const idA = parseInt(a.getAttribute('data-id') || '0', 10);
                const idB = parseInt(b.getAttribute('data-id') || '0', 10);
                return idA - idB;
            });
            posts.forEach(p => container.appendChild(p));
        }
    }

    // 5. LIKE INTERACTION (FACEBOOK STYLE)
    function toggleLike(btn, postId) {
        const postCard = document.getElementById('post-item-' + postId);
        const countSpan = postCard ? postCard.querySelector('.like-count-num') : null;
        let currentLikes = countSpan ? parseInt(countSpan.textContent, 10) : 0;
        const isLiked = btn.classList.contains('liked');

        if (isLiked) {
            btn.classList.remove('liked');
            btn.innerHTML = '<i class="bi bi-hand-thumbs-up"></i> Suka';
            if (countSpan) countSpan.textContent = Math.max(0, currentLikes - 1);
        } else {
            btn.classList.add('liked');
            btn.innerHTML = '<i class="bi bi-hand-thumbs-up-fill text-danger"></i> <span class="text-danger">Disukai</span>';
            if (countSpan) countSpan.textContent = currentLikes + 1;
        }
    }

    // 6. POPUP MODAL KOMENTAR (OPEN, RENDER & SUBMIT)
    function openCommentPopup(postId) {
        const post = forumPostData[postId];
        if (!post) return;

        document.getElementById('modalActivePostId').value = postId;
        document.getElementById('modalPostTitle').textContent = post.title;
        document.getElementById('modalPostAuthorName').textContent = post.author;
        document.getElementById('modalPostTime').textContent = post.time;
        document.getElementById('modalPostExcerpt').textContent = post.excerpt;

        renderModalComments(post.comments);

        const modal = new bootstrap.Modal(document.getElementById('commentPopupModal'));
        modal.show();
    }

    function renderModalComments(comments) {
        const container = document.getElementById('modalCommentsList');
        document.getElementById('modalCommentCount').textContent = comments.length;

        if (comments.length === 0) {
            container.innerHTML = `
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-chat-left-dots fs-3 d-block mb-1"></i>
                    <small>Belum ada balasan. Jadilah yang pertama memberikan komentar!</small>
                </div>
            `;
            return;
        }

        container.innerHTML = comments.map(c => `
            <div class="d-flex align-items-start gap-2">
                <img loading="lazy" decoding="async" src="{{ asset('img/blankPhotoProfile.png') }}" alt="Avatar" class="post-avatar" style="width: 34px; height: 34px;">
                <div class="flex-grow-1">
                    <div class="comment-bubble">
                        <strong class="d-block text-dark" style="font-size: 0.85rem;">${escapeHtml(c.author)}</strong>
                        <span style="font-size: 0.88rem; color: #2b2b2b;">${escapeHtml(c.text)}</span>
                    </div>
                    <div class="d-flex align-items-center gap-3 ms-2 mt-1" style="font-size: 0.75rem; color: var(--text-muted, #6b6b6b);">
                        <span>${escapeHtml(c.time || 'Baru saja')}</span>
                        <button type="button" class="btn btn-link btn-sm p-0 text-muted text-decoration-none fw-semibold" onclick="toggleCommentLike(this)">
                            Suka <span class="comment-like-count">${c.likes ? `(${c.likes})` : ''}</span>
                        </button>
                    </div>
                </div>
            </div>
        `).join('');
    }

    function toggleCommentLike(btn) {
        const isLiked = btn.classList.contains('text-danger');
        if (isLiked) {
            btn.classList.remove('text-danger');
            btn.innerHTML = 'Suka';
        } else {
            btn.classList.add('text-danger');
            btn.innerHTML = 'Disukai';
        }
    }

    function handlePopupCommentSubmit(e) {
        e.preventDefault();
        const input = document.getElementById('modalCommentInput');
        const text = input.value.trim();
        const postId = document.getElementById('modalActivePostId').value;
        if (!text || !postId) return;

        const currentAuthor = "{{ Auth::check() ? Auth::user()->nama : 'Sobat Airsoft' }}";
        const newComment = {
            author: currentAuthor,
            time: "Baru saja",
            text: text,
            likes: 0
        };

        // Simpan ke memory
        if (!forumPostData[postId]) {
            forumPostData[postId] = { comments: [] };
        }
        forumPostData[postId].comments.push(newComment);

        // Update tampilan modal
        renderModalComments(forumPostData[postId].comments);

        // Update counter di kartu postingan feed
        const postCard = document.getElementById('post-item-' + postId);
        if (postCard) {
            const countVal = postCard.querySelector('.comment-count-val');
            if (countVal) {
                countVal.textContent = forumPostData[postId].comments.length;
            }
        }

        input.value = '';

        // Scroll otomatis ke bawah modal body
        const modalBody = document.querySelector('#commentPopupModal .modal-body');
        if (modalBody) {
            modalBody.scrollTop = modalBody.scrollHeight;
        }
    }

    function sharePost(title) {
        if (navigator.clipboard) {
            navigator.clipboard.writeText(window.location.href);
            alert(`Tautan diskusi "${title}" berhasil disalin ke papan klip!`);
        } else {
            alert(`Tautan siap dibagikan untuk diskusi: "${title}"`);
        }
    }

    // 7. ACTIONS: showDeleteModal, closeDeleteModal, deletePost, editPost, reportPost
    function showDeleteModal(postId, postTitle) {
        document.getElementById('deletePostId').value = postId;
        document.getElementById('deletePostTitle').innerText = postTitle;
        const modal = new bootstrap.Modal(document.getElementById('deleteModal'));
        modal.show();
    }

    function closeDeleteModal() {
        const modalEl = document.getElementById('deleteModal');
        const modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();
    }

    function deletePost() {
        const postId = document.getElementById('deletePostId').value;
        const postCard = document.getElementById('post-item-' + postId);
        closeDeleteModal();
        if (postCard) {
            postCard.style.transition = 'all 0.3s ease';
            postCard.style.opacity = '0';
            postCard.style.transform = 'scale(0.95)';
            setTimeout(() => {
                postCard.remove();
                applyFilters();
            }, 300);
        }
    }

    function editPost(postId) {
        alert("Fitur edit diskusi ID #" + postId + " dibuka (Simulasi View).");
    }

    function reportPost(postId) {
        if (confirm("Apakah Anda yakin ingin melaporkan postingan ID #" + postId + "?")) {
            alert("Laporan Anda untuk diskusi ID #" + postId + " telah diterima oleh tim moderator.");
        }
    }

    // 8. SUBMIT DISKUSI BARU (Simulasi)
    function handleNewDiscussionSubmit(e) {
        e.preventDefault();
        const title = document.getElementById('discussionTitle').value;
        const category = document.getElementById('discussionCategory').value;
        const body = document.getElementById('discussionBody').value;

        const modalEl = document.getElementById('discussionModal');
        const modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) modal.hide();

        const newId = Date.now();
        const currentAuthor = "{{ Auth::check() ? Auth::user()->nama : 'Pengguna Baru' }}";

        // Inisialisasi data komentar untuk post baru
        forumPostData[newId] = {
            title: title,
            author: currentAuthor,
            time: "Baru saja",
            excerpt: body,
            comments: []
        };

        const newPostHtml = `
            <article class="fb-post-card" id="post-item-${newId}" data-id="${newId}" data-category="semua ${category}" data-likes="0"
                     data-title="${escapeHtml(title).toLowerCase()}"
                     data-content="${escapeHtml(body).toLowerCase()}">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <img loading="lazy" decoding="async" src="{{ Auth::check() && Auth::user()->profile_picture ? asset('storage/' . Auth::user()->profile_picture) : asset('img/blankPhotoProfile.png') }}" 
                             alt="Avatar" class="post-avatar">
                        <div>
                            <div class="d-flex align-items-center flex-wrap gap-1">
                                <a href="javascript:void(0)" class="post-author-name">${escapeHtml(currentAuthor)}</a>
                                <span class="badge bg-secondary-subtle text-dark border ms-1" style="font-size: 0.72rem;">${category.toUpperCase()}</span>
                            </div>
                            <div class="post-meta-time">
                                <span>Baru saja</span>
                                <span>&bull;</span>
                                <i class="bi bi-globe-americas" title="Publik"></i>
                            </div>
                        </div>
                    </div>
                    <div class="dropdown">
                        <button class="dropdown-post-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-three-dots"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                            <li><a class="dropdown-item small" href="javascript:void(0)" onclick="editPost(${newId})"><i class="bi bi-pencil me-2 text-success"></i> Edit</a></li>
                            <li><a class="dropdown-item small text-danger" href="javascript:void(0)" onclick="showDeleteModal(${newId}, '${escapeHtml(title)}')"><i class="bi bi-trash3 me-2"></i> Hapus</a></li>
                        </ul>
                    </div>
                </div>
                <a href="javascript:void(0)" class="discussion-title">${escapeHtml(title)}</a>
                <p class="discussion-excerpt">${escapeHtml(body)}</p>
                <div class="fb-stats-row">
                    <span class="likes-summary"><i class="bi bi-hand-thumbs-up-fill text-danger"></i> <span class="like-count-num">0</span> Suka</span>
                    <span role="button" onclick="openCommentPopup(${newId})" class="text-decoration-none text-muted" style="cursor: pointer;">
                        <span class="comment-count-val">0</span> Komentar
                    </span>
                </div>
                <div class="fb-action-bar">
                    <button type="button" class="fb-action-btn like-btn" onclick="toggleLike(this, ${newId})">
                        <i class="bi bi-hand-thumbs-up"></i> Suka
                    </button>
                    <button type="button" class="fb-action-btn" onclick="openCommentPopup(${newId})">
                        <i class="bi bi-chat-left-text"></i> Komentar
                    </button>
                    <button type="button" class="fb-action-btn" onclick="sharePost('${escapeHtml(title)}')">
                        <i class="bi bi-share"></i> Bagikan
                    </button>
                </div>
            </article>
        `;

        const feed = document.getElementById('postsFeedContainer');
        feed.insertAdjacentHTML('afterbegin', newPostHtml);
        document.getElementById('newDiscussionForm').reset();
        applyFilters();
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    document.addEventListener('DOMContentLoaded', function() {
        if (currentSearchQuery) {
            applySearchQuery(currentSearchQuery);
        } else if (activeCategory && activeCategory !== 'semua') {
            filterCategory(activeCategory);
        }
    });
</script>
@endpush
--}}
