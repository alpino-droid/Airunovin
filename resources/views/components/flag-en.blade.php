@props(['class' => 'rounded-1 border border-secondary border-opacity-25 shadow-xs d-inline-block align-middle me-1'])

<svg {{ ($attributes ?? new \Illuminate\View\ComponentAttributeBag())->merge(['class' => $class]) }} width="16" height="11" viewBox="0 0 640 480" aria-hidden="true" style="vertical-align: -1px;">
    <path fill="#012169" d="M0 0h640v480H0z"/>
    <path fill="#fff" d="m75 0 244 181L562 0h78v62L402 241l238 178v61h-80L320 301 81 480H0v-60l239-179L0 64V0h75z"/>
    <path fill="#c8102e" d="m424 288 216 161v31h-40L380 318zm176-288L380 162v-32L560 0h40zm-380 0 220 165v33L220 33H180zM0 448l220-165v33L40 480H0z"/>
    <path fill="#fff" d="M240 0h160v480H240zM0 160h640v160H0z"/>
    <path fill="#c8102e" d="M267 0h106v480H267zM0 187h640v106H0z"/>
</svg>
