<div id="trackModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="trackModalTitle">
    <div class="bg-white rounded-3xl max-w-lg w-full max-h-[90vh] overflow-y-auto shadow-2xl border border-slate-200 p-5 sm:p-6 my-auto">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h2 id="trackModalTitle" class="text-base font-extrabold text-slate-900">Lacak Status Layanan</h2>
                <p class="text-[11px] text-slate-500">Masukkan No. Tiket &amp; No. WhatsApp untuk cek progres.</p>
            </div>
            <button type="button" onclick="closeTrackModal()" aria-label="Tutup Modal Lacak" class="p-2 rounded-xl text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition">✕</button>
        </div>

        <form onsubmit="performTracking(event)" class="mt-4 space-y-2.5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div>
                    <label for="trackTicketInput" class="block text-[11px] font-bold text-slate-700 mb-1">Nomor Tiket</label>
                    <input id="trackTicketInput" type="text" required placeholder="cth: PTSP-NGJ-2026-4821" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold uppercase focus:ring-2 focus:ring-emerald-500 outline-none" />
                </div>
                <div>
                    <label for="trackWaInput" class="block text-[11px] font-bold text-slate-700 mb-1">No. WhatsApp</label>
                    <input id="trackWaInput" type="tel" required placeholder="cth: 081234567890" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-emerald-500 outline-none" />
                </div>
            </div>
            <button id="trackSubmitBtn" type="submit" class="w-full py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold shadow-sm transition disabled:opacity-60">
                Cek Status Layanan
            </button>
            <div class="flex flex-wrap items-center gap-1.5 pt-0.5 text-[11px]">
                <span class="text-slate-400 font-semibold">Demo cepat:</span>
                <button type="button" onclick="fillDemoTrack('PTSP-NGJ-2026-4821','081234567890')" class="px-2 py-0.5 rounded-md bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold transition">Proses</button>
                <button type="button" onclick="fillDemoTrack('PTSP-NGJ-2026-4780','081355667788')" class="px-2 py-0.5 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold transition">Perbaikan</button>
                <button type="button" onclick="fillDemoTrack('PTSP-NGJ-2026-4799','085611223344')" class="px-2 py-0.5 rounded-md bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold transition">Selesai</button>
            </div>
        </form>

        <div id="trackError" class="hidden mt-3 p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700"></div>

        <div id="trackResult" class="hidden mt-4 p-4 rounded-2xl bg-slate-50 border border-slate-200/90 space-y-3 text-xs">
            <div class="flex flex-wrap items-start justify-between gap-2 pb-2.5 border-b border-slate-200/80">
                <div class="min-w-0">
                    <strong id="trackResultTicket" class="block text-sm font-extrabold text-emerald-900">-</strong>
                    <span id="trackResultLayanan" class="block text-xs font-semibold text-slate-700 mt-0.5">-</span>
                    <span class="block text-[11px] text-slate-500 mt-0.5">
                        Pemohon: <strong id="trackResultPemohon" class="text-slate-700">-</strong> • Diperbarui: <span id="trackResultUpdated" class="font-semibold text-emerald-700">-</span>
                    </span>
                </div>
                <span id="trackResultStatus" class="px-2.5 py-0.5 rounded-full border text-[11px] font-bold shrink-0">-</span>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/80 p-3.5">
                <div id="trackSimpleStepper" class="grid grid-cols-4 gap-1"></div>
            </div>

            <div id="trackResultCatatanWrap" class="hidden px-3 py-2.5 rounded-xl bg-amber-50/80 border border-amber-200/80 text-[11px] text-amber-950">
                <span class="font-bold">Catatan:</span> <span id="trackResultCatatan"></span>
            </div>

            <div id="trackDokHasilBox" class="hidden p-3 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-emerald-700">Dokumen Hasil Layanan</span>
                    <span id="trackDokHasilName" class="block font-bold text-emerald-950 truncate">-</span>
                </div>
                <a id="trackDokHasilLink" href="#" target="_blank" class="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-bold shrink-0 transition">Unduh</a>
            </div>

            <div id="trackPerbaikanBox" class="hidden p-3.5 rounded-xl bg-rose-50 border border-rose-200 space-y-2.5">
                <span class="block font-extrabold text-rose-800">Berkas Perlu Diunggah Ulang:</span>
                <ul id="trackPerbaikanList" class="space-y-1 text-[11px] text-rose-900"></ul>
                <div class="flex items-center gap-2 pt-0.5">
                    <a id="trackPerbaikanLink" href="#" class="flex-1 text-center py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold transition">Perbaiki Berkas →</a>
                    <button type="button" onclick="copyTrackPerbaikanLink()" class="px-3 py-2 rounded-xl bg-white hover:bg-rose-100 border border-rose-200 text-rose-800 font-bold transition shrink-0">Salin Link</button>
                </div>
            </div>

            <div class="flex items-center justify-between gap-2 pt-1 border-t border-slate-200/80">
                <span class="text-[11px] font-semibold text-slate-600">Butuh bukti pendaftaran resmi?</span>
                <a id="trackReceiptLink" href="#" target="_blank" class="px-3 py-1.5 rounded-lg bg-white hover:bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-bold transition">Unduh Tanda Terima</a>
            </div>

            <details class="group pt-1 border-t border-slate-200/80">
                <summary class="flex items-center justify-between cursor-pointer list-none text-[11px] font-bold text-slate-600 hover:text-emerald-800 select-none">
                    <span id="trackHistorySummary">Lihat Riwayat &amp; Timestamp</span>
                    <span class="transition-transform group-open:rotate-180 text-slate-400">▾</span>
                </summary>
                <ul id="trackHistoryList" class="mt-2.5 space-y-2 border-l-2 border-emerald-200 ml-1.5 pl-3.5"></ul>
            </details>
        </div>

        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
            <span>Belum punya tiket?</span>
            <a href="{{ route('ptsp.ajukan') }}" class="font-bold text-emerald-700 hover:underline">Ajukan Permohonan →</a>
        </div>
    </div>
</div>

@push('scripts')
<script>
        window.ptspResolveHasilFileName = function(data) {
        if (!data) return '-';
        const invalidLabels = ['dokumen hasil', 'dokumen hasil layanan', '-'];
        const candidates = [
            data.dokumen_hasil_name,
            data.dokumen_hasil && data.dokumen_hasil.file_name,
            data.dokumen_hasil && data.dokumen_hasil.fileName,
            data.dokumen_hasil_path,
            data.dokumen_hasil && data.dokumen_hasil.url,
            data.dokumen_hasil_url
        ];
        for (const raw of candidates) {
            if (!raw) continue;
            let clean = String(raw).split(/[\/]/).pop().split('?')[0].trim();
            try {
                clean = decodeURIComponent(clean);
            } catch (e) {}
            if (clean && !invalidLabels.includes(clean.toLowerCase())) {
                return clean;
            }
        }
        return 'Dokumen Hasil';
    };

    window.ptspNormalizeStatusInfo = function(data) {
        const raw = data ? (data.status_code ?? data.status) : 1;
        const labelFromServer = data && data.status_label ? String(data.status_label).trim() : '';
        const str = String(raw ?? '').trim();
        let code = 1;

        if (raw === 2 || str === '2' || str === 'Diterima (PTSP)') {
            code = 2;
        } else if (raw === 3 || str === '3' || str.startsWith('Dalam Proses')) {
            code = 3;
        } else if (raw === 4 || str === '4' || str === 'Sudah Ditindaklanjuti') {
            code = 4;
        } else if (raw === 5 || str === '5' || str === 'Perbaikan') {
            code = 5;
        }

        const defaultLabels = {
            1: 'Menunggu persetujuan (Tim Pelayanan Terpadu Satu Pintu)',
            2: 'Diterima (PTSP)',
            3: data && data.seksi ? `Dalam Proses (Seksi ${data.seksi})` : 'Dalam Proses (Seksi)',
            4: 'Sudah Ditindaklanjuti',
            5: 'Perbaikan'
        };

        const label = labelFromServer || (!/^[1-5]$/.test(str) && str !== '' ? str : defaultLabels[code]);
        return { code, label };
    };

    function openTrackModal(prefillTicket = '', prefillWa = '') {
        const modal = document.getElementById('trackModal');
        const ticketInput = document.getElementById('trackTicketInput') || modal?.querySelector('input[name="no_tiket"]');
        const waInput = document.getElementById('trackWaInput') || modal?.querySelector('input[name="no_wa"]');
        const errBox = document.getElementById('trackError');
        const revSuccess = document.getElementById('trackRevisionSuccess');
        const resultBox = document.getElementById('trackResult');

        if (errBox) errBox.classList.add('hidden');
        if (revSuccess) revSuccess.classList.add('hidden');
        if (resultBox) resultBox.classList.add('hidden');
        if (modal) modal.classList.remove('hidden');

        const cleanTicket = String(prefillTicket || '').trim();
        const cleanWa = String(prefillWa || '').trim();

        if (ticketInput) ticketInput.value = cleanTicket;
        if (waInput) waInput.value = cleanWa;

        if (cleanTicket && cleanWa && typeof performTracking === 'function') {
            performTracking();
        } else if (cleanTicket && !cleanWa && waInput) {
            setTimeout(() => waInput.focus(), 60);
        }
    }
    function closeTrackModal() { document.getElementById('trackModal')?.classList.add('hidden'); }
    function fillDemoTrack(ticket, wa) {
        document.getElementById('trackTicketInput').value = ticket;
        document.getElementById('trackWaInput').value = wa;
        performTracking();
    }
    function copyTrackPerbaikanLink() {
        const href = document.getElementById('trackPerbaikanLink')?.href || '';
        if (!href || href === '#') return;
        try {
            const ta = document.createElement('textarea');
            ta.value = href; ta.style.position = 'fixed'; ta.style.opacity = '0';
            document.body.appendChild(ta); ta.select(); document.execCommand('copy'); document.body.removeChild(ta);
            showToast('Tautan Form Perbaikan berhasil disalin.');
        } catch (e) {}
    }
    function escTrack(str) {
        return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    async function performTracking(event) {
        if (event && event.preventDefault) event.preventDefault();
        const errBox = document.getElementById('trackError');
        const resBox = document.getElementById('trackResult');
        const btn = document.getElementById('trackSubmitBtn');
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        errBox.classList.add('hidden');
        resBox.classList.add('hidden');
        btn.disabled = true;
        btn.textContent = 'Memeriksa status...';

        try {
            const resp = await fetch(@json(route('ptsp.lacak')), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({
                    no_tiket: document.getElementById('trackTicketInput').value.trim().toUpperCase(),
                    no_wa: document.getElementById('trackWaInput').value.trim()
                })
            });
            const json = await resp.json();
            if (!resp.ok || !json.success) {
                errBox.textContent = json.message || 'Data permohonan tidak ditemukan.';
                errBox.classList.remove('hidden');
                return;
            }
            const d = json.data;
            document.getElementById('trackResultTicket').textContent = d.no_tiket;
            document.getElementById('trackResultLayanan').textContent = d.layanan;
            document.getElementById('trackResultPemohon').textContent = d.nama_lengkap;
            document.getElementById('trackResultUpdated').textContent = d.diperbarui;

            const badge = document.getElementById('trackResultStatus');
            badge.textContent = d.status;
            badge.className = 'px-2.5 py-0.5 rounded-full border text-[11px] font-bold shrink-0 ' + (
                d.status_raw === 4 ? 'bg-emerald-100 text-emerald-800 border-emerald-200' :
                d.status_raw === 5 ? 'bg-rose-100 text-rose-800 border-rose-200' :
                d.status_raw === 3 ? 'bg-indigo-100 text-indigo-800 border-indigo-200' :
                d.status_raw === 2 ? 'bg-sky-100 text-sky-800 border-sky-200' :
                'bg-amber-100 text-amber-800 border-amber-200'
            );

            const isRev = d.status_raw === 5;
            const stepNum = d.status_raw === 4 ? 4 : d.status_raw === 3 ? 3 : (d.status_raw === 2 || isRev) ? 2 : 1;
            const steps = [
                { n: 1, l: 'Diajukan' },
                { n: 2, l: isRev ? 5 : 'Diterima' },
                { n: 3, l: 'Proses Seksi' },
                { n: 4, l: 'Selesai' }
            ];
            document.getElementById('trackSimpleStepper').innerHTML = steps.map(s => {
                const done = (!isRev && s.n < stepNum) || (d.status_raw === 4 && s.n === 4);
                const cur = s.n === stepNum;
                const cls = (isRev && s.n === 2) ? 'bg-rose-600 text-white border-rose-600 ring-4 ring-rose-100' : done ? 'bg-emerald-600 text-white border-emerald-600' : cur ? 'bg-emerald-700 text-white border-emerald-700 ring-4 ring-emerald-100' : 'bg-slate-100 text-slate-400 border-slate-200';
                const lblCls = (isRev && s.n === 2) ? 'text-rose-700 font-extrabold' : done ? 'text-emerald-800 font-bold' : cur ? 'text-emerald-900 font-extrabold' : 'text-slate-400';
                return `<div class="flex flex-col items-center text-center px-1"><span class="w-7 h-7 rounded-full border text-[11px] font-extrabold flex items-center justify-center ${cls}">${done ? '✓' : (isRev && s.n === 2 ? '!' : s.n)}</span><span class="mt-1.5 text-[10px] leading-tight ${lblCls}">${s.l}</span></div>`;
            }).join('');

            const catWrap = document.getElementById('trackResultCatatanWrap');
            if (d.catatan_petugas) {
                document.getElementById('trackResultCatatan').textContent = d.catatan_petugas;
                catWrap.classList.remove('hidden');
            } else {
                catWrap.classList.add('hidden');
            }

            const hasilBox = document.getElementById('trackDokHasilBox');
            if (d.dokumen_hasil_url) {
                document.getElementById('trackDokHasilName').textContent = window.ptspResolveHasilFileName(data);
                document.getElementById('trackDokHasilLink').href = d.dokumen_hasil_url;
                hasilBox.classList.remove('hidden');
            } else {
                hasilBox.classList.add('hidden');
            }

            const revBox = document.getElementById('trackPerbaikanBox');
            if (d.perbaikan_url) {
                document.getElementById('trackPerbaikanLink').href = d.perbaikan_url;
                document.getElementById('trackPerbaikanList').innerHTML = (d.berkas_perbaikan || []).map(b => `<li class="flex items-start gap-1.5"><span class="text-rose-600 font-bold">•</span><span><strong>${escTrack(b.label)}</strong>${b.note ? ' — ' + escTrack(b.note) : ''}</span></li>`).join('');
                revBox.classList.remove('hidden');
            } else {
                revBox.classList.add('hidden');
            }

            document.getElementById('trackReceiptLink').href = d.tanda_terima_url || '#';
            const logs = d.riwayat || [];
            document.getElementById('trackHistorySummary').textContent = `Lihat Riwayat & Timestamp (${logs.length} aktivitas)`;
            document.getElementById('trackHistoryList').innerHTML = logs.map(r => `
                <li class="relative">
                    <span class="w-2 h-2 rounded-full bg-emerald-600 absolute -left-[19px] top-1.5"></span>
                    <div class="flex flex-wrap justify-between gap-2"><strong class="text-slate-800 text-[11px]">${escTrack(r.status)}</strong><span class="text-[10px] font-semibold text-emerald-700">🕒 ${escTrack(r.waktu)}</span></div>
                    ${r.keterangan ? `<p class="text-[11px] text-slate-600 mt-0.5">${escTrack(r.keterangan)}</p>` : ''}
                </li>
            `).join('');

            resBox.classList.remove('hidden');
        } catch (e) {
            errBox.textContent = 'Terjadi gangguan koneksi saat melacak status.';
            errBox.classList.remove('hidden');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Cek Status Layanan';
        }
    }

    window.addEventListener('DOMContentLoaded', () => {
        const lacak = new URLSearchParams(window.location.search).get('lacak');
        if (lacak) openTrackModal(lacak, '');
    });

    // Otomatis buka modal lacak & isi No. Tiket + No. WA jika URL mengandung parameter ?lacak=...&no_wa=...
    (function initPtspAutoTrackFromQuery() {
        const runAutoTrack = () => {
            const params = new URLSearchParams(window.location.search);
            const lacakCode = (params.get('lacak') || params.get('no_tiket') || params.get('tiket') || '').trim();
            const waCode = (
                params.get('no_wa')
                || params.get('amp;no_wa')
                || params.get('wa')
                || params.get('hp')
                || params.get('no_hp')
                || ''
            ).trim();

            if (lacakCode && typeof openTrackModal === 'function') {
                openTrackModal(lacakCode, waCode);
            }
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', runAutoTrack);
        } else {
            runAutoTrack();
        }
        document.addEventListener('livewire:navigated', runAutoTrack);
    })();
</script>
@endpush