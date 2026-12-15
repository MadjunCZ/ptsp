@extends('layouts.ptsp')
@section('title', 'Form Perbaikan Berkas — ' . $permohonan->no_tiket)

@section('content')
    @php
        $docs = is_array($permohonan->dokumen_paths) ? $permohonan->dokumen_paths : [];
        $hasSpecificFlag = collect($docs)->contains(fn ($d) => ($d['status'] ?? '') === 'revision');
    @endphp
    <div class="max-w-3xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 text-xs font-bold mb-2">Form Perbaikan Permohonan</span>
                <h1 class="text-2xl font-extrabold text-slate-900">Lengkapi / Perbaiki Berkas</h1>
                <p class="text-xs text-slate-500 mt-1">Unggah berkas revisi pada tiket yang sama tanpa perlu mengajukan tiket baru.</p>
            </div>
            <a href="{{ route('ptsp.beranda') }}" class="self-start px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-600 transition">← Beranda</a>
        </div>

        <form method="POST" action="{{ $submitUrl }}" enctype="multipart/form-data" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-7 space-y-5">
            @csrf
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 space-y-2 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <strong class="text-sm font-extrabold text-rose-900">{{ $permohonan->no_tiket }}</strong>
                    <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-800 border border-rose-200 font-bold">Status: Perbaikan</span>
                </div>
                <p class="text-slate-700"><span class="text-slate-500">Layanan:</span> <strong>{{ $permohonan->seksi_label }} — {{ $permohonan->layanan->nama ?? '-' }}</strong></p>
                <p class="text-slate-700"><span class="text-slate-500">Pemohon:</span> <strong>{{ $permohonan->nama_lengkap }} ({{ $permohonan->no_wa }})</strong></p>
                <div class="pt-2 border-t border-rose-200/80">
                    <span class="block font-bold text-rose-800">Catatan Petugas:</span>
                    <p class="text-rose-900 mt-0.5 font-medium">{{ $permohonan->catatan_petugas ?: 'Mohon lengkapi berkas yang ditandai merah.' }}</p>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Perihal Permohonan (Dapat Disesuaikan)</label>
                <textarea name="perihal" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">{{ old('perihal', $permohonan->perihal) }}</textarea>
            </div>

            <div class="space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="block text-xs font-bold text-slate-700">Status &amp; Unggah Ulang Berkas Persyaratan <span class="text-rose-600">*</span></label>
                    <span class="text-[11px] font-semibold text-slate-500">Hanya unggah ulang berkas yang bertanda merah</span>
                </div>
                <div class="space-y-3">
                    @foreach ($docs as $idx => $doc)
                        @php $mustReupload = $hasSpecificFlag ? (($doc['status'] ?? '') === 'revision') : true; @endphp
                        @if (! $mustReupload)
                            <div class="p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200 text-xs space-y-1">
                                <span class="inline-block px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">✓ Berkas Sesuai (Tidak Perlu Diunggah Ulang)</span>
                                <strong class="block text-slate-900">{{ $doc['label'] ?? 'Dokumen' }}</strong>
                                <span class="block text-[11px] text-slate-500">{{ $doc['file_name'] ?? '-' }}</span>
                            </div>
                        @else
                            <div class="p-4 rounded-xl bg-rose-50/70 border border-rose-200 space-y-2 text-xs">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <strong class="text-rose-950">{{ $doc['label'] ?? 'Dokumen' }} <span class="text-rose-600">*</span></strong>
                                    <span class="px-2 py-0.5 rounded-md bg-rose-100 text-rose-800 text-[10px] font-extrabold">⚠ Wajib Unggah Ulang</span>
                                </div>
                                @if (! empty($doc['file_name']))
                                    <p class="text-[11px] text-slate-600">File sebelumnya: <span class="line-through">{{ $doc['file_name'] }}</span></p>
                                @endif
                                @if (! empty($doc['note']))
                                    <p class="text-[11px] font-semibold text-rose-800 bg-white/80 px-2.5 py-1.5 rounded-lg border border-rose-200">Catatan berkas: {{ $doc['note'] }}</p>
                                @endif
                                <input type="file" name="revisi_files[{{ $idx }}]" required accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-rose-100 file:text-rose-800 hover:file:bg-rose-200 bg-white border border-rose-300 rounded-xl p-1.5" />
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Keterangan Tambahan Pemohon (Opsional)</label>
                <input type="text" name="catatan_rev" placeholder="Contoh: Sudah diunggah ulang hasil scan terbaru yang jelas" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none" />
            </div>

            @if ($errors->any())
                <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700">{{ $errors->first() }}</div>
            @endif

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('ptsp.beranda') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50">Batal</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold shadow-sm">Kirim Berkas Perbaikan</button>
            </div>
        </form>
    </div>
@endsection