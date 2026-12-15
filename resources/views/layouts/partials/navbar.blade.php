@php
    $isMobile  = $mobile ?? false;
    $isBeranda = request()->routeIs('ptsp.beranda');
    $isPanduan = request()->routeIs('ptsp.panduan');
@endphp

@if ($isMobile)
    <nav aria-label="Navigasi Mobile" class="space-y-1">
        <a href="{{ route('ptsp.beranda') }}" class="block w-full text-left px-3.5 py-2.5 rounded-xl text-sm font-semibold transition {{ $isBeranda ? 'text-emerald-800 bg-emerald-50' : 'text-slate-700 hover:bg-emerald-50 hover:text-emerald-800' }}">Beranda</a>
        <button type="button" onclick="openTrackModal(); toggleMobileMenu();" class="w-full text-left px-3.5 py-2.5 rounded-xl text-sm font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800 transition">Lacak Layanan</button>
        <a href="{{ route('ptsp.panduan') }}" class="block w-full text-left px-3.5 py-2.5 rounded-xl text-sm font-semibold transition {{ $isPanduan ? 'text-emerald-800 bg-emerald-50' : 'text-slate-700 hover:bg-emerald-50 hover:text-emerald-800' }}">Panduan</a>
    </nav>
@else
    <nav aria-label="Navigasi Utama" class="hidden md:flex items-center gap-1 lg:gap-2">
        <a href="{{ route('ptsp.beranda') }}" class="px-3.5 py-2 rounded-xl text-sm font-semibold transition {{ $isBeranda ? 'text-emerald-800 bg-emerald-50' : 'text-slate-600 hover:text-emerald-800 hover:bg-slate-100' }}">Beranda</a>
        <button type="button" onclick="openTrackModal()" class="px-3.5 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:text-emerald-800 hover:bg-slate-100 transition">Lacak Layanan</button>
        <a href="{{ route('ptsp.panduan') }}" class="px-3.5 py-2 rounded-xl text-sm font-semibold transition {{ $isPanduan ? 'text-emerald-800 bg-emerald-50' : 'text-slate-600 hover:text-emerald-800 hover:bg-slate-100' }}">Panduan</a>
    </nav>
@endif