@php
    $activeSeksiCodes = \App\Models\KategoriSeksi::activeCodes();
    if (isset($layananByKategori) && $layananByKategori instanceof \Illuminate\Support\Collection) {
        $layananByKategori = $layananByKategori->filter(static fn ($items, $kode) => in_array((string) $kode, $activeSeksiCodes, true));
    }
@endphp
@extends('layouts.ptsp')
@section('title', 'Ajukan Permohonan Layanan — PTSP Kemenag Kabupaten Nganjuk')

@php
    $kategoriOptions  = \App\Models\Layanan::KATEGORI_OPTIONS;
    $selectedKategori = strtoupper((string) request('kategori', ''));
    if (! array_key_exists($selectedKategori, $kategoriOptions)) $selectedKategori = '';
@endphp

@section('content')
    <div class="max-w-5xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold mb-2">Formulir Online PTSP</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Ajukan Permohonan Layanan</h1>
                <p class="text-sm text-slate-500 mt-1">Pilih jenis layanan, lengkapi data surat, dan unggah dokumen persyaratan.</p>
            </div>
            <a href="{{ route('ptsp.beranda') }}" class="self-start px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-600 transition">← Kembali ke Beranda</a>
        </div>

        <form id="permohonanForm" onsubmit="submitPermohonanForm(event)" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-5 sm:p-7 space-y-5">
                <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                    <span class="w-8 h-8 rounded-xl bg-emerald-700 text-white font-extrabold text-sm flex items-center justify-center shrink-0">1</span>
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">Pilih Kategori Seksi &amp; Jenis Layanan</h2>
                        <p class="text-xs text-slate-500">Persyaratan dan daftar dokumen wajib akan tampil otomatis sesuai layanan terpilih.</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="kategoriSeksi" class="block text-xs font-bold text-slate-700 mb-1.5">Kategori Seksi / Penyelenggara <span class="text-rose-600">*</span></label>
                        <select id="kategoriSeksi" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                            <option value="">-- Pilih Kategori Seksi --</option>
                            @foreach (\App\Models\KategoriSeksi::optionsMap(true, true) as $kode => $label)
                                <option value="{{ $kode }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="jenisLayanan" class="block text-xs font-bold text-slate-700 mb-1.5">Jenis Layanan <span class="text-rose-600">*</span></label>
                        <select id="jenisLayanan" name="layanan_id" required disabled class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 text-sm focus:ring-2 focus:ring-emerald-500 outline-none disabled:opacity-60">
                            <option value="">-- Pilih kategori terlebih dahulu --</option>
                        </select>
                    </div>
                </div>
                <div id="serviceInfoBox" class="hidden rounded-2xl bg-emerald-50/70 border border-emerald-200 p-4 sm:p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-emerald-200/70">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Detail Layanan Terpilih</span>
                            <h3 id="serviceInfoTitle" class="text-base font-extrabold text-slate-900 mt-0.5">-</h3>
                        </div>
                        <div class="flex flex-wrap gap-2 text-xs">
                            <span id="serviceInfoSla" class="px-3 py-1 rounded-full bg-white border border-emerald-200 font-bold text-emerald-800">SLA: -</span>
                            <span id="serviceInfoBiaya" class="px-3 py-1 rounded-full bg-amber-50 border border-amber-200 font-bold text-amber-800">Gratis</span>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        <div class="bg-white/90 rounded-xl p-4 border border-emerald-200/70"><h4 class="font-extrabold text-emerald-900 mb-2">Persyaratan Layanan</h4><ul id="serviceInfoSyarat" class="list-disc pl-4 space-y-1 text-slate-700"></ul></div>
                        <div class="bg-white/90 rounded-xl p-4 border border-emerald-200/70"><h4 class="font-extrabold text-emerald-900 mb-2">Alur Pelayanan (SOP)</h4><ol id="serviceInfoAlur" class="list-decimal pl-4 space-y-1 text-slate-700"></ol></div>
                    </div>
                </div>
            </section>

            <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-5 sm:p-7 space-y-5">
                <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                    <span class="w-8 h-8 rounded-xl bg-emerald-700 text-white font-extrabold text-sm flex items-center justify-center shrink-0">2</span>
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">Identitas Pemohon &amp; Data Surat</h2>
                        <p class="text-xs text-slate-500">Nomor WhatsApp digunakan untuk verifikasi pelacakan tiket dan komunikasi perbaikan berkas.</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div><label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Lengkap Pemohon <span class="text-rose-600">*</span></label><input name="nama_lengkap" type="text" required placeholder="Contoh: Ahmad Fauzi, S.Pd" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 outline-none" /></div>
                    <div><label class="block text-xs font-bold text-slate-700 mb-1.5">No. WhatsApp Aktif <span class="text-rose-600">*</span></label><input name="no_wa" type="tel" required placeholder="Contoh: 081234567890" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 outline-none" /></div>
                    <div><label class="block text-xs font-bold text-slate-700 mb-1.5">Nomor Surat (Opsional)</label><input name="no_surat" type="text" placeholder="Contoh: 045/MTsN-1/XII/2026" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 outline-none" /></div>
                    <div><label class="block text-xs font-bold text-slate-700 mb-1.5">Tanggal Surat (Opsional)</label><input name="tanggal_surat" type="date" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 outline-none" /></div>
                    <div><label class="block text-xs font-bold text-slate-700 mb-1.5">Asal Instansi / Lembaga</label><input name="asal_instansi" type="text" placeholder="Contoh: MTsN 1 Nganjuk / Perorangan" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 outline-none" /></div>
                    <div><label class="block text-xs font-bold text-slate-700 mb-1.5">Tujuan / Atas Nama</label><input 
        value="Kepala Kantor Kemenag Kab. Nganjuk" 
        disabled type="text" placeholder="Contoh: Kepala Kantor Kemenag Kab. Nganjuk" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 outline-none"  /></div>
                    <div class="sm:col-span-2"><label class="block text-xs font-bold text-slate-700 mb-1.5">Perihal / Uraian Permohonan <span class="text-rose-600">*</span></label><textarea name="perihal" rows="3" required placeholder="Tuliskan maksud dan keterangan singkat permohonan Anda..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 outline-none"></textarea></div>
                </div>
                <input type="hidden" name="tujuan_atas_nama" value="Kepala Kantor Kemenag Kab. Nganjuk">
            </section>

            <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-5 sm:p-7 space-y-5">
                <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                    <span class="w-8 h-8 rounded-xl bg-emerald-700 text-white font-extrabold text-sm flex items-center justify-center shrink-0">3</span>
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">Unggah Dokumen Persyaratan</h2>
                        <p class="text-xs text-slate-500">Format PDF, JPG, atau PNG (maksimal 5 MB per berkas). Anda dapat melakukan pratinjau berkas sebelum mengirim.</p>
                    </div>
                </div>
                <div id="dokumenUploadList" class="space-y-3">
                    <div class="p-4 rounded-xl bg-slate-50 border border-dashed border-slate-300 text-xs text-slate-500 text-center">Silakan pilih <strong>Kategori Seksi</strong> dan <strong>Jenis Layanan</strong> terlebih dahulu untuk menampilkan kolom unggah dokumen.</div>
                </div>
                <div id="formErrorBox" class="hidden p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700"></div>
                <div class="pt-2 flex flex-col sm:flex-row items-center justify-end gap-3">
                    <button type="button" onclick="resetPermohonanForm()" class="w-full sm:w-auto px-5 py-3 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-bold transition">Reset Formulir</button>
                    <button id="submitPermohonanBtn" type="submit" class="w-full sm:w-auto px-7 py-3 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-extrabold shadow-sm transition disabled:opacity-60">Kirim Permohonan Sekarang</button>
                </div>
            </section>
        </form>
    </div>

    <div id="successModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 text-center space-y-4 shadow-2xl border border-slate-200">
            <div class="w-14 h-14 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center mx-auto text-2xl font-extrabold">✓</div>
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">Permohonan Berhasil Dikirim!</h2>
                <p class="text-xs text-slate-500 mt-1">Simpan nomor tiket atau unduh Tanda Terima Pendaftaran resmi di bawah ini.</p>
            </div>
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 space-y-1">
                <span class="block text-[11px] font-bold text-emerald-700">NOMOR TIKET / AGENDA</span>
                <strong id="successTicketCode" class="block text-xl font-extrabold text-emerald-950 tracking-wide">-</strong>
                <span id="successServiceMeta" class="block text-[11px] text-emerald-800"></span>
            </div>
            <a id="successTandaTerimaLink" href="#" target="_blank" class="w-full py-3 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold shadow-sm transition flex items-center justify-center gap-2">
                <span>Download Tanda Terima Pendaftaran (PDF)</span>
            </a>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" onclick="copySuccessTicket()" class="py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50 transition"><span id="copyTicketBtnText">Salin Tiket</span></button>
                <button type="button" onclick="trackFromSuccessModal()" class="py-2.5 rounded-xl border border-emerald-300 bg-white hover:bg-emerald-50 text-emerald-800 text-xs font-extrabold transition">Lacak Sekarang</button>
            </div>
            <button type="button" onclick="document.getElementById('successModal').classList.add('hidden')" class="text-xs font-semibold text-slate-500 hover:text-slate-800">Tutup</button>
        </div>
    </div>

    <div id="filePreviewModal" class="hidden fixed inset-0 z-[60] bg-slate-900/75 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-3xl w-full max-h-[90vh] flex flex-col overflow-hidden shadow-2xl border border-slate-200">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <h3 id="previewModalTitle" class="text-sm font-extrabold text-slate-900 truncate">Pratinjau Berkas</h3>
                    <p id="previewModalFilename" class="text-[11px] text-slate-500 truncate">-</p>
                </div>
                <button type="button" onclick="document.getElementById('filePreviewModal').classList.add('hidden')" class="p-2 rounded-xl text-slate-500 hover:bg-slate-100">✕</button>
            </div>
            <div id="previewModalBody" class="p-5 bg-slate-100 flex-1 overflow-y-auto flex items-center justify-center min-h-[340px]"></div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const LAYANAN_BY_KATEGORI = @json($layananByKategori);
    let uploadedPreviewFiles = {};
    let lastSubmittedTicket = null;
    let lastSubmittedWa = null;

    function escHtml(s){ return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

    function populateJenisLayanan(katKey) {
        const sel = document.getElementById('jenisLayanan');
        const items = LAYANAN_BY_KATEGORI[katKey] || [];
        uploadedPreviewFiles = {};
        document.getElementById('serviceInfoBox').classList.add('hidden');
        if (!items.length) {
            sel.disabled = true;
            sel.innerHTML = '<option value="">-- Pilih kategori terlebih dahulu --</option>';
            document.getElementById('dokumenUploadList').innerHTML = '<div class="p-4 rounded-xl bg-slate-50 border border-dashed border-slate-300 text-xs text-slate-500 text-center">Silakan pilih <strong>Kategori Seksi</strong> dan <strong>Jenis Layanan</strong> terlebih dahulu.</div>';
            return;
        }
        sel.disabled = false;
        sel.classList.remove('bg-slate-50');
        sel.classList.add('bg-white');
        sel.innerHTML = '<option value="">-- Pilih Jenis Layanan --</option>' + items.map(s => `<option value="${s.id}">${escHtml(s.nama)}</option>`).join('');
    }

    function onJenisLayananSelected(id) {
        const kat = document.getElementById('kategoriSeksi').value;
        const svc = (LAYANAN_BY_KATEGORI[kat] || []).find(s => String(s.id) === String(id));
        uploadedPreviewFiles = {};
        if (!svc) { document.getElementById('serviceInfoBox').classList.add('hidden'); return; }
        document.getElementById('serviceInfoBox').classList.remove('hidden');
        document.getElementById('serviceInfoTitle').textContent = svc.nama;
        document.getElementById('serviceInfoSla').textContent = 'SLA: ' + (svc.estimasi_sla || '3 Hari Kerja');
        document.getElementById('serviceInfoBiaya').textContent = svc.biaya || 'Tanpa Biaya / Gratis';
        document.getElementById('serviceInfoSyarat').innerHTML = (svc.syarat || []).map(x => `<li>${escHtml(typeof x === 'string' ? x : x.uraian)}</li>`).join('');
        document.getElementById('serviceInfoAlur').innerHTML = (svc.alur_pelayanan || []).map(x => `<li>${escHtml(typeof x === 'string' ? x : x.tahap)}</li>`).join('');
        const docs = (svc.dokumen_wajib && svc.dokumen_wajib.length) ? svc.dokumen_wajib : [{ nama_dokumen: 'Berkas Persyaratan', format: 'PDF/JPG/PNG' }];
        document.getElementById('dokumenUploadList').innerHTML = docs.map((d, i) => {
            const nama = d.nama_dokumen || d.nama || ('Dokumen ' + (i + 1));
            const fmt = d.format || 'PDF/JPG/PNG';
            return `
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="text-xs font-bold text-slate-800">${i + 1}. ${escHtml(nama)} <span class="text-rose-600">*</span></label>
                        <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200 text-[10px] font-bold text-slate-600">${escHtml(fmt)}</span>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                        <input type="file" name="dokumen[]" required accept="${fmt === 'PDF' ? '.pdf' : '.pdf,.jpg,.jpeg,.png'}" data-doc-label="${escHtml(nama)}" onchange="handleFormFileChange(${i}, this)" class="flex-1 text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-emerald-100 file:text-emerald-800 hover:file:bg-emerald-200 bg-white border border-slate-300 rounded-xl p-1.5" />
                        <button type="button" id="btnPreviewFormFile_${i}" onclick="previewFormFile(${i})" class="hidden px-3 py-2 rounded-xl bg-white border border-emerald-300 text-emerald-800 hover:bg-emerald-50 text-xs font-bold shrink-0 transition">Preview</button>
                    </div>
                </div>
            `;
        }).join('');
    }

    function handleFormFileChange(idx, input) {
        const btn = document.getElementById('btnPreviewFormFile_' + idx);
        const file = input.files && input.files[0];
        if (!file) { delete uploadedPreviewFiles[idx]; btn?.classList.add('hidden'); return; }
        if (file.size > 5 * 1024 * 1024) { showToast('Ukuran maksimal setiap berkas 5 MB.'); input.value = ''; delete uploadedPreviewFiles[idx]; btn?.classList.add('hidden'); return; }
        uploadedPreviewFiles[idx] = { label: input.dataset.docLabel || ('Dokumen ' + (idx + 1)), fileName: file.name, fileType: file.type || '', objectUrl: URL.createObjectURL(file) };
        btn?.classList.remove('hidden');
    }

    function previewFormFile(idx) {
        const doc = uploadedPreviewFiles[idx];
        if (!doc) return;
        document.getElementById('previewModalTitle').textContent = doc.label;
        document.getElementById('previewModalFilename').textContent = doc.fileName;
        const body = document.getElementById('previewModalBody');
        if (doc.fileType.startsWith('image/')) {
            body.innerHTML = `<img src="${doc.objectUrl}" alt="${escHtml(doc.fileName)}" class="max-h-[68vh] w-auto rounded-xl shadow border border-slate-200 bg-white" />`;
        } else if (doc.fileType === 'application/pdf' || /\.pdf$/i.test(doc.fileName)) {
            body.innerHTML = `<iframe src="${doc.objectUrl}" class="w-full h-[65vh] rounded-xl border border-slate-200 bg-white"></iframe>`;
        } else {
            body.innerHTML = `<div class="bg-white p-6 rounded-2xl border border-slate-200 text-xs font-bold">${escHtml(doc.fileName)}</div>`;
        }
        document.getElementById('filePreviewModal').classList.remove('hidden');
    }

    function resetPermohonanForm() {
        document.getElementById('permohonanForm')?.reset();
        document.getElementById('formErrorBox')?.classList.add('hidden');
        populateJenisLayanan('');
    }

    async function submitPermohonanForm(e) {
        e.preventDefault();
        const form = document.getElementById('permohonanForm');
        const err = document.getElementById('formErrorBox');
        const btn = document.getElementById('submitPermohonanBtn');
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        err.classList.add('hidden');
        btn.disabled = true;
        btn.textContent = 'Mengirim Permohonan...';
        try {
            const resp = await fetch(@json(route('ptsp.store')), {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: new FormData(form)
            });
            const json = await resp.json();
            if (!resp.ok || !json.success) {
                const firstErr = json.errors ? Object.values(json.errors).flat()[0] : null;
                err.textContent = firstErr || json.message || 'Gagal mengirim permohonan.';
                err.classList.remove('hidden');
                err.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }
            lastSubmittedTicket = json.data.no_tiket;
            lastSubmittedWa = json.data.no_wa;
            document.getElementById('successTicketCode').textContent = json.data.no_tiket;
            document.getElementById('successServiceMeta').textContent = `${json.data.layanan} • Estimasi SLA: ${json.data.estimasi_sla}`;
            document.getElementById('successTandaTerimaLink').href = json.data.tanda_terima_url;
            document.getElementById('copyTicketBtnText').textContent = 'Salin Tiket';
            document.getElementById('successModal').classList.remove('hidden');
            resetPermohonanForm();
        } catch (ex) {
            err.textContent = 'Gangguan koneksi saat mengirim formulir.';
            err.classList.remove('hidden');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Kirim Permohonan Sekarang';
        }
    }

    function copySuccessTicket() {
        if (!lastSubmittedTicket) return;
        try {
            const ta = document.createElement('textarea');
            ta.value = lastSubmittedTicket; ta.style.position = 'fixed'; ta.style.opacity = '0';
            document.body.appendChild(ta); ta.select(); document.execCommand('copy'); document.body.removeChild(ta);
            document.getElementById('copyTicketBtnText').textContent = 'Tersalin ✓';
            showToast('Nomor tiket berhasil disalin.');
        } catch (e) {}
    }

    function trackFromSuccessModal() {
        document.getElementById('successModal').classList.add('hidden');
        if (lastSubmittedTicket && lastSubmittedWa && typeof openTrackModal === 'function') {
            openTrackModal(lastSubmittedTicket, lastSubmittedWa);
        }
    }

    window.addEventListener('DOMContentLoaded', () => {
        const kat = document.getElementById('kategoriSeksi');
        const lay = document.getElementById('jenisLayanan');
        kat.addEventListener('change', e => populateJenisLayanan(e.target.value));
        lay.addEventListener('change', e => onJenisLayananSelected(e.target.value));
        if (kat.value) populateJenisLayanan(kat.value);
    });
</script>
@endpush