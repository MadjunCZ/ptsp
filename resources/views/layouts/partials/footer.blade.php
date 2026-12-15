<footer id="mainFooter" class="bg-slate-900 text-slate-300 border-t border-slate-800 mt-auto">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs">
        <div class="text-center sm:text-left">
            <p class="font-bold text-white">PTSP Kantor Kementerian Agama Kabupaten Nganjuk</p>
            <p class="text-slate-400 mt-0.5">&copy; {{ date('Y') }} Kementerian Agama RI — Layanan Transparan, Akuntabel, &amp; Tanpa Biaya.</p>
        </div>
        <div class="flex flex-wrap items-center justify-center gap-4 font-semibold">
            <a href="{{ route('ptsp.beranda') }}" class="hover:text-white transition">Beranda</a>
            <button type="button" onclick="openTrackModal()" class="hover:text-white transition">Lacak Layanan</button>
            <a href="{{ route('ptsp.panduan') }}" class="hover:text-white transition">Panduan</a>
            <a href="{{ url('/admin') }}" class="text-amber-400 hover:text-amber-300 transition">Panel Admin</a>
        </div>
    </div>
</footer>