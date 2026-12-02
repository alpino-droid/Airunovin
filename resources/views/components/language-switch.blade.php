@props([
    'size' => 'sm',
    'class' => '',
])

<div class="btn-group btn-group-{{ $size }} {{ $class }}" role="group" aria-label="{{ __('Bahasa / Language') }}">
    <a href="{{ route('language.switch', ['locale' => 'id']) }}" 
       class="btn btn-{{ $size }} {{ app()->getLocale() === 'id' ? 'btn-primary active fw-bold text-white' : 'btn-outline-secondary' }}"
       title="{{ __('Pilih Bahasa Indonesia') }}">
       <x-flag-id /> ID
    </a>
    <a href="{{ route('language.switch', ['locale' => 'en']) }}" 
       class="btn btn-{{ $size }} {{ app()->getLocale() === 'en' ? 'btn-primary active fw-bold text-white' : 'btn-outline-secondary' }}"
       title="{{ __('Select English Language') }}">
       <x-flag-en /> EN
    </a>
</div>
