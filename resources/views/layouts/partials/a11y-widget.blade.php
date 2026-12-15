<div class="fixed bottom-4 right-4 z-40">
    <div id="a11yPanel" class="hidden mb-2 w-56 bg-white rounded-2xl shadow-xl border border-slate-200 p-3.5 space-y-2.5 text-xs">
        <span class="block font-extrabold text-slate-900">Aksesibilitas Tampilan</span>
        <div class="flex items-center justify-between gap-1">
            <span class="text-slate-600">Ukuran Teks</span>
            <div class="flex gap-1">
                <button type="button" onclick="setFontScale('normal')" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 font-bold">A</button>
                <button type="button" onclick="setFontScale('lg')" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 font-bold">A+</button>
                <button type="button" onclick="setFontScale('xl')" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 font-bold">A++</button>
            </div>
        </div>
        <button type="button" onclick="toggleHighContrast()" class="w-full py-2 rounded-xl border border-slate-300 font-bold text-slate-700 hover:bg-slate-50 transition">Toggle Kontras Tinggi</button>
    </div>
    <button type="button" onclick="document.getElementById('a11yPanel')?.classList.toggle('hidden')" aria-label="Pengaturan Aksesibilitas" title="Pengaturan Aksesibilitas" class="w-11 h-11 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white shadow-lg flex items-center justify-center ml-auto transition">
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5a2 2 0 110 4 2 2 0 010-4zM6 9.5h12m-6 0v9m0-5l-3.5 5m3.5-5l3.5 5" /></svg>
    </button>
</div>
@push('scripts')
<script>
    function setFontScale(scale) {
        const root = document.documentElement;
        root.classList.remove('font-lg', 'font-xl');
        if (scale === 'lg') root.classList.add('font-lg');
        if (scale === 'xl') root.classList.add('font-xl');
        try { localStorage.setItem('ptsp_font_scale', scale); } catch (e) {}
    }
    function toggleHighContrast() {
        const active = document.documentElement.classList.toggle('mode-high-contrast');
        try { localStorage.setItem('ptsp_high_contrast', active ? '1' : '0'); } catch (e) {}
    }
    window.addEventListener('DOMContentLoaded', () => {
        try {
            const savedScale = localStorage.getItem('ptsp_font_scale');
            if (savedScale) setFontScale(savedScale);
            if (localStorage.getItem('ptsp_high_contrast') === '1') {
                document.documentElement.classList.add('mode-high-contrast');
            }
        } catch (e) {}
    });
</script>
@endpush