<aside class="sidebar">
    <div class="brand d-flex align-items-center">
        <div class="brand-badge">A</div>
        <div>
            <div class="brand-name">{{ __('Admin Panel') }}</div>
            <small class="text-white-50">{{ __('Club & Event') }}</small>
        </div>
    </div>

    <nav class="nav-menu">
        <div class="nav-section">{{ __('Menu') }}</div>

        <a href="{{ route('admin.dashboard') }}" class="menu-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <span class="menu-icon"><i class="bi bi-speedometer2 fs-5"></i></span>
            <span>{{ __('Dashboard') }}</span>
        </a>
        <a href="{{ route('admin.club') }}" class="menu-link {{ request()->routeIs('admin.club') ? 'active' : '' }}">
            <span class="menu-icon"><i class="bi bi-shield-shaded fs-5"></i></span>
            <span>{{ __('Club') }}</span>
        </a>
        <a href="{{ route('admin.event') }}" class="menu-link {{ request()->routeIs('admin.event') ? 'active' : '' }}">
            <span class="menu-icon"><i class="bi bi-calendar-event fs-5"></i></span>
            <span>{{ __('Event') }}</span>
        </a>
        <a href="{{ route('admin.marketplace') }}" class="menu-link {{ request()->routeIs('admin.marketplace') ? 'active' : '' }}">
            <span class="menu-icon"><i class="bi bi-shop fs-5"></i></span>
            <span>{{ __('Marketplace (Toko)') }}</span>
        </a>
        <a href="{{ route('admin.product') }}" class="menu-link {{ request()->routeIs('admin.product') ? 'active' : '' }}">
            <span class="menu-icon"><i class="bi bi-box-seam fs-5"></i></span>
            <span>{{ __('Produk') }}</span>
        </a>
        <a href="{{ route('admin.registrasi') }}" class="menu-link {{ request()->routeIs('admin.registrasi') ? 'active' : '' }}">
            <span class="menu-icon"><i class="bi bi-person-lines-fill fs-5"></i></span>
            <span>{{ __('User & Registrasi') }}</span>
        </a>
        <a href="{{ route('admin.settings') }}" class="menu-link {{ request()->routeIs('admin.settings') ? 'active' : '' }}">
            <span class="menu-icon"><i class="bi bi-gear fs-5"></i></span>
            <span>{{ __('Settings') }}</span>
        </a>

        {{-- Language Switcher di Admin Sidebar --}}
        <div class="px-3 py-2 mt-3 pt-3 border-top border-secondary border-opacity-25">
            <div class="d-flex align-items-center justify-content-between text-white-50 small mb-2">
                <span class="d-flex align-items-center gap-1"><i class="bi bi-translate text-primary"></i> {{ __('Language') }}</span>
                <span class="badge bg-secondary" style="font-size: 0.7rem;">{{ app()->getLocale() === 'id' ? 'ID' : 'EN' }}</span>
            </div>
            <div class="btn-group btn-group-sm w-100" role="group" aria-label="Language switcher">
                <a href="{{ route('language.switch', ['locale' => 'id']) }}" 
                   class="btn btn-sm {{ app()->getLocale() === 'id' ? 'btn-primary text-white fw-bold' : 'btn-dark border-secondary text-white-50' }}" 
                   style="font-size: 11px; padding: 4px 8px;">
                   <x-flag-id /> Indonesia
                </a>
                <a href="{{ route('language.switch', ['locale' => 'en']) }}" 
                   class="btn btn-sm {{ app()->getLocale() === 'en' ? 'btn-primary text-white fw-bold' : 'btn-dark border-secondary text-white-50' }}" 
                   style="font-size: 11px; padding: 4px 8px;">
                   <x-flag-en /> English
                </a>
            </div>
        </div>

        <div class="nav-section mt-3 pt-3 border-top border-secondary border-opacity-25">{{ __('Sistem') }}</div>
        <a href="{{ route('home') }}" class="menu-link" target="_blank">
            <span class="menu-icon"><i class="bi bi-box-arrow-up-right fs-5"></i></span>
            <span>{{ __('Lihat Website') }}</span>
        </a>
        <form action="{{ route('admin.logout') }}" method="POST" class="m-0 p-0">
            @csrf
            <button type="submit" class="menu-link w-100 border-0 bg-transparent text-start text-danger" style="cursor: pointer;">
                <span class="menu-icon"><i class="bi bi-box-arrow-right fs-5 text-danger"></i></span>
                <span class="text-danger fw-semibold">{{ __('Logout Admin') }}</span>
            </button>
        </form>
    </nav>
</aside>
