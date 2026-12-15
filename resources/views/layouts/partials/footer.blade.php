@php
    $logoUrl = file_exists(public_path('images/logo-kemenag.webp'))
        ? asset('images/logo-kemenag.webp')
        : (file_exists(public_path('images/logo-kemenag.png'))
            ? asset('images/logo-kemenag.png')
            : asset('images/logo-kemenag.svg'));
@endphp
<footer id="mainFooter" class="bg-slate-900 text-slate-300 border-t border-slate-800 mt-auto">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs">
        <div class="flex items-center gap-3 text-center sm:text-left">
            <img src="{{ $logoUrl }}" alt="Logo Kemenag" class="w-9 h-9 object-contain shrink-0 hidden sm:block" />
            <div>
                <p class="font-bold text-white">PTSP Kantor Kementerian Agama Kabupaten Nganjuk</p>
                <p class="text-slate-400 mt-0.5">Jalan Dermojoyo 22, Payaman, Kec. Nganjuk, Kabupaten Nganjuk, Jawa Timur • WA: 0821-3233-9933</p>
                <p class="text-slate-500 mt-0.5">&copy; {{ date('Y') }} Kementerian Agama RI — Layanan Transparan, Akuntabel, &amp; Tanpa Biaya.</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-center gap-4 font-semibold">
            <a href="{{ route('ptsp.beranda') }}" class="hover:text-white transition">Beranda</a>
            <button type="button" onclick="openTrackModal()" class="hover:text-white transition">Lacak Layanan</button>
            <a href="{{ route('ptsp.panduan') }}" class="hover:text-white transition">Panduan</a>
            <a href="{{ url('/admin') }}" class="text-amber-400 hover:text-amber-300 transition">Panel Admin</a>
        </div>
    </div>
</footer>