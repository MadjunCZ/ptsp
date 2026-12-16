@extends('layouts.ptsp')

@section('title', 'Lengkapi / Perbaiki Berkas — PTSP Kemenag Kabupaten Nganjuk')

@php
    if (! isset($submitUrl) && isset($permohonan)) {
        $__storeParams = ['no_tiket' => $permohonan->no_tiket];
        if ($permohonan->updated_at) {
            $__storeParams['v'] = $permohonan->updated_at->timestamp;
        }
        $submitUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'ptsp.perbaikan.store',
            now()->addDays(2),
            $__storeParams
        );
    }

    $seksiLabel = str_replace('_', ' ', (string) ($permohonan->layanan?->kategori_seksi ?? 'PTSP'));
    $statusTujuanCode = $statusKembali ?? $permohonan->resolveStatusSebelumPerbaikan();
    $statusTujuanLabel = \App\Models\Permohonan::statusLabel($statusTujuanCode, $seksiLabel);

    $dokumenList = is_array($permohonan->dokumen_paths) ? $permohonan->dokumen_paths : [];
    $hasSpecificRevision = collect($dokumenList)->contains(fn ($d) => ($d['status'] ?? '') === 'revision');
@endphp

@section('content')
    <div class="max-w-3xl w-full mx-auto px-3 sm:px-4 py-6 sm:py-8">
        {{-- Header Halaman --}}
        <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 text-xs font-bold mb-2">
                    Form Perbaikan Permohonan
                </span>
                <h1 class="text-2xl font-extrabold text-slate-900">Lengkapi / Perbaiki Berkas</h1>
                <p class="text-xs text-slate-500 mt-1">
                    Unggah berkas revisi pada tiket yang sama tanpa perlu mengajukan tiket baru.
                </p>
            </div>
            <a
                href="{{ route('ptsp.beranda') }}"
                class="self-start px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-600 transition"
            >
                ← Beranda
            </a>
        </div>

        {{-- Form Perbaikan Berkas --}}
        <form
            id="revisionForm"
            action="{{ $submitUrl }}"
            method="POST"
            enctype="multipart/form-data"
            onsubmit="submitRevisionForm(event)"
            class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-7 space-y-5"
        >
            @csrf

            {{-- Ringkasan Tiket & Catatan Petugas --}}
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 space-y-2 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="font-extrabold text-rose-900 text-sm">{{ $permohonan->no_tiket }}</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-800 border border-rose-200 font-bold">
                        Status: Perbaikan
                    </span>
                </div>
                <p class="text-slate-700">
                    <span class="text-slate-500">Layanan:</span>
                    <strong>{{ $seksiLabel }} — {{ $permohonan->layanan?->nama ?? '-' }}</strong>
                </p>
                <p class="text-slate-700">
                    <span class="text-slate-500">Pemohon:</span>
                    <strong>{{ $permohonan->nama_lengkap }} ({{ $permohonan->no_wa }})</strong>
                </p>
                <p class="text-slate-700">
                    <span class="text-slate-500">Status Setelah Dikirim:</span>
                    <strong class="text-emerald-800">{{ $statusTujuanLabel }}</strong>
                </p>
                <div class="pt-2 border-t border-rose-200/80">
                    <span class="block font-bold text-rose-800">Catatan Petugas:</span>
                    <p class="text-rose-900 mt-0.5 font-medium">
                        {{ $permohonan->catatan_petugas ?: 'Mohon lengkapi berkas yang ditandai merah di bawah ini.' }}
                    </p>
                </div>
            </div>

            {{-- Perihal Permohonan --}}
            <div>
                <label for="revFormPerihal" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Perihal Permohonan (Dapat Disesuaikan)
                </label>
                <textarea
                    id="revFormPerihal"
                    name="perihal"
                    rows="2"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none"
                >{{ $permohonan->perihal }}</textarea>
            </div>

            {{-- Daftar Berkas Persyaratan --}}
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="block text-xs font-bold text-slate-700">
                        Status &amp; Unggah Ulang Berkas Persyaratan <span class="text-rose-600">*</span>
                    </label>
                    <span class="text-[11px] font-semibold text-slate-500">
                        Format PDF / JPG / PNG (maks. 5 MB per berkas)
                    </span>
                </div>

                @forelse ($dokumenList as $idx => $doc)
                    @php
                        $mustReupload = $hasSpecificRevision
                            ? (($doc['status'] ?? '') === 'revision')
                            : true;
                        $existingUrl = ! empty($doc['path'])
                            ? \App\Support\SecureFileUrl::preview($doc['path'], $doc['label'] ?? 'Dokumen Persyaratan')
                            : null;
                    @endphp

                    @if (! $mustReupload)
                        <div class="p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                            <div>
                                <span class="inline-block px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800 text-[10px] font-extrabold mb-1">
                                    ✓ Berkas Sesuai (Tidak Perlu Diunggah Ulang)
                                </span>
                                <strong class="block text-slate-900">{{ $doc['label'] ?? 'Dokumen Persyaratan' }}</strong>
                                <span class="text-[11px] text-slate-500">{{ $doc['file_name'] ?? '-' }}</span>
                            </div>
                            @if ($existingUrl)
                                <a
                                    href="{{ $existingUrl }}"
                                    target="_blank"
                                    class="px-3 py-1.5 rounded-lg bg-white border border-emerald-200 text-emerald-800 font-bold hover:bg-emerald-100 transition"
                                >
                                    Preview
                                </a>
                            @endif
                        </div>
                    @else
                        <div class="p-4 rounded-xl bg-rose-50/70 border border-rose-200 space-y-2 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <strong class="text-rose-950">
                                    {{ $doc['label'] ?? 'Dokumen Persyaratan' }} <span class="text-rose-600">*</span>
                                </strong>
                                <span class="px-2 py-0.5 rounded-md bg-rose-100 text-rose-800 text-[10px] font-extrabold">
                                    ⚠ Wajib Unggah Ulang
                                </span>
                            </div>

                            @if (! empty($doc['file_name']))
                                <p class="text-[11px] text-slate-600">
                                    File sebelumnya: <span class="line-through">{{ $doc['file_name'] }}</span>
                                </p>
                            @endif

                            @if (! empty($doc['note']))
                                <p class="text-[11px] font-semibold text-rose-800 bg-white/80 px-2.5 py-1.5 rounded-lg border border-rose-200">
                                    Catatan berkas: {{ $doc['note'] }}
                                </p>
                            @endif

                            <div class="flex flex-col sm:flex-row sm:items-center gap-2 pt-1">
                                <input
                                    type="file"
                                    name="dokumen_revisi[{{ $idx }}]"
                                    required
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    data-doc-label="{{ $doc['label'] ?? 'Berkas Perbaikan' }}"
                                    onchange="handleRevFileChange({{ $idx }}, this)"
                                    class="rev-file-input flex-1 text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-rose-100 file:text-rose-800 hover:file:bg-rose-200 bg-white border border-rose-300 rounded-xl p-1.5"
                                />
                                <button
                                    type="button"
                                    id="btnPreviewRevFile_{{ $idx }}"
                                    onclick="previewRevUploadedFile({{ $idx }})"
                                    class="hidden px-3 py-2 rounded-xl bg-white border border-emerald-300 text-emerald-800 font-bold hover:bg-emerald-50 shrink-0 transition"
                                >
                                    Preview Baru
                                </button>
                            </div>
                        </div>
                    @endif
                @empty
                    <div class="p-4 rounded-xl bg-rose-50/70 border border-rose-200 space-y-2 text-xs">
                        <strong class="text-rose-950 block">Berkas Perbaikan <span class="text-rose-600">*</span></strong>
                        <input
                            type="file"
                            name="dokumen_revisi[0]"
                            required
                            accept=".pdf,.jpg,.jpeg,.png"
                            data-doc-label="Berkas Perbaikan"
                            onchange="handleRevFileChange(0, this)"
                            class="rev-file-input w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-rose-100 file:text-rose-800 hover:file:bg-rose-200 bg-white border border-rose-300 rounded-xl p-1.5"
                        />
                    </div>
                @endforelse
            </div>

            {{-- Keterangan Tambahan Pemohon --}}
            <div>
                <label for="revFormNoteInput" class="block text-xs font-bold text-slate-700 mb-1.5">
                    Keterangan Tambahan Pemohon (Opsional)
                </label>
                <input
                    id="revFormNoteInput"
                    name="keterangan_pemohon"
                    type="text"
                    maxlength="500"
                    placeholder="Contoh: Sudah melampirkan scan KTP dan surat pengantar terbaru yang jelas."
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none"
                />
            </div>

            <div id="revFormError" class="hidden p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700"></div>

            <div class="flex justify-end gap-3 pt-2">
                <a
                    href="{{ route('ptsp.beranda') }}"
                    class="px-5 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50 transition"
                >
                    Batal
                </a>
                <button
                    id="submitRevisionBtn"
                    type="submit"
                    class="px-6 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold shadow-sm transition disabled:opacity-60"
                >
                    Kirim Berkas Perbaikan
                </button>
            </div>
        </form>
    </div>

    {{-- Modal Preview Berkas Baru Sebelum Submit --}}
    <div id="revPreviewModal" class="hidden fixed inset-0 z-[60] bg-slate-900/75 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-3xl w-full max-h-[90vh] flex flex-col overflow-hidden shadow-2xl border border-slate-200">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <h3 id="revPreviewTitle" class="text-sm font-extrabold text-slate-900 truncate">Pratinjau Berkas</h3>
                    <p id="revPreviewFilename" class="text-[11px] text-slate-500 truncate">-</p>
                </div>
                <button
                    type="button"
                    onclick="document.getElementById('revPreviewModal').classList.add('hidden')"
                    class="p-2 rounded-xl text-slate-500 hover:bg-slate-100"
                >
                    ✕
                </button>
            </div>
            <div id="revPreviewBody" class="p-5 bg-slate-100 flex-1 overflow-y-auto flex items-center justify-center min-h-[340px]"></div>
        </div>
    </div>

    {{-- Pop-Up / Modal Notifikasi Berhasil Kirim Berkas Perbaikan --}}
    <div
        id="revSuccessModal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="revSuccessTitle"
        class="hidden fixed inset-0 z-[70] bg-slate-900/65 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto"
    >
        <div class="bg-white rounded-3xl max-w-md w-full p-6 sm:p-7 text-center space-y-4 shadow-2xl border border-slate-200 my-auto">
            <div class="w-16 h-16 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center mx-auto shadow-xs">
                <svg class="w-9 h-9" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </div>

            <div class="space-y-1.5">
                <span class="inline-block px-3 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-extrabold uppercase tracking-wider">
                    Perbaikan Diterima Sistem
                </span>
                <h2 id="revSuccessTitle" class="text-lg sm:text-xl font-extrabold text-slate-900">
                    Berkas Perbaikan Berhasil Dikirim!
                </h2>
                <p id="revSuccessMessage" class="text-xs text-slate-600 leading-relaxed">
                    Terima kasih, berkas revisi Anda telah kami terima dan diteruskan kembali ke petugas untuk diproses.
                </p>
            </div>

            <div class="p-4 rounded-2xl bg-emerald-50/80 border border-emerald-200 text-left space-y-2 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-600">Nomor Tiket</span>
                    <strong id="revSuccessTicket" class="font-extrabold text-emerald-950">{{ $permohonan->no_tiket }}</strong>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-600">Status Terbaru</span>
                    <span id="revSuccessStatus" class="px-2.5 py-0.5 rounded-full bg-white border border-emerald-200 text-emerald-800 font-bold text-[11px] text-right">
                        {{ $statusTujuanLabel }}
                    </span>
                </div>
                <div class="pt-2 border-t border-emerald-200/80 flex items-start gap-2 text-[11px] text-amber-900">
                    <span class="font-extrabold shrink-0">&#128274;</span>
                    <span>Tautan form perbaikan ini otomatis terkunci setelah pengiriman agar data Anda tetap aman.</span>
                </div>
            </div>

            <div class="space-y-2 pt-1">
                <a
                    id="revSuccessTrackBtn"
                    href="{{ route('ptsp.beranda') }}"
                    class="w-full py-3 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold shadow-sm transition flex items-center justify-center gap-1.5"
                >
                    <span>Lacak Progres Permohonan</span>
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                    </svg>
                </a>
                <a
                    href="{{ route('ptsp.beranda') }}"
                    class="w-full py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition block"
                >
                    Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const REVISION_SUBMIT_URL = @json($submitUrl);
    const revDraftFiles = {};

    function handleRevFileChange(idx, input) {
        const btn = document.getElementById('btnPreviewRevFile_' + idx);
        const file = input.files && input.files[0];

        if (!file) {
            delete revDraftFiles[idx];
            if (btn) btn.classList.add('hidden');
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            showToast('Ukuran berkas perbaikan maksimal 5 MB.');
            input.value = '';
            delete revDraftFiles[idx];
            if (btn) btn.classList.add('hidden');
            return;
        }

        revDraftFiles[idx] = {
            label: input.dataset.docLabel || ('Berkas Perbaikan ' + (idx + 1)),
            fileName: file.name,
            fileType: file.type || 'application/octet-stream',
            objectUrl: URL.createObjectURL(file)
        };

        if (btn) btn.classList.remove('hidden');
    }

    function previewRevUploadedFile(idx) {
        const doc = revDraftFiles[idx];
        if (!doc) return;

        document.getElementById('revPreviewTitle').textContent = doc.label;
        document.getElementById('revPreviewFilename').textContent = doc.fileName;
        const body = document.getElementById('revPreviewBody');

        if ((doc.fileType || '').startsWith('image/')) {
            body.innerHTML = `<img src="${doc.objectUrl}" alt="${doc.fileName}" class="max-h-[68vh] w-auto rounded-xl shadow border border-slate-200 bg-white" />`;
        } else if (doc.fileType === 'application/pdf' || /\.pdf$/i.test(doc.fileName)) {
            body.innerHTML = `<iframe src="${doc.objectUrl}" class="w-full h-[65vh] rounded-xl border border-slate-200 bg-white"></iframe>`;
        } else {
            body.innerHTML = `<div class="bg-white p-6 rounded-2xl border border-slate-200 text-center text-xs font-bold text-slate-800">${doc.fileName}</div>`;
        }

        document.getElementById('revPreviewModal').classList.remove('hidden');
    }

    async function submitRevisionForm(event) {
        event.preventDefault();

        const form = document.getElementById('revisionForm');
        const errBox = document.getElementById('revFormError');
        const submitBtn = document.getElementById('submitRevisionBtn');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        errBox.classList.add('hidden');

        // Validasi di sisi browser bahwa seluruh input file yang wajib sudah dipilih
        const requiredInputs = form.querySelectorAll('input[type="file"][required]');
        for (const inp of requiredInputs) {
            if (!inp.files || inp.files.length === 0) {
                errBox.textContent = 'Mohon pilih seluruh berkas perbaikan yang bertanda merah sebelum mengirim.';
                errBox.classList.remove('hidden');
                inp.focus();
                return;
            }
        }

        submitBtn.disabled = true;
        submitBtn.textContent = 'Mengirim Berkas Perbaikan...';
        let isSubmittedSuccess = false;

        try {
            const formData = new FormData(form);
            const response = await fetch(REVISION_SUBMIT_URL, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: formData
            });

            if (response.status === 410) {
                window.location.reload();
                return;
            }

            const payload = await response.json();

            if (!response.ok || !payload.success) {
                let message = payload.message || 'Gagal mengirim berkas perbaikan. Periksa kembali file yang dipilih.';
                if (payload.errors) {
                    const firstErrors = Object.values(payload.errors).flat();
                    if (firstErrors.length) message = firstErrors[0];
                }
                errBox.textContent = message;
                errBox.classList.remove('hidden');
                errBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }

            isSubmittedSuccess = true;
            const redirectUrl = payload.data && payload.data.redirect_url
                ? payload.data.redirect_url
                : @json(route('ptsp.beranda'));

            if (payload.data && payload.data.no_tiket) {
                document.getElementById('revSuccessTicket').textContent = payload.data.no_tiket;
            }
            if (payload.data && payload.data.status_label) {
                document.getElementById('revSuccessStatus').textContent = payload.data.status_label;
            }
            if (payload.message) {
                document.getElementById('revSuccessMessage').textContent = payload.message;
            }
            document.getElementById('revSuccessTrackBtn').href = redirectUrl;
            document.getElementById('revSuccessModal').classList.remove('hidden');

            submitBtn.textContent = 'Berkas Perbaikan Terkirim ✓';
            showToast(payload.message || 'Berkas perbaikan berhasil dikirim!');
        } catch (error) {
            errBox.textContent = 'Terjadi gangguan koneksi saat mengunggah berkas perbaikan. Silakan coba kembali.';
            errBox.classList.remove('hidden');
        } finally {
            if (!isSubmittedSuccess) {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Kirim Berkas Perbaikan';
            }
        }
    }
</script>
@endpush
