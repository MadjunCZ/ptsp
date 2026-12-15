<header id="mainHeader" class="sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-slate-200/90">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16 sm:h-20 gap-3">
            <a href="{{ route('ptsp.beranda') }}" class="flex items-center gap-3 text-left focus:outline-none group shrink-0">
                <div class="w-10 h-10 rounded-xl bg-emerald-700 text-white flex items-center justify-center shadow-sm group-hover:bg-emerald-800 transition">
                    <svg class="w-6 h-6 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 4v5c0 4.5-3 8.2-7 9-4-.8-7-4.5-7-9V7l7-4z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.5 12.5l1.75 1.75L15 10.5" />
                    </svg>
                </div>
                <div class="leading-tight">
                    <span class="block text-sm sm:text-base font-extrabold tracking-tight text-slate-900">PTSP KEMENAG</span>
                    <span class="block text-[11px] sm:text-xs font-medium text-emerald-700">Kabupaten Nganjuk</span>
                </div>
            </a>

            @include('layouts.partials.navbar', ['mobile' => false])

            <div class="hidden md:flex items-center gap-2.5 shrink-0">
                <a href="{{ url('/admin') }}" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold flex items-center gap-1.5 transition">
                    <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span>@auth Panel Admin @else Login Admin @endauth</span>
                </a>
                <a href="{{ route('ptsp.ajukan') }}" class="px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-sm transition flex items-center gap-1.5">
                    <span>Ajukan Sekarang</span>
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                    </svg>
                </a>
            </div>

            <button id="mobileMenuToggleBtn" type="button" onclick="toggleMobileMenu()" aria-expanded="false" aria-controls="mobileMenu" aria-label="Buka Menu Navigasi" class="md:hidden p-2.5 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-100 transition">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
        </div>
    </div>

    <div id="mobileMenu" class="hidden md:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-1.5">
        @include('layouts.partials.navbar', ['mobile' => true])
        <div class="pt-2 border-t border-slate-100 grid grid-cols-2 gap-2">
            <a href="{{ url('/admin') }}" class="px-3 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 text-center hover:bg-slate-50 transition">
                @auth Panel Admin @else Login Admin @endauth
            </a>
            <a href="{{ route('ptsp.ajukan') }}" class="px-3 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold text-center transition">
                Ajukan Sekarang
            </a>
        </div>
    </div>
</header>