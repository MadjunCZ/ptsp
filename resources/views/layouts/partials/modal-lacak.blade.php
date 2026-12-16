@php
    $lacakEndpoint = \Illuminate\Support\Facades\Route::has('ptsp.lacak')
        ? route('ptsp.lacak')
        : url('/lacak');
@endphp

{{-- MODAL LACAK STATUS LAYANAN — PTSP KEMENAG KABUPATEN NGANJUK --}}
<div id="trackModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-3xl max-w-lg w-full max-h-[90vh] overflow-y-auto shadow-2xl border border-slate-200 p-5 sm:p-6 my-auto">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Lacak Status Layanan</h2>
                <p class="text-[11px] text-slate-500">Masukkan No. Tiket &amp; No. WhatsApp untuk cek progres.</p>
            </div>
            <button type="button" onclick="closeTrackModal()" aria-label="Tutup" class="p-2 rounded-xl text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition">✕</button>
        </div>

        <form onsubmit="performTracking(event)" class="mt-4 space-y-2.5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div>
                    <label for="trackTicketInput" class="block text-[11px] font-bold text-slate-700 mb-1">Nomor Tiket</label>
                    <input
                        id="trackTicketInput"
                        name="no_tiket"
                        type="text"
                        required
                        placeholder="cth: PTSP-NGJ-2026-4821"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold uppercase focus:ring-2 focus:ring-emerald-500 outline-none"
                    />
                </div>
                <div>
                    <label for="trackWaInput" class="block text-[11px] font-bold text-slate-700 mb-1">No. WhatsApp</label>
                    <input
                        id="trackWaInput"
                        name="no_wa"
                        type="tel"
                        required
                        placeholder="cth: 081234567890"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-emerald-500 outline-none"
                    />
                </div>
            </div>
            <button
                id="trackSubmitBtn"
                type="submit"
                class="w-full py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold shadow-sm transition disabled:opacity-60"
            >
                Cek Status Layanan
            </button>
        </form>

        {{-- Pesan Error Pelacakan --}}
        <div id="trackError" class="hidden mt-3 p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700"></div>

        {{-- Notifikasi Sukses Setelah Mengirim Perbaikan --}}
        <div id="trackRevisionSuccess" class="hidden mt-3 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-800">
            ✓ Berkas perbaikan Anda telah dikirim dan status permohonan otomatis kembali diproses oleh petugas.
        </div>

        {{-- Hasil Pelacakan --}}
        <div id="trackResult" class="hidden mt-4 p-4 rounded-2xl bg-slate-50 border border-slate-200/90 space-y-3 text-xs">
            <div class="flex flex-wrap items-start justify-between gap-2 pb-2.5 border-b border-slate-200/80">
                <div class="min-w-0">
                    <strong id="trackResultTicket" class="block text-sm font-extrabold text-emerald-900">-</strong>
                    <span id="trackResultLayanan" class="block text-xs font-semibold text-slate-700 mt-0.5">-</span>
                    <span class="block text-[11px] text-slate-500 mt-0.5">
                        Pemohon: <strong id="trackResultPemohon" class="text-slate-700">-</strong> &bull; Diperbarui: <span id="trackResultUpdated" class="font-semibold text-emerald-700">-</span>
                    </span>
                </div>
                <span id="trackResultStatus" class="px-2.5 py-0.5 rounded-full border text-[11px] font-bold shrink-0">-</span>
            </div>

            {{-- Stepper Horizontal 4 Tahap --}}
            <div class="bg-white rounded-xl border border-slate-200/80 p-3.5">
                <div id="trackSimpleStepper" class="grid grid-cols-4 gap-1 relative"></div>
            </div>

            {{-- Catatan Petugas --}}
            <div id="trackResultCatatanWrap" class="hidden px-3 py-2.5 rounded-xl bg-amber-50/80 border border-amber-200/80 text-[11px] text-amber-950">
                <span class="font-bold">Catatan Petugas:</span> <span id="trackResultCatatan"></span>
            </div>

            {{-- Dokumen Hasil Layanan (Menampilkan Nama Asli File) --}}
            <div id="trackResultDokumenHasilBox" class="hidden p-3 rounded-xl bg-emerald-50 border border-emerald-200 flex flex-wrap items-center justify-between gap-2">
                <div class="min-w-0 flex-1">
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-emerald-700">Dokumen Hasil Layanan</span>
                    <span id="trackResultDokumenHasilName" class="block font-bold text-emerald-950 truncate mt-0.5">-</span>
                </div>
                <div class="flex items-center gap-1.5 shrink-0">
                    <a
                        id="trackResultDokumenHasilPreview"
                        href="#"
                        target="_blank"
                        rel="noopener"
                        class="px-3 py-1.5 rounded-lg bg-white hover:bg-emerald-100 text-emerald-800 font-bold border border-emerald-200 transition"
                    >
                        Preview
                    </a>
                    <a
                        id="trackResultDokumenHasilDownload"
                        href="#"
                        download
                        class="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-bold transition"
                    >
                        Unduh
                    </a>
                </div>
            </div>

            {{-- Kotak Perbaikan Berkas (Muncul saat Status = 5 / Perbaikan) --}}
            <div id="trackRevisionBox" class="hidden p-3.5 rounded-xl bg-rose-50 border border-rose-200 space-y-2.5">
                <span class="block text-xs font-extrabold text-rose-800">Berkas Perlu Diunggah Ulang:</span>
                <ul id="trackRevisionFilesList" class="space-y-1 text-[11px] text-rose-900"></ul>
                <span id="trackRevisionLinkText" class="hidden"></span>
                <div class="flex items-center gap-2 pt-0.5">
                    <a
                        id="trackRevisionOpenBtn"
                        href="#"
                        class="flex-1 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold text-center transition"
                    >
                        Perbaiki Berkas &rarr;
                    </a>
                    <button
                        type="button"
                        onclick="copyRevisionFormLink()"
                        class="px-3 py-2 rounded-xl bg-white hover:bg-rose-100 border border-rose-200 text-rose-800 text-xs font-bold transition shrink-0"
                    >
                        <span id="copyRevLinkText">Salin Link</span>
                    </button>
                </div>
            </div>

            {{-- Unduh Tanda Terima Pendaftaran --}}
            <div class="flex items-center justify-between gap-2 pt-1 border-t border-slate-200/80">
                <span class="text-[11px] font-semibold text-slate-600">Butuh bukti pendaftaran resmi?</span>
                <a
                    id="trackTandaTerimaLink"
                    href="#"
                    target="_blank"
                    rel="noopener"
                    class="px-3 py-1.5 rounded-lg bg-white hover:bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-bold transition inline-flex items-center gap-1.5"
                >
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    Unduh Tanda Terima
                </a>
            </div>

            {{-- Riwayat & Timestamp --}}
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
            <a href="{{ \Illuminate\Support\Facades\Route::has('ptsp.ajukan') ? route('ptsp.ajukan') : url('/ajukan') }}" class="font-bold text-emerald-700 hover:underline">
                Ajukan Permohonan &rarr;
            </a>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const PTSP_LACAK_ENDPOINT = @json($lacakEndpoint);
    const PTSP_CSRF_FALLBACK = @json(csrf_token());

    window.ptspEscapeHtml = function(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    };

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
            let clean = String(raw).split(/[\\/]/).pop().split('?')[0].trim();
            try {
                clean = decodeURIComponent(clean);
            } catch (e) {}
            if (clean && !invalidLabels.includes(clean.toLowerCase())) {
                return clean;
            }
        }
        return 'Dokumen Hasil';
    };

    window.ptspNormalizeStatusInfo = function(data, rawOverride = null) {
        const raw = rawOverride !== null ? rawOverride : (data ? (data.status_code ?? data.status) : 1);
        const labelFromServer = (rawOverride === null && data && data.status_label)
            ? String(data.status_label).trim()
            : '';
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

    function ptspStatusBadgeClass(code) {
        if (code === 4) return 'bg-emerald-100 text-emerald-800 border-emerald-200';
        if (code === 3) return 'bg-indigo-100 text-indigo-800 border-indigo-200';
        if (code === 2) return 'bg-sky-100 text-sky-800 border-sky-200';
        if (code === 5) return 'bg-rose-100 text-rose-800 border-rose-200';
        return 'bg-amber-100 text-amber-800 border-amber-200';
    }

    function openTrackModal(prefillTicket = '', prefillWa = '') {
        const modal = document.getElementById('trackModal');
        const ticketInput = document.getElementById('trackTicketInput');
        const waInput = document.getElementById('trackWaInput');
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

        if (cleanTicket && cleanWa) {
            performTracking();
        } else if (cleanTicket && !cleanWa && waInput) {
            setTimeout(() => waInput.focus(), 60);
        }
    }

    function closeTrackModal() {
        const modal = document.getElementById('trackModal');
        if (modal) modal.classList.add('hidden');
    }

    function copyRevisionFormLink() {
        const link = (document.getElementById('trackRevisionLinkText')?.textContent || '').trim();
        if (!link) return;
        try {
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(link);
            } else {
                const ta = document.createElement('textarea');
                ta.value = link;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
            }
            const labelEl = document.getElementById('copyRevLinkText');
            if (labelEl) labelEl.textContent = 'Tersalin ✓';
            if (typeof showToast === 'function') showToast('Tautan Form Perbaikan berhasil disalin.');
        } catch (e) {}
    }

    async function performTracking(event) {
        if (event && typeof event.preventDefault === 'function') {
            event.preventDefault();
        }

        const ticketInput = document.getElementById('trackTicketInput');
        const waInput = document.getElementById('trackWaInput');
        const errBox = document.getElementById('trackError');
        const resultBox = document.getElementById('trackResult');
        const submitBtn = document.getElementById('trackSubmitBtn');

        const noTiket = (ticketInput?.value || '').trim().toUpperCase();
        const noWa = (waInput?.value || '').trim();

        if (errBox) errBox.classList.add('hidden');
        if (resultBox) resultBox.classList.add('hidden');

        if (!noTiket || !noWa) {
            if (errBox) {
                errBox.textContent = 'Mohon isi Nomor Tiket dan No. WhatsApp terlebih dahulu.';
                errBox.classList.remove('hidden');
            }
            return;
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Melacak Status...';
        }

        let response;
        let payload;

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || PTSP_CSRF_FALLBACK;
            response = await fetch(PTSP_LACAK_ENDPOINT, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    no_tiket: noTiket,
                    no_wa: noWa
                })
            });

            const rawText = await response.text();
            try {
                payload = JSON.parse(rawText);
            } catch (parseErr) {
                throw new Error('Respons server tidak valid (HTTP ' + response.status + ').');
            }
        } catch (networkErr) {
            console.error('Error jaringan / server saat melacak status:', networkErr);
            if (errBox) {
                errBox.textContent = networkErr && networkErr.message && networkErr.message.startsWith('Respons server')
                    ? networkErr.message
                    : 'Terjadi gangguan koneksi saat melacak status. Silakan coba kembali.';
                errBox.classList.remove('hidden');
            }
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Cek Status Layanan';
            }
            return;
        }

        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Cek Status Layanan';
        }

        if (!response.ok || !payload || !payload.success || !payload.data) {
            let msg = (payload && payload.message) ? payload.message : 'Data permohonan tidak ditemukan.';
            if (payload && payload.errors) {
                const firstErr = Object.values(payload.errors).flat()[0];
                if (firstErr) msg = firstErr;
            }
            if (errBox) {
                errBox.textContent = msg;
                errBox.classList.remove('hidden');
            }
            return;
        }

        try {
            const data = payload.data;
            const statusInfo = window.ptspNormalizeStatusInfo(data);
            const statusCode = statusInfo.code;
            const statusLabel = statusInfo.label;

            const elTicket = document.getElementById('trackResultTicket');
            const elLayanan = document.getElementById('trackResultLayanan');
            const elPemohon = document.getElementById('trackResultPemohon');
            const elUpdated = document.getElementById('trackResultUpdated');
            const elStatus = document.getElementById('trackResultStatus');

            if (elTicket) elTicket.textContent = data.no_tiket || noTiket;
            if (elLayanan) {
                const seksiPrefix = data.seksi ? `${data.seksi} — ` : '';
                elLayanan.textContent = `${seksiPrefix}${data.layanan || '-'}`;
            }
            if (elPemohon) elPemohon.textContent = data.nama_lengkap || '-';
            if (elUpdated) elUpdated.textContent = data.diperbarui || data.tanggal_ajuan || '-';

            if (elStatus) {
                elStatus.textContent = statusLabel;
                elStatus.className = 'px-2.5 py-0.5 rounded-full border text-[11px] font-bold shrink-0 ' + ptspStatusBadgeClass(statusCode);
            }

            // Stepper 4 tahap
            const isPerbaikan = statusCode === 5;
            const activeStep = isPerbaikan ? 2 : statusCode;
            const steps = [
                { num: 1, label: 'Diajukan' },
                { num: 2, label: isPerbaikan ? 'Perbaikan' : 'Diterima' },
                { num: 3, label: 'Proses Seksi' },
                { num: 4, label: 'Selesai' }
            ];

            const stepperEl = document.getElementById('trackSimpleStepper');
            if (stepperEl) {
                stepperEl.innerHTML = steps.map(st => {
                    const done = !isPerbaikan && st.num < activeStep;
                    const current = st.num === activeStep;
                    let circleClass = 'bg-slate-100 text-slate-400 border-slate-200';
                    let labelClass = 'text-slate-400';

                    if (isPerbaikan && st.num === 2) {
                        circleClass = 'bg-rose-600 text-white border-rose-600 ring-4 ring-rose-100';
                        labelClass = 'text-rose-700 font-extrabold';
                    } else if (done || (statusCode === 4 && st.num === 4)) {
                        circleClass = 'bg-emerald-600 text-white border-emerald-600';
                        labelClass = 'text-emerald-800 font-bold';
                    } else if (current) {
                        circleClass = 'bg-emerald-700 text-white border-emerald-700 ring-4 ring-emerald-100';
                        labelClass = 'text-emerald-900 font-extrabold';
                    }

                    const iconText = (done || (statusCode === 4 && st.num === 4))
                        ? '✓'
                        : (isPerbaikan && st.num === 2 ? '!' : String(st.num));

                    return `
                        <div class="flex flex-col items-center text-center px-1">
                            <span class="w-7 h-7 rounded-full border text-[11px] font-extrabold flex items-center justify-center ${circleClass}">
                                ${iconText}
                            </span>
                            <span class="mt-1.5 text-[10px] leading-tight ${labelClass}">${st.label}</span>
                        </div>
                    `;
                }).join('');
            }

            // Catatan Petugas
            const catWrap = document.getElementById('trackResultCatatanWrap');
            const catText = document.getElementById('trackResultCatatan');
            if (catWrap && catText) {
                if (data.catatan_petugas) {
                    catText.textContent = String(data.catatan_petugas);
                    catWrap.classList.remove('hidden');
                } else {
                    catWrap.classList.add('hidden');
                }
            }

            // Dokumen Hasil Layanan -> Tampilkan Nama File Asli (bukan path maupun teks 'Dokumen Hasil')
            const hasilBox = document.getElementById('trackResultDokumenHasilBox');
            const hasilUrl = (data.dokumen_hasil && data.dokumen_hasil.url) || data.dokumen_hasil_url || '';
            const hasilDownloadUrl = (data.dokumen_hasil && data.dokumen_hasil.download_url) || data.dokumen_hasil_download_url || hasilUrl;
            if (hasilBox) {
                if (hasilUrl) {
                    const realFileName = window.ptspResolveHasilFileName(data);
                    const elName = document.getElementById('trackResultDokumenHasilName');
                    const elPrev = document.getElementById('trackResultDokumenHasilPreview');
                    const elDown = document.getElementById('trackResultDokumenHasilDownload');

                    if (elName) elName.textContent = realFileName;
                    if (elPrev) elPrev.href = hasilUrl;
                    if (elDown) {
                        elDown.href = hasilDownloadUrl;
                        elDown.setAttribute('download', realFileName);
                    }
                    hasilBox.classList.remove('hidden');
                } else {
                    hasilBox.classList.add('hidden');
                }
            }

            // Kotak Perbaikan Berkas (Status === 5)
            const revBox = document.getElementById('trackRevisionBox');
            if (revBox) {
                if (statusCode === 5 && data.perbaikan_url) {
                    const docs = Array.isArray(data.dokumen_paths) ? data.dokumen_paths : [];
                    const flagged = docs.filter(d => d && d.status === 'revision');
                    const targetDocs = flagged.length ? flagged : docs;
                    const revListEl = document.getElementById('trackRevisionFilesList');
                    if (revListEl) {
                        revListEl.innerHTML = targetDocs.map(d => {
                            const lbl = window.ptspEscapeHtml(d.label || d.file_name || 'Berkas Persyaratan');
                            const note = d.note ? ` — ${window.ptspEscapeHtml(d.note)}` : '';
                            return `<li class="flex items-start gap-1.5"><span class="text-rose-600 font-bold">&bull;</span><span><strong>${lbl}</strong>${note}</span></li>`;
                        }).join('');
                    }
                    const linkSpan = document.getElementById('trackRevisionLinkText');
                    const openBtn = document.getElementById('trackRevisionOpenBtn');
                    const copyLbl = document.getElementById('copyRevLinkText');
                    if (linkSpan) linkSpan.textContent = data.perbaikan_url;
                    if (openBtn) openBtn.href = data.perbaikan_url;
                    if (copyLbl) copyLbl.textContent = 'Salin Link';
                    revBox.classList.remove('hidden');
                } else {
                    revBox.classList.add('hidden');
                }
            }

            // Tautan Tanda Terima
            const ttLink = document.getElementById('trackTandaTerimaLink');
            if (ttLink) {
                ttLink.href = data.tanda_terima_url || '#';
            }

            // Riwayat Status & Timestamp
            const rawHistory = Array.isArray(data.riwayat_status) ? data.riwayat_status : [];
            const historyItems = rawHistory.length > 0
                ? rawHistory.slice().reverse()
                : [{
                    status: statusLabel,
                    waktu: data.diperbarui || data.tanggal_ajuan || '-',
                    keterangan: data.catatan_petugas || 'Permohonan tercatat di sistem PTSP.'
                }];

            const histSummary = document.getElementById('trackHistorySummary');
            const histList = document.getElementById('trackHistoryList');
            if (histSummary) {
                histSummary.textContent = `Lihat Riwayat & Timestamp (${historyItems.length} aktivitas)`;
            }
            if (histList) {
                histList.innerHTML = historyItems.map(r => {
                    const rInfo = window.ptspNormalizeStatusInfo(data, r.status);
                    const rTime = window.ptspEscapeHtml(r.waktu || '-');
                    const rNote = r.keterangan ? `<p class="text-[11px] text-slate-600 mt-0.5">${window.ptspEscapeHtml(r.keterangan)}</p>` : '';
                    return `
                        <li class="relative">
                            <span class="w-2 h-2 rounded-full bg-emerald-600 absolute -left-[19px] top-1.5"></span>
                            <div class="flex flex-wrap items-center justify-between gap-1">
                                <strong class="text-slate-800 text-[11px]">${window.ptspEscapeHtml(rInfo.label)}</strong>
                                <span class="text-[10px] font-semibold text-emerald-700">${rTime}</span>
                            </div>
                            ${rNote}
                        </li>
                    `;
                }).join('');
            }

            if (resultBox) resultBox.classList.remove('hidden');
        } catch (renderErr) {
            console.error('Error saat menampilkan hasil pelacakan:', renderErr);
            if (errBox) {
                errBox.textContent = 'Gagal menampilkan rincian hasil pelacakan: ' + (renderErr.message || renderErr);
                errBox.classList.remove('hidden');
            }
        }
    }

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
            const isRevisiSent = params.get('revisi_terkirim') === '1';

            if (lacakCode && typeof openTrackModal === 'function') {
                openTrackModal(lacakCode, waCode);
                if (isRevisiSent) {
                    const revSuccess = document.getElementById('trackRevisionSuccess');
                    if (revSuccess) revSuccess.classList.remove('hidden');
                }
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
