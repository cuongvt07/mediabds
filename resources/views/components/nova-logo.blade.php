@props(['size' => 64])
@php($uid = 'nl' . substr(md5(uniqid('', true)), 0, 8))
<svg viewBox="0 0 120 120" width="{{ $size }}" height="{{ $size }}" role="img" aria-label="NOVA Living" {{ $attributes->merge(['class' => 'shrink-0']) }}>
    <defs>
        <linearGradient id="{{ $uid }}g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#F3D77A"/><stop offset=".5" stop-color="#C9A227"/><stop offset="1" stop-color="#8E6F12"/></linearGradient>
        <radialGradient id="{{ $uid }}n" cx=".5" cy=".35" r=".8"><stop offset="0" stop-color="#1f7a4f"/><stop offset="1" stop-color="#0b3a29"/></radialGradient>
    </defs>
    <circle cx="60" cy="60" r="57" fill="url(#{{ $uid }}g)"/>
    <circle cx="60" cy="60" r="51" fill="url(#{{ $uid }}n)"/>
    <path d="M32 50 60 28l28 22" fill="none" stroke="url(#{{ $uid }}g)" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
    <path d="M44 46h5v5h-5zM51 46h5v5h-5z" fill="#F3D77A" opacity=".9"/>
    <path d="M82 52c-6 1-11 5-12 11 6-1 11-5 12-11z" fill="#7BC96F"/>
    <text x="60" y="76" text-anchor="middle" font-family="'Be Vietnam Pro',sans-serif" font-weight="800" font-size="21" fill="#fff" letter-spacing="1">NOVA</text>
    <text x="60" y="91" text-anchor="middle" font-family="'Be Vietnam Pro',sans-serif" font-weight="700" font-size="11" fill="#F3D77A" letter-spacing="2">LIVING</text>
</svg>
