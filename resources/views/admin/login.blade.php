<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ __('Portal Login Administrator') }} - AIRUNOVIN</title>
    <link rel="icon" type="image/png" href="{{ asset('img/favicon.png') }}">

    <link rel="stylesheet" href="{{ asset('css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --admin-bg-base: #0a0f1d;
            --admin-card-bg: rgba(16, 24, 40, 0.82);
            --admin-primary: #3b82f6;
            --admin-primary-hover: #2563eb;
            --admin-border: rgba(255, 255, 255, 0.12);
            --admin-input-bg: rgba(11, 18, 33, 0.7);
        }

        * {
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            background-color: var(--admin-bg-base);
            background-image: 
                radial-gradient(at 0% 0%, rgba(37, 99, 235, 0.18) 0px, transparent 50%),
                radial-gradient(at 100% 0%, rgba(220, 38, 38, 0.12) 0px, transparent 50%),
                radial-gradient(at 50% 100%, rgba(30, 58, 138, 0.25) 0px, transparent 60%);
            background-attachment: fixed;
            color: #f1f5f9;
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 1rem;
            margin: 0;
            position: relative;
            overflow-x: hidden;
        }

        /* Ambient background glow elements */
        .ambient-glow {
            position: absolute;
            width: 420px;
            height: 420px;
            border-radius: 50%;
            filter: blur(120px);
            opacity: 0.15;
            pointer-events: none;
            z-index: 0;
        }
        .ambient-glow-1 {
            top: 5%;
            left: 15%;
            background: #2563eb;
        }
        .ambient-glow-2 {
            bottom: 5%;
            right: 15%;
            background: #4f46e5;
        }

        .admin-card {
            width: 100%;
            max-width: 450px;
            background: var(--admin-card-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--admin-border);
            border-radius: 24px;
            padding: 2.5rem 2.25rem;
            box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.7), 0 0 0 1px rgba(255, 255, 255, 0.05);
            position: relative;
            z-index: 1;
            animation: cardFadeIn 0.4s ease-out;
        }

        @keyframes cardFadeIn {
            from {
                opacity: 0;
                transform: translateY(12px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .brand-logo-img {
            max-height: 44px;
            width: auto;
            object-fit: contain;
            filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.4));
        }

        .security-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            padding: 0.35rem 0.85rem;
            border-radius: 9999px;
            background: rgba(59, 130, 246, 0.12);
            color: #93c5fd;
            border: 1px solid rgba(59, 130, 246, 0.28);
        }

        /* Seamless input-group styling */
        .admin-input-group {
            background: var(--admin-input-bg);
            border: 1px solid var(--admin-border);
            border-radius: 12px;
            transition: all 0.2s ease;
            overflow: hidden;
        }

        .admin-input-group:focus-within {
            border-color: var(--admin-primary);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25);
            background: rgba(15, 23, 42, 0.95);
        }

        .admin-input-group.has-error {
            border-color: #ef4444;
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.2);
        }

        .admin-input-group .input-group-text {
            background: transparent;
            border: none;
            color: #94a3b8;
            padding-left: 1rem;
            padding-right: 0.75rem;
            font-size: 1.1rem;
            transition: color 0.2s ease;
        }

        .admin-input-group:focus-within .input-group-text {
            color: #60a5fa;
        }

        .admin-input-group .form-control {
            background: transparent;
            border: none;
            color: #ffffff;
            padding: 0.8rem 0.9rem;
            font-size: 0.95rem;
            box-shadow: none !important;
        }

        .admin-input-group .form-control::placeholder {
            color: #64748b;
        }

        .admin-input-group .btn-toggle-pwd {
            background: transparent;
            border: none;
            color: #94a3b8;
            padding: 0 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.2s ease;
            cursor: pointer;
        }

        .admin-input-group .btn-toggle-pwd:hover {
            color: #ffffff;
        }

        .btn-admin-submit {
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            border: 1px solid rgba(255, 255, 255, 0.15);
            color: #ffffff;
            border-radius: 12px;
            padding: 0.85rem 1.25rem;
            font-weight: 600;
            font-size: 0.98rem;
            letter-spacing: 0.02em;
            transition: all 0.25s ease;
            box-shadow: 0 10px 24px rgba(37, 99, 235, 0.35);
        }

        .btn-admin-submit:hover:not(:disabled) {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: #ffffff;
            transform: translateY(-1px);
            box-shadow: 0 14px 28px rgba(37, 99, 235, 0.45);
        }

        .btn-admin-submit:active:not(:disabled) {
            transform: translateY(0);
        }

        .btn-admin-submit:disabled {
            opacity: 0.75;
            cursor: not-allowed;
        }

        .form-check-input {
            background-color: rgba(15, 23, 42, 0.8);
            border-color: rgba(255, 255, 255, 0.25);
            cursor: pointer;
        }

        .form-check-input:checked {
            background-color: #2563eb;
            border-color: #2563eb;
        }

        .form-check-input:focus {
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25);
            border-color: #3b82f6;
        }

        .hover-glow {
            transition: all 0.2s ease;
        }

        .hover-glow:hover {
            color: #93c5fd !important;
            text-shadow: 0 0 12px rgba(147, 197, 253, 0.5);
        }

        .custom-alert {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #fca5a5;
            border-radius: 12px;
            padding: 0.75rem 1rem;
            font-size: 0.88rem;
        }

        .custom-alert-success {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.35);
            color: #6ee7b7;
            border-radius: 12px;
            padding: 0.75rem 1rem;
            font-size: 0.88rem;
        }
    </style>
</head>
<body>
    <div class="ambient-glow ambient-glow-1"></div>
    <div class="ambient-glow ambient-glow-2"></div>

    <div class="admin-card">
        <!-- Brand & Header -->
        <div class="text-center mb-4">
            <div class="mb-3 d-flex justify-content-center">
                <img 
                    src="{{ asset('icon/logo.png') }}" 
                    alt="AIRUNOVIN" 
                    class="brand-logo-img"
                    onerror="this.onerror=null; this.src='{{ asset('img/logo.png') }}';"
                >
            </div>
            <h1 class="h4 fw-bold mb-1 text-white tracking-wide">{{ __('Portal Administrator') }}</h1>
            <p class="text-secondary small mb-2">AIRUNOVIN Management System</p>
            <div class="d-inline-block">
                <span class="security-badge">
                    <i class="bi bi-shield-lock-fill"></i> Area Terbatas & Keamanan Tinggi
                </span>
            </div>
        </div>

        <!-- Alert Error Flash (contoh: akses ditolak dari middleware) -->
        @if (session('error'))
            <div class="custom-alert d-flex align-items-start gap-2 mb-3" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-6 flex-shrink-0 mt-1"></i>
                <div class="flex-grow-1">{{ session('error') }}</div>
                <button type="button" class="btn-close btn-close-white ms-auto p-1" style="font-size: 0.7rem;" onclick="this.parentElement.remove();"></button>
            </div>
        @endif

        <!-- Alert Success Flash -->
        @if (session('success'))
            <div class="custom-alert-success d-flex align-items-start gap-2 mb-3" role="alert">
                <i class="bi bi-check-circle-fill fs-6 flex-shrink-0 mt-1"></i>
                <div class="flex-grow-1">{{ session('success') }}</div>
                <button type="button" class="btn-close btn-close-white ms-auto p-1" style="font-size: 0.7rem;" onclick="this.parentElement.remove();"></button>
            </div>
        @endif

        <!-- Form Login Admin -->
        <form method="POST" action="{{ route('admin.login.proses') }}" id="formAdminLogin">
            @csrf

            <!-- Input Login (Email atau Username) -->
            <div class="mb-3">
                <label for="loginInput" class="form-label text-light small fw-semibold d-flex justify-content-between">
                    <span>{{ __('Email atau Username Admin') }}</span>
                    <span class="text-secondary" style="font-size: 0.75rem;">Wajib diisi</span>
                </label>
                <div class="input-group admin-input-group @error('login') has-error @enderror">
                    <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
                    <input
                        type="text"
                        class="form-control"
                        id="loginInput"
                        name="login"
                        value="{{ old('login') }}"
                        placeholder="admin@airunovin.com atau admin"
                        required
                        autofocus
                        autocomplete="username"
                    >
                </div>
                @error('login')
                    <div class="text-danger small mt-1 d-flex align-items-center gap-1">
                        <i class="bi bi-exclamation-circle-fill" style="font-size: 0.8rem;"></i>
                        <span>{{ $message }}</span>
                    </div>
                @enderror
            </div>

            <!-- Input Password -->
            <div class="mb-3">
                <label for="passwordInput" class="form-label text-light small fw-semibold d-flex justify-content-between">
                    <span>{{ __('Kata Sandi') }}</span>
                    <span class="text-secondary" style="font-size: 0.75rem;">Wajib diisi</span>
                </label>
                <div class="input-group admin-input-group @error('password') has-error @enderror">
                    <span class="input-group-text"><i class="bi bi-key"></i></span>
                    <input
                        type="password"
                        class="form-control"
                        id="passwordInput"
                        name="password"
                        placeholder="••••••••••••"
                        required
                        autocomplete="current-password"
                    >
                    <button
                        class="btn-toggle-pwd"
                        type="button"
                        id="togglePasswordBtn"
                        title="Tampilkan / Sembunyikan Password"
                        aria-label="Tampilkan atau sembunyikan kata sandi"
                    >
                        <i class="bi bi-eye" id="toggleIcon"></i>
                    </button>
                </div>
                @error('password')
                    <div class="text-danger small mt-1 d-flex align-items-center gap-1">
                        <i class="bi bi-exclamation-circle-fill" style="font-size: 0.8rem;"></i>
                        <span>{{ $message }}</span>
                    </div>
                @enderror
            </div>

            <!-- Remember Me & Forgot Password -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div class="form-check m-0">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        id="rememberAdmin"
                        name="remember"
                        {{ old('remember') ? 'checked' : '' }}
                    >
                    <label class="form-check-label text-secondary small user-select-none" for="rememberAdmin" style="cursor: pointer;">
                        {{ __('Ingat Sesi Ini') }}
                    </label>
                </div>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-info small text-decoration-none hover-glow">
                        {{ __('Lupa kata sandi?') }}
                    </a>
                @endif
            </div>

            <!-- Submit Button -->
            <div class="d-grid mb-3">
                <button type="submit" id="btnAdminSubmit" class="btn btn-admin-submit d-flex align-items-center justify-content-center gap-2">
                    <i class="bi bi-box-arrow-in-right fs-5"></i>
                    <span id="btnText">{{ __('Masuk ke Panel Admin') }}</span>
                </button>
            </div>
        </form>

        <!-- Security Footer & Navigation -->
        <div class="pt-3 border-top border-secondary border-opacity-25 text-center">
            <div class="d-flex align-items-center justify-content-between mb-2 px-1">
                <div class="d-flex align-items-center gap-1 text-secondary" style="font-size: 0.75rem;">
                    <i class="bi bi-shield-check text-success"></i>
                    <span>Enkripsi Sesi Aman (TLS)</span>
                </div>
                <div class="d-flex align-items-center gap-2" style="font-size: 0.8rem;">
                    <i class="bi bi-translate text-primary"></i>
                    <a href="{{ route('language.switch', ['locale' => 'id']) }}" class="text-decoration-none d-inline-flex align-items-center {{ app()->getLocale() === 'id' ? 'fw-bold text-white text-decoration-underline' : 'text-secondary hover-glow' }}"><x-flag-id /> ID</a>
                    <span class="text-secondary opacity-50">&bull;</span>
                    <a href="{{ route('language.switch', ['locale' => 'en']) }}" class="text-decoration-none d-inline-flex align-items-center {{ app()->getLocale() === 'en' ? 'fw-bold text-white text-decoration-underline' : 'text-secondary hover-glow' }}"><x-flag-en /> EN</a>
                </div>
            </div>
            <div>
                <a href="{{ route('home') }}" class="text-secondary small text-decoration-none d-inline-flex align-items-center gap-1 hover-glow">
                    <i class="bi bi-arrow-left"></i> {{ __('Kembali ke Website Utama') }}
                </a>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/bootstrap.bundle.min.js') }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // 1. Toggle visibility password
            const toggleBtn = document.getElementById('togglePasswordBtn');
            const passInput = document.getElementById('passwordInput');
            const toggleIcon = document.getElementById('toggleIcon');

            if (toggleBtn && passInput && toggleIcon) {
                toggleBtn.addEventListener('click', function () {
                    const isPassword = passInput.type === 'password';
                    passInput.type = isPassword ? 'text' : 'password';
                    toggleIcon.classList.toggle('bi-eye', !isPassword);
                    toggleIcon.classList.toggle('bi-eye-slash', isPassword);
                    toggleBtn.setAttribute('title', isPassword ? 'Sembunyikan Password' : 'Tampilkan Password');
                });
            }

            // 2. Cegah double click & tampilkan status loading saat autentikasi
            const loginForm = document.getElementById('formAdminLogin');
            const submitBtn = document.getElementById('btnAdminSubmit');
            const btnText = document.getElementById('btnText');

            if (loginForm && submitBtn && btnText) {
                loginForm.addEventListener('submit', function (e) {
                    if (!loginForm.checkValidity()) {
                        return;
                    }

                    if (loginForm.dataset.submitting === 'true') {
                        e.preventDefault();
                        return false;
                    }

                    loginForm.dataset.submitting = 'true';
                    submitBtn.disabled = true;
                    submitBtn.classList.add('disabled');
                    btnText.innerHTML = 'Memverifikasi Kredensial...';
                    
                    const spinner = document.createElement('span');
                    spinner.className = 'spinner-border spinner-border-sm me-1';
                    spinner.setAttribute('role', 'status');
                    spinner.setAttribute('aria-hidden', 'true');
                    
                    const icon = submitBtn.querySelector('i');
                    if (icon) {
                        icon.replaceWith(spinner);
                    }
                });
            }

            // 3. Reset tombol saat navigasi kembali (bfcache)
            window.addEventListener('pageshow', function () {
                if (loginForm && submitBtn && btnText) {
                    delete loginForm.dataset.submitting;
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('disabled');
                    btnText.textContent = '{{ __('Masuk ke Panel Admin') }}';
                    const spinner = submitBtn.querySelector('.spinner-border');
                    if (spinner) {
                        const icon = document.createElement('i');
                        icon.className = 'bi bi-box-arrow-in-right fs-5';
                        spinner.replaceWith(icon);
                    }
                }
            });
        });
    </script>
</body>
</html>
