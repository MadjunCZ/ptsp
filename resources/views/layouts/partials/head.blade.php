@php
    $faviconUrl = file_exists(public_path('images/logo-kemenag.webp'))
        ? asset('images/logo-kemenag.webp')
        : (file_exists(public_path('images/logo-kemenag.png'))
            ? asset('images/logo-kemenag.png')
            : asset('images/logo-kemenag.svg'));
@endphp
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="description" content="@yield('meta_description', 'Portal Pelayanan Terpadu Satu Pintu (PTSP) Kantor Kementerian Agama Kabupaten Nganjuk.')" />
    <link rel="icon" href="{{ $faviconUrl }}" />
    <title>@yield('title', 'PTSP Kemenag Kabupaten Nganjuk — Pelayanan Terpadu Satu Pintu')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] },
                        colors: { emas: { 400: '#fbbf24', 500: '#f59e0b', 600: '#d97706' } }
                    }
                }
            };
        </script>
    @endif

    <style>
        html { font-family: 'Inter', system-ui, -apple-system, sans-serif; scroll-behavior: smooth; }
        html.font-lg { font-size: 17px; }
        html.font-xl { font-size: 19px; }
        html.mode-high-contrast body { background-color: #000000 !important; color: #facc15 !important; }
        html.mode-high-contrast header,
        html.mode-high-contrast main,
        html.mode-high-contrast footer,
        html.mode-high-contrast .bg-white,
        html.mode-high-contrast .bg-slate-50,
        html.mode-high-contrast .bg-emerald-50 {
            background-color: #0a0a0a !important;
            color: #facc15 !important;
            border-color: #facc15 !important;
        }
        html.mode-high-contrast input,
        html.mode-high-contrast select,
        html.mode-high-contrast textarea {
            background-color: #000000 !important;
            color: #facc15 !important;
            border-color: #facc15 !important;
        }
        ::-webkit-scrollbar { width: 7px; height: 7px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        @media print {
            body * { visibility: hidden !important; }
            #receiptPrintArea, #receiptPrintArea * { visibility: visible !important; }
            #receiptPrintArea {
                position: fixed !important; left: 0 !important; top: 0 !important;
                width: 100% !important; margin: 0 !important; padding: 12px !important;
                background: #ffffff !important; box-shadow: none !important;
            }
        }
    </style>
    @stack('styles')
<!-- PTSP_PUBLIC_COMPACT_START -->
<style id="ptsp-public-compact-css">
    /* Perkecil padding & pastikan seluruh container Portal Publik tetap centered */
    #mainHeader > div,
    #mainFooter > div,
    #mainContent > section[class*="bg-"] > div,
    #mainContent > section:not([class*="bg-"]),
    #mainContent > div {
        width: 100% !important;
        max-width: 80rem !important;
        margin-left: auto !important;
        margin-right: auto !important;
        padding-left: 0.875rem !important;
        padding-right: 0.875rem !important;
    }
    #mainContent > section[class*="bg-"] {
        width: 100% !important;
        max-width: 100% !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }
    #mainContent > section[class*="bg-"] > div {
        padding-top: 2rem !important;
        padding-bottom: 2.25rem !important;
    }
    #mainContent > section:not([class*="bg-"]) {
        padding-top: 1.75rem !important;
        padding-bottom: 2rem !important;
    }
    #mainContent > div {
        padding-top: 1.25rem !important;
        padding-bottom: 1.5rem !important;
    }
    #mainFooter > div {
        padding-top: 1.15rem !important;
        padding-bottom: 1.15rem !important;
    }
</style>
<!-- PTSP_PUBLIC_COMPACT_END -->
</head>