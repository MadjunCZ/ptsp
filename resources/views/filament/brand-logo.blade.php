@php
    $logoUrl = file_exists(public_path('images/logo-kemenag.webp'))
        ? asset('images/logo-kemenag.webp')
        : (file_exists(public_path('images/logo-kemenag.png'))
            ? asset('images/logo-kemenag.png')
            : asset('images/logo-kemenag.svg'));
@endphp
<div style="display:flex;align-items:center;gap:10px;text-align:left;">
    <img src="{{ $logoUrl }}" alt="Logo Kemenag" style="width:36px;height:36px;object-fit:contain;flex-shrink:0;" />
    <div style="line-height:1.2;">
        <div style="font-size:14px;font-weight:800;color:#0f172a;letter-spacing:-0.01em;">Admin PTSP</div>
        <div style="font-size:11px;font-weight:600;color:#047857;">Kemenag Nganjuk</div>
    </div>
</div>