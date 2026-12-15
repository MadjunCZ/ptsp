<!DOCTYPE html>
<html lang="id">

@include('layouts.partials.head')

<body class="bg-slate-50 text-slate-800 antialiased selection:bg-emerald-200 selection:text-emerald-900 min-h-screen flex flex-col">

    @include('layouts.partials.header')

    @if (session('status_revisi'))
        <div class="max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 pt-4">
            <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs font-bold text-emerald-800 shadow-xs">
                ✓ {{ session('status_revisi') }}
            </div>
        </div>
    @endif

    <main id="mainContent" class="flex-1 flex flex-col">
        @yield('content')
    </main>

    @include('layouts.partials.footer')
    @include('layouts.partials.modal-lacak')
    @include('layouts.partials.a11y-widget')

    <div id="toastBox" role="status" aria-live="polite" class="hidden fixed bottom-5 left-1/2 -translate-x-1/2 z-[80] px-4 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold shadow-xl"></div>

    <script>
        function toggleMobileMenu() {
            const menu = document.getElementById('mobileMenu');
            const btn = document.getElementById('mobileMenuToggleBtn');
            if (!menu) return;
            const isHidden = menu.classList.toggle('hidden');
            if (btn) btn.setAttribute('aria-expanded', String(!isHidden));
        }

        function showToast(message) {
            const box = document.getElementById('toastBox');
            if (!box) return;
            box.textContent = message;
            box.classList.remove('hidden');
            clearTimeout(window.__ptspToastTimer);
            window.__ptspToastTimer = setTimeout(() => box.classList.add('hidden'), 3000);
        }
    </script>

    @stack('scripts')
</body>
</html>