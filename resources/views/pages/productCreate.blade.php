@extends('layout/dashboard')

@section('title', isset($product) ? __('Edit Produk') : __('Tambah Produk'))

@push('styles')
<style>
    .category-radio:checked + label.btn-outline-primary,
    .btn-check:checked + .btn-outline-primary {
        background-color: var(--deep-red, #8B1E1E) !important;
        border-color: var(--deep-red, #8B1E1E) !important;
        color: #ffffff !important;
    }

    .btn-group .btn-outline-primary {
        cursor: pointer;
        transition: background-color 0.15s ease-in-out, border-color 0.15s ease-in-out, color 0.15s ease-in-out;
    }

    .btn-group .btn-outline-primary:hover {
        background-color: var(--deep-red, #8B1E1E) !important;
        border-color: var(--deep-red, #8B1E1E) !important;
        color: #ffffff !important;
    }
</style>
@endpush

@section('content')
<div class="container text-start pt-3 pb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <p class="text-uppercase text-primary fw-semibold small mb-1">{{ __('Marketplace') }}</p>
            <h1 class="h2 fw-bold mb-1">{{ isset($product) ? __('Edit Produk') : __('Tambah Produk') }}</h1>
            <p class="text-muted mb-0">{{ __('Lengkapi informasi produk agar tampil di marketplace.') }}</p>
        </div>
        <a href="{{ route('dashboardMarketplace') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>{{ __('Kembali') }}
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <strong>{{ __('Periksa kembali data produk.') }}</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ isset($product) ? route('product.update', $product) : route('product.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @if(isset($product)) @method('PUT') @endif
        <div class="row g-4">
            <div class="col-12 col-xl-8">
                <section class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-1">{{ __('Informasi produk') }}</h2>
                        <p class="text-muted small mb-4">{{ __('Data utama yang akan dilihat calon pembeli.') }}</p>

                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label fw-semibold" for="nama">{{ __('Nama produk') }}</label>
                                <input type="text" class="form-control @error('nama') is-invalid @enderror" id="nama" name="nama" value="{{ old('nama', $product->nama ?? '') }}" placeholder="{{ __('Contoh: M4 Custom AEG') }}" required>
                                @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                @php $userMarketplace = $marketplace ?? $marketplaces->first(); @endphp
                                <label class="form-label fw-semibold" for="marketplace_display">{{ __('Marketplace') }}</label>
                                @if($userMarketplace)
                                    <input type="hidden" name="id_marketplace" value="{{ $userMarketplace->id }}">
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-shop text-primary"></i></span>
                                        <input type="text" class="form-control bg-light fw-semibold" id="marketplace_display" value="{{ $userMarketplace->nama }}" readonly>
                                    </div>
                                    <div class="form-text">{{ __('Produk otomatis ditambahkan ke toko marketplace milik akun Anda.') }}</div>
                                @else
                                    <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center gap-2 mb-0 py-2">
                                        <span class="small"><i class="bi bi-exclamation-triangle me-1"></i>{{ __('Buat marketplace terlebih dahulu sebelum menambahkan produk.') }}</span>
                                        <a href="{{ route('dashboardMarketplace') }}" class="btn btn-sm btn-primary">{{ __('Buat Marketplace') }}</a>
                                    </div>
                                @endif
                                @error('id_marketplace')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="harga">{{ __('Harga') }}</label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" class="form-control @error('harga') is-invalid @enderror" id="harga" name="harga" value="{{ old('harga', $product->harga ?? '') }}" min="0" placeholder="2850000" required>
                                </div>
                                @error('harga')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="stok">{{ __('Stok') }}</label>
                                <input type="number" class="form-control @error('stok') is-invalid @enderror" id="stok" name="stok" value="{{ old('stok', $product->stok ?? 1) }}" min="0" required>
                                @error('stok')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="merk">{{ __('Merek') }} <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('merk') is-invalid @enderror" id="merk" name="merk" value="{{ old('merk', $product->merk ?? '') }}" placeholder="{{ __('Contoh: Tokyo Marui, Specna Arms, RCW') }}" required>
                                <div class="form-text">{{ __('Merek produk (wajib diisi).') }}</div>
                                @error('merk')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="kondisi">{{ __('Kondisi') }} <span class="text-danger">*</span></label>
                                <select class="form-select @error('kondisi') is-invalid @enderror" id="kondisi" name="kondisi" required>
                                    <option value="">{{ __('Pilih kondisi') }}</option>
                                    @foreach (['Baru', 'Sangat baik', 'Baik', 'Bekas'] as $kondisi)
                                        <option value="{{ $kondisi }}" @selected(old('kondisi', $product->kondisi ?? '') === $kondisi)>{{ __($kondisi) }}</option>
                                    @endforeach
                                </select>
                                @error('kondisi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            @php
                                $selectedCategory = old('kategori_pilihan');
                                if (!$selectedCategory) {
                                    if (!empty(old('unit', $product->unit ?? ''))) {
                                        $selectedCategory = 'unit';
                                    } elseif (!empty(old('sparepart', $product->sparepart ?? ''))) {
                                        $selectedCategory = 'sparepart';
                                    } elseif (!empty(old('aksesoris', $product->aksesoris ?? ''))) {
                                        $selectedCategory = 'aksesoris';
                                    }
                                }
                            @endphp

                            {{-- Pilihan salah satu dari Unit, Sparepart, atau Aksesoris --}}
                            <div class="col-12">
                                <label class="form-label fw-semibold d-block">{{ __('Pilih Kategori Spesifikasi (Pilih salah satu)') }}</label>
                                <div class="btn-group w-100" role="group" aria-label="{{ __('Pilih Kategori Produk') }}">
                                    <input type="radio" class="btn-check category-radio" name="kategori_pilihan" id="kat_unit" value="unit" autocomplete="off" @checked($selectedCategory === 'unit')>
                                    <label class="btn btn-outline-primary py-2" for="kat_unit">
                                        <i class="bi bi-crosshair me-1"></i> {{ __('Unit') }}
                                    </label>

                                    <input type="radio" class="btn-check category-radio" name="kategori_pilihan" id="kat_sparepart" value="sparepart" autocomplete="off" @checked($selectedCategory === 'sparepart')>
                                    <label class="btn btn-outline-primary py-2" for="kat_sparepart">
                                        <i class="bi bi-gear me-1"></i> {{ __('Sparepart') }}
                                    </label>

                                    <input type="radio" class="btn-check category-radio" name="kategori_pilihan" id="kat_aksesoris" value="aksesoris" autocomplete="off" @checked($selectedCategory === 'aksesoris')>
                                    <label class="btn btn-outline-primary py-2" for="kat_aksesoris">
                                        <i class="bi bi-shield-check me-1"></i> {{ __('Aksesoris') }}
                                    </label>
                                </div>
                                <div class="form-text">{{ __('Pilih salah satu kategori di atas sebelum mengisi rincian teks di bawah (opsional).') }}</div>
                            </div>

                            {{-- Input Teks Berdasarkan Kategori yang Dipilih --}}
                            <div class="col-12" id="categoryInputWrapper">
                                <div id="noCategoryAlert" class="alert alert-light border text-muted small mb-0 py-2 {{ $selectedCategory ? 'd-none' : '' }}">
                                    <i class="bi bi-info-circle me-1"></i> {{ __('Silakan pilih salah satu kategori di atas untuk memunculkan form isi teks rincian produk.') }}
                                </div>

                                <div id="container_unit" class="category-field {{ $selectedCategory === 'unit' ? '' : 'd-none' }}">
                                    <label class="form-label fw-semibold" for="unit">{{ __('Rincian Tipe Unit') }}</label>
                                    <select class="form-select @error('unit') is-invalid @enderror" id="unit" name="unit" {{ $selectedCategory === 'unit' ? '' : 'disabled' }}>
                                        <option value="">{{ __('Pilih Tipe Unit') }}</option>
                                        <option value="rifle" @selected(old('unit', $product->unit ?? '') === 'rifle')>Rifle</option>
                                        <option value="shootgun" @selected(old('unit', $product->unit ?? '') === 'shootgun')>Shootgun</option>
                                        <option value="macinegun" @selected(old('unit', $product->unit ?? '') === 'macinegun')>Macinegun</option>
                                        <option value="sniper" @selected(old('unit', $product->unit ?? '') === 'sniper')>Sniper</option>
                                        <option value="handgun" @selected(old('unit', $product->unit ?? '') === 'handgun')>Handgun</option>
                                    </select>
                                    <div class="form-text">{{ __('Pilih tipe unit airsoft (Rifle, Shootgun, Macinegun, Sniper, Handgun).') }}</div>
                                    @error('unit')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div id="container_sparepart" class="category-field {{ $selectedCategory === 'sparepart' ? '' : 'd-none' }}">
                                    <label class="form-label fw-semibold" for="sparepart">{{ __('Rincian Sparepart') }}</label>
                                    <input type="text" class="form-control @error('sparepart') is-invalid @enderror" id="sparepart" name="sparepart" value="{{ old('sparepart', $product->sparepart ?? '') }}" placeholder="{{ __('Contoh: Inbar 6.02mm, Hop Up Chamber, Spring M120') }}" {{ $selectedCategory === 'sparepart' ? '' : 'disabled' }}>
                                    <div class="form-text">{{ __('Tuliskan komponen atau suku cadang upgrade.') }}</div>
                                    @error('sparepart')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>

                                <div id="container_aksesoris" class="category-field {{ $selectedCategory === 'aksesoris' ? '' : 'd-none' }}">
                                    <label class="form-label fw-semibold" for="aksesoris">{{ __('Rincian Aksesoris') }}</label>
                                    <input type="text" class="form-control @error('aksesoris') is-invalid @enderror" id="aksesoris" name="aksesoris" value="{{ old('aksesoris', $product->aksesoris ?? '') }}" placeholder="{{ __('Contoh: Scope ACOG, Red Dot, Silencer Tracer, Grip') }}" {{ $selectedCategory === 'aksesoris' ? '' : 'disabled' }}>
                                    <div class="form-text">{{ __('Tuliskan jenis aksesoris atau perlengkapan taktis pendukung.') }}</div>
                                    @error('aksesoris')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="lokasi_seller">{{ __('Lokasi Penjual') }}</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-geo-alt-fill text-danger"></i></span>
                                    <input type="text" class="form-control bg-light" id="lokasi_seller" value="{{ Auth::user()->kota?->kota ?? Auth::user()->city ?? __('Mengikuti alamat profil akun') }}" readonly>
                                </div>
                                <div class="form-text">{{ __('Lokasi produk diambil otomatis dari profil akun Anda.') }}</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label fw-semibold" for="deskripsi">{{ __('Deskripsi produk') }}</label>
                                <textarea class="form-control @error('deskripsi') is-invalid @enderror" id="deskripsi" name="deskripsi" rows="5" maxlength="1000" placeholder="{{ __('Jelaskan kondisi, fitur, dan kelengkapan produk.') }}">{{ old('deskripsi', $product->deskripsi ?? '') }}</textarea>
                                <div class="form-text text-end"><span id="deskripsiCounter">{{ strlen(old('deskripsi', $product->deskripsi ?? '')) }}</span>/1000 {{ __('karakter') }}</div>
                                @error('deskripsi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <div class="card bg-light border p-3">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="bi bi-credit-card-2-front text-primary fs-5"></i>
                                            <span class="fw-semibold text-dark">{{ __('Metode Pembayaran Mengikuti Marketplace') }}</span>
                                        </div>
                                        <a href="{{ route('dashboardMarketplace') }}" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size: 0.8rem;" target="_blank">
                                            <i class="bi bi-gear me-1"></i> {{ __('Atur di Dashboard') }}
                                        </a>
                                    </div>
                                    <p class="text-muted small mb-2">
                                        {{ __('Produk ini akan secara otomatis hanya bisa dibayar dengan metode pembayaran yang aktif di toko marketplace Anda:') }}
                                    </p>
                                    <div class="d-flex flex-wrap gap-1">
                                        @php
                                            $activeStorePm = Auth::user()->marketplace?->payment_methods ?? ['Transfer Bank', 'QRIS', 'COD'];
                                        @endphp
                                        @foreach ($activeStorePm as $pmBadge)
                                            <span class="badge bg-white text-dark border px-2 py-1 small">
                                                <i class="bi bi-check-circle-fill text-success me-1"></i>{{ __($pmBadge) }}
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <div class="col-12 col-xl-4">
                <section class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h2 class="h5 fw-bold mb-1">{{ __('Foto produk') }}</h2>
                        <p class="text-muted small mb-3">{{ __('Saran ukuran gambar: 800 x 800 px (rasio 1:1). Format JPG, PNG, atau WEBP, maksimal 2 MB.') }}</p>
                        <div class="product-image-frame rounded border mb-3">
                            <img id="productPreview" src="{{ isset($product) && $product->gambar ? asset('storage/' . $product->gambar) : asset('img/balnkLogo.png') }}" alt="{{ __('Pratinjau produk') }}" class="img-fluid" style="object-fit: contain;">
                        </div>
                        <div class="d-grid">
                            <button type="button" class="btn btn-outline-primary" id="uploadBtn">{{ __('Upload File') }}</button>
                            <input type="file" class="d-none @error('gambar') is-invalid @enderror" id="gambar" name="gambar" accept="image/jpeg,image/png,image/webp">
                        </div>
                        @error('gambar')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="d-grid gap-2 mt-4">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1" aria-hidden="true"></i>{{ isset($product) ? __('Simpan Perubahan') : __('Tambah produk') }}</button>
                            <a href="{{ route('dashboardMarketplace') }}" class="btn btn-outline-secondary">{{ __('Batal') }}</a>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    const productImageInput = document.getElementById('gambar');
    const uploadButton = document.getElementById('uploadBtn');
    const productPreview = document.getElementById('productPreview');
    const descriptionInput = document.getElementById('deskripsi');
    const descriptionCounter = document.getElementById('deskripsiCounter');

    uploadButton.addEventListener('click', function () {
        productImageInput.click();
    });

    productImageInput.addEventListener('change', function () {
        const [file] = this.files;
        if (file) {
            productPreview.src = URL.createObjectURL(file);
        }
    });

    descriptionInput.addEventListener('input', function () {
        descriptionCounter.textContent = this.value.length;
    });

    // Logika pemilihan salah satu kategori (Unit, Sparepart, Aksesoris) sebelum isi teks
    const categoryRadios = document.querySelectorAll('.category-radio');
    const noCatAlert = document.getElementById('noCategoryAlert');
    const containerUnit = document.getElementById('container_unit');
    const containerSparepart = document.getElementById('container_sparepart');
    const containerAksesoris = document.getElementById('container_aksesoris');
    const inputUnit = document.getElementById('unit');
    const inputSparepart = document.getElementById('sparepart');
    const inputAksesoris = document.getElementById('aksesoris');

    function updateCategoryFields(selected) {
        if (!selected) {
            if (noCatAlert) noCatAlert.classList.remove('d-none');
            containerUnit?.classList.add('d-none');
            containerSparepart?.classList.add('d-none');
            containerAksesoris?.classList.add('d-none');
            if (inputUnit) inputUnit.disabled = true;
            if (inputSparepart) inputSparepart.disabled = true;
            if (inputAksesoris) inputAksesoris.disabled = true;
            return;
        }

        if (noCatAlert) noCatAlert.classList.add('d-none');

        const isUnit = selected === 'unit';
        containerUnit?.classList.toggle('d-none', !isUnit);
        if (inputUnit) {
            inputUnit.disabled = !isUnit;
            if (isUnit) inputUnit.focus();
        }

        const isPart = selected === 'sparepart';
        containerSparepart?.classList.toggle('d-none', !isPart);
        if (inputSparepart) {
            inputSparepart.disabled = !isPart;
            if (isPart) inputSparepart.focus();
        }

        const isAcc = selected === 'aksesoris';
        containerAksesoris?.classList.toggle('d-none', !isAcc);
        if (inputAksesoris) {
            inputAksesoris.disabled = !isAcc;
            if (isAcc) inputAksesoris.focus();
        }
    }

    categoryRadios.forEach(radio => {
        radio.addEventListener('change', function () {
            if (this.checked) {
                updateCategoryFields(this.value);
            }
        });
    });
</script>
@endpush
