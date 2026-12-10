@php
    $gradientId = 'logo-gradient-' . uniqid();
@endphp

<svg {{ $attributes->merge(['class' => 'shrink-0']) }} viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="{{ config('app.name', 'Inventory Monitor') }}">
    <defs>
        <linearGradient id="{{ $gradientId }}" x1="4" y1="2" x2="44" y2="46" gradientUnits="userSpaceOnUse">
            <stop stop-color="#7C70FF" />
            <stop offset="1" stop-color="#3C2DE0" />
        </linearGradient>
    </defs>
    <rect width="48" height="48" rx="14" fill="url(#{{ $gradientId }})" />
    <circle cx="24" cy="13.5" r="2.25" fill="#fff" />
    <rect x="23" y="14.5" width="2" height="3.5" rx="1" fill="#fff" />
    <path d="M11.5 31a12.5 12.5 0 0 1 25 0z" fill="#fff" />
    <path d="M16.5 27.5a7.5 7.5 0 0 1 5-5.6" stroke="#7C70FF" stroke-width="1.75" stroke-linecap="round" />
    <rect x="9" y="32.5" width="30" height="3.5" rx="1.75" fill="#fff" />
    <rect x="14" y="38.5" width="20" height="2" rx="1" fill="#fff" fill-opacity=".55" />
</svg>
