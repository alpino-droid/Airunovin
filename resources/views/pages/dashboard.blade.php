@extends('layout/dashboard')

@section('title', 'Dashboard - Laravel Blade')

@push('styles')
<style>
   /* Stabilisasi Modal agar tidak bergetar / flickering saat cursor mendekat */
   .modal-dialog {
      -webkit-transform: translateZ(0);
      transform: translateZ(0);
      backface-visibility: hidden;
      perspective: 1000px;
   }
   .modal-content {
      backface-visibility: hidden;
   }
</style>
@endpush

@section('content')
<div class="container text-start pt-3">
   <div class="mt-5 bg-light row">
      <div class="col-4">
         <div class="mt-3">
            {{-- TAMPILKAN FOTO PROFIL DARI DATABASE --}}
            <img src="{{ $user->profile_picture_url }}" 
                 class="img-thumbnail" 
                 alt="Profile Picture"
                 id="profileImage"
                 style="width: 100%; height: auto; object-fit: cover; border-radius: 8px;"
                 onerror="this.src='{{ asset('img/blankPhotoProfile.png') }}'">
         </div>
         
         <div class="mb-3 mt-4 d-grid gap-2">
            <button class="btn btn-outline-primary" id="uploadBtn">{{ __('Upload File') }}</button>
            <input type="file" id="fileInput" class="d-none" accept=".jpg,.jpeg,.png,.gif,image/jpeg,image/png,image/gif">
            <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalChangePassword">
               <i class="bi bi-shield-lock me-1"></i> {{ __('Ganti Password') }}
            </button>
         </div>

         
      </div>

      <div class="col-8">
         <div class="mt-3">
            @if(session('success'))
               <div class="alert alert-success alert-dismissible fade show" role="alert">
                  <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
               </div>
            @elseif(session('status') === 'password-updated')
               <div class="alert alert-success alert-dismissible fade show" role="alert">
                  <i class="bi bi-check-circle-fill me-1"></i> {{ __('Password berhasil diperbarui!') }}
                  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
               </div>
            @endif
            <form id="profileForm" class="row g-3" method="POST" action="{{ route('profil.update') }}" enctype="multipart/form-data">
               @csrf
               @method('PUT')

               {{-- Hidden input untuk upload file --}}
               <input type="file" 
                      id="profile_picture" 
                      name="profile_picture" 
                      class="d-none" 
                      accept=".jpg,.jpeg,.png,.gif,image/jpeg,image/png,image/gif">
               @error('profile_picture')
                  <div class="col-12">
                     <div class="alert alert-danger mb-0">{{ $message }}</div>
                  </div>
               @enderror

               <div class="col-md-6">
                  <label for="username" class="form-label">{{ __('Username') }}</label>
                  <input type="text" 
                         class="form-control @error('username') is-invalid @enderror" 
                         id="username" 
                         name="username" 
                         value="{{ old('username', $user->username) }}">
                  @error('username')
                      <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
               </div>



               <div class="col-md-6">
                  <label for="email" class="form-label">{{ __('Email Address') }}</label>
                  <input type="email" 
                         class="form-control @error('email') is-invalid @enderror" 
                         id="email" 
                         name="email" 
                         value="{{ old('email', $user->email) }}">
                  @error('email')
                      <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
               </div>

               <div class="col-md-6">
                  <label for="phone" class="form-label">{{ __('WhatsApp Number') }}</label>
                  <input type="text" 
                         class="form-control @error('phone') is-invalid @enderror" 
                         id="phone" 
                         name="phone" 
                         value="{{ old('phone', $user->phone) }}" 
                         placeholder="{{ __('Masukkan nomor whatsapp') }}">
                  @error('phone')
                      <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
               </div>

               <div class="col-md-6">
                  <label for="id_provinsi" class="form-label">{{ __('Province') }}</label>
                  <select id="id_provinsi" name="id_provinsi" class="form-select @error('id_provinsi') is-invalid @enderror">
                     <option value="">{{ __('Pilih Provinsi...') }}</option>
                     @foreach($provinsi ?? [] as $prov)
                        <option value="{{ $prov->id }}" {{ (string) old('id_provinsi', $user->id_provinsi) === (string) $prov->id || old('id_provinsi', $user->id_provinsi) === $prov->provinsi || old('province', $user->province) === $prov->provinsi ? 'selected' : '' }}>
                           {{ $prov->provinsi }}
                        </option>
                     @endforeach
                  </select>
                  @error('id_provinsi')
                      <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
               </div>

               <div class="col-md-6">
                  <label for="city" class="form-label">{{ __('City') }}</label>
                  <select id="city" name="id_kota" class="form-select @error('id_kota') @error('city') is-invalid @enderror @enderror">
                     <option value="">{{ __('Pilih Kota...') }}</option>
                     @foreach($allKota ?? [] as $k)
                        <option value="{{ $k->id }}" data-provinsi="{{ $k->id_provinsi }}" {{ (string) old('id_kota', $user->id_kota) === (string) $k->id || old('city', $user->city) == $k->kota ? 'selected' : '' }}>
                           {{ $k->kota }}
                        </option>
                     @endforeach
                  </select>
                  @error('id_kota')
                      <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
                  @error('city')
                      <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
               </div>

               <div class="col-12">
                  <label for="alamat" class="form-label">{{ __('Alamat') }}</label>
                  <textarea class="form-control @error('alamat') is-invalid @enderror" 
                            id="alamat" 
                            name="alamat" 
                            rows="2" 
                            placeholder="{{ __('Masukkan alamat lengkap') }}">{{ old('alamat', $user->alamat) }}</textarea>
                  @error('alamat')
                      <div class="invalid-feedback">{{ $message }}</div>
                  @enderror
               </div>

               <div class="col-12 d-flex flex-wrap gap-2 align-items-center">
                  <button type="submit" class="btn btn-primary">{{ __('Save') }}</button>
                  <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalChangePassword">
                     <i class="bi bi-shield-lock me-1"></i> {{ __('Ganti Password') }}
                  </button>
               </div>
            </form>
         </div>
      </div>
   </div>
</div>

{{-- Modal Ganti Password --}}
<div class="modal fade" id="modalChangePassword" tabindex="-1" aria-labelledby="modalChangePasswordLabel" aria-hidden="true">
   <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content border-0 shadow">
         <div class="modal-header border-bottom pb-3">
            <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2" id="modalChangePasswordLabel">
               <i class="bi bi-shield-lock text-primary fs-4"></i>
               <span>{{ __('Ganti Password') }}</span>
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
         </div>
         <form method="POST" action="{{ route('password.update') }}">
            @csrf
            @method('PUT')
            <div class="modal-body p-4">
               <p class="text-muted small mb-3">
                  {{ __('Pastikan akun Anda menggunakan password yang panjang dan acak untuk menjaga keamanan.') }}
               </p>

               {{-- Password Saat Ini --}}
               <div class="mb-3">
                  <label for="current_password" class="form-label small fw-semibold">{{ __('Password Saat Ini') }}</label>
                  <div class="input-group">
                     <input type="password" 
                            name="current_password" 
                            id="current_password" 
                            class="form-control @if($errors->updatePassword->has('current_password')) is-invalid @endif" 
                            required 
                            autocomplete="current-password"
                            placeholder="Masukkan password saat ini">
                     <button class="btn btn-outline-secondary" type="button" onclick="togglePasswordVisibility('current_password', this)" tabindex="-1">
                        <i class="bi bi-eye"></i>
                     </button>
                  </div>
                  @if($errors->updatePassword->has('current_password'))
                     <div class="text-danger small mt-1">{{ $errors->updatePassword->first('current_password') }}</div>
                  @endif
               </div>

               {{-- Password Baru --}}
               <div class="mb-3">
                  <label for="password" class="form-label small fw-semibold">{{ __('Password Baru') }}</label>
                  <div class="input-group">
                     <input type="password" 
                            name="password" 
                            id="password" 
                            class="form-control @if($errors->updatePassword->has('password')) is-invalid @endif" 
                            required 
                            autocomplete="new-password"
                            placeholder="Minimal 8 karakter">
                     <button class="btn btn-outline-secondary" type="button" onclick="togglePasswordVisibility('password', this)" tabindex="-1">
                        <i class="bi bi-eye"></i>
                     </button>
                  </div>
                  @if($errors->updatePassword->has('password'))
                     <div class="text-danger small mt-1">{{ $errors->updatePassword->first('password') }}</div>
                  @endif
               </div>

               {{-- Konfirmasi Password Baru --}}
               <div class="mb-3">
                  <label for="password_confirmation" class="form-label small fw-semibold">{{ __('Konfirmasi Password Baru') }}</label>
                  <div class="input-group">
                     <input type="password" 
                            name="password_confirmation" 
                            id="password_confirmation" 
                            class="form-control @if($errors->updatePassword->has('password_confirmation')) is-invalid @endif" 
                            required 
                            autocomplete="new-password"
                            placeholder="Ulangi password baru">
                     <button class="btn btn-outline-secondary" type="button" onclick="togglePasswordVisibility('password_confirmation', this)" tabindex="-1">
                        <i class="bi bi-eye"></i>
                     </button>
                  </div>
                  @if($errors->updatePassword->has('password_confirmation'))
                     <div class="text-danger small mt-1">{{ $errors->updatePassword->first('password_confirmation') }}</div>
                  @endif
               </div>
            </div>
            <div class="modal-footer bg-light border-top py-2 px-4 d-flex justify-content-end gap-2">
               <button type="button" class="btn btn-secondary btn-sm px-3" data-bs-dismiss="modal">{{ __('Batal') }}</button>
               <button type="submit" class="btn btn-primary btn-sm px-3 fw-semibold">
                  <i class="bi bi-check2-circle me-1"></i> {{ __('Simpan Password') }}
               </button>
            </div>
         </form>
      </div>
   </div>
</div>
@if (session('success'))
    <script>
        alert('{{ session('success') }}');
    </script>
@endif

{{-- TAMPILKAN PESAN ERROR --}}
@if ($errors->any() && !$errors->updatePassword->any())
    <script>
        alert('{{ $errors->first() }}');
    </script>
@endif

<script>
   function togglePasswordVisibility(inputId, btn) {
      const input = document.getElementById(inputId);
      if (!input) return;
      const icon = btn.querySelector('i');
      if (input.type === 'password') {
         input.type = 'text';
         if (icon) {
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
         }
      } else {
         input.type = 'password';
         if (icon) {
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
         }
      }
   }

   @if ($errors->updatePassword->any())
   document.addEventListener('DOMContentLoaded', function () {
      const modalEl = document.getElementById('modalChangePassword');
      if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
         const modal = new bootstrap.Modal(modalEl);
         modal.show();
      }
   });
   @endif

   document.addEventListener('DOMContentLoaded', function () {
      const provSelect = document.getElementById('id_provinsi');
      const citySelect = document.getElementById('city');
      if (provSelect && citySelect) {
         const allCityOptions = Array.from(citySelect.querySelectorAll('option')).filter(opt => opt.value !== '');
         const initialKotaId = '{{ old('id_kota', $user->id_kota ?? '') }}';
         const initialCityName = '{{ old('city', $user->city ?? '') }}';

         function filterCities() {
            const provId = provSelect.value;
            const currentVal = citySelect.value;
            citySelect.innerHTML = '<option value="">{{ __('Pilih Kota...') }}</option>';
            allCityOptions.forEach(opt => {
               if (!provId || opt.dataset.provinsi === provId) {
                  const clone = opt.cloneNode(true);
                  if (clone.value === currentVal || (!currentVal && (clone.value === initialKotaId || clone.textContent.trim() === initialCityName))) {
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
   });
</script>

@endsection