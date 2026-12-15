@php
    $logoUrl = file_exists(public_path('images/logo-kemenag.webp'))
        ? asset('images/logo-kemenag.webp')
        : (file_exists(public_path('images/logo-kemenag.png'))
            ? asset('images/logo-kemenag.png')
            : (file_exists(public_path('images/logo-kemenag.svg'))
                ? asset('images/logo-kemenag.svg')
                : null));
@endphp
<div class="ptsp-brand-wrap" style="display:flex;align-items:center;gap:10px;line-height:1.15;">
    @if ($logoUrl)
        <img
            src="{{ $logoUrl }}"
            alt="Logo Kemenag"
            style="width:34px;height:34px;object-fit:contain;flex-shrink:0;"
        />
    @else
        <div style="width:34px;height:34px;border-radius:10px;background:#047857;color:#fbbf24;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:14px;flex-shrink:0;">
            P
        </div>
    @endif
    <div
        class="ptsp-brand-text"
        x-data="{ isDesktop: window.innerWidth >= 1024 }"
        x-on:resize.window="isDesktop = window.innerWidth >= 1024"
        x-show="!isDesktop || !$store.sidebar || $store.sidebar.isOpen"
        style="min-width:0;"
    >
        <span style="display:block;font-size:14px;font-weight:800;color:#0f172a;letter-spacing:-0.01em;white-space:nowrap;">Admin PTSP</span>
        <span style="display:block;font-size:11px;font-weight:600;color:#047857;white-space:nowrap;">Kemenag Nganjuk</span>
    </div>
</div>
