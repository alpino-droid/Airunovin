@props(['class' => 'rounded-1 border border-secondary border-opacity-25 shadow-xs d-inline-block align-middle me-1'])

<svg {{ ($attributes ?? new \Illuminate\View\ComponentAttributeBag())->merge(['class' => $class]) }} width="16" height="11" viewBox="0 0 640 480" aria-hidden="true" style="vertical-align: -1px;">
    <path fill="#ce1126" d="M0 0h640v240H0z"/>
    <path fill="#ffffff" d="M0 240h640v240H0z"/>
</svg>
