@extends('layouts.ptsp')
@section('title', 'Panduan & Alur Layanan — PTSP Kemenag Kabupaten Nganjuk')

@section('content')
    <div class="max-w-5xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <span class="text-xs font-extrabold uppercase tracking-wider text-emerald-700">Informasi Publik</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">Panduan &amp; Alur Status Layanan PTSP</h1>
                <p class="text-sm text-slate-500 mt-1">Pahami alur pengajuan, arti 5 status layanan, dan tata cara perbaikan berkas.</p>
            </div>
            <a href="{{ route('ptsp.ajukan') }}" class="self-start px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition">Mulai Ajukan Permohonan →</a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-5 gap-3">
            <div class="bg-white rounded-2xl border border-amber-200 p-4 space-y-1.5">
                <span class="inline-flex w-7 h-7 rounded-lg bg-amber-100 text-amber-800 font-extrabold text-xs items-center justify-center">1</span>
                <h2 class="text-xs font-extrabold text-slate-900">Menunggu persetujuan (Tim PTSP)</h2>
                <p class="text-[11px] text-slate-600 leading-relaxed">Permohonan masuk dan menunggu verifikasi awal Tim Pelayanan Terpadu Satu Pintu.</p>
            </div>
            <div class="bg-white rounded-2xl border border-sky-200 p-4 space-y-1.5">
                <span class="inline-flex w-7 h-7 rounded-lg bg-sky-100 text-sky-800 font-extrabold text-xs items-center justify-center">2</span>
                <h2 class="text-xs font-extrabold text-slate-900">Diterima (PTSP)</h2>
                <p class="text-[11px] text-slate-600 leading-relaxed">Berkas dinyatakan lengkap oleh PTSP dan diteruskan ke seksi/penyelenggara tujuan.</p>
            </div>
            <div class="bg-white rounded-2xl border border-indigo-200 p-4 space-y-1.5">
                <span class="inline-flex w-7 h-7 rounded-lg bg-indigo-100 text-indigo-800 font-extrabold text-xs items-center justify-center">3</span>
                <h2 class="text-xs font-extrabold text-slate-900">Dalam Proses (Seksi ....)</h2>
                <p class="text-[11px] text-slate-600 leading-relaxed">Permohonan sedang ditelaah dan diproses secara teknis oleh masing-masing seksi terkait.</p>
            </div>
            <div class="bg-white rounded-2xl border border-emerald-200 p-4 space-y-1.5">
                <span class="inline-flex w-7 h-7 rounded-lg bg-emerald-100 text-emerald-800 font-extrabold text-xs items-center justify-center">4</span>
                <h2 class="text-xs font-extrabold text-slate-900">Sudah Ditindaklanjuti</h2>
                <p class="text-[11px] text-slate-600 leading-relaxed">Layanan selesai diproses dan dokumen tindak lanjut dapat dilihat/diunduh di menu Lacak.</p>
            </div>
            <div class="bg-white rounded-2xl border border-rose-200 p-4 space-y-1.5">
                <span class="inline-flex w-7 h-7 rounded-lg bg-rose-100 text-rose-800 font-extrabold text-xs items-center justify-center">5</span>
                <h2 class="text-xs font-extrabold text-slate-900">Perbaikan</h2>
                <p class="text-[11px] text-slate-600 leading-relaxed">Berkas perlu dilengkapi. Buka tautan Form Perbaikan dari menu Lacak untuk unggah revisi.</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <h2 class="text-base font-extrabold text-slate-900">Kontak &amp; Jam Operasional PTSP Kemenag Kab. Nganjuk</h2>
            <div class="grid sm:grid-cols-3 gap-4 text-xs text-slate-600">
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70">
                    <span class="block font-bold text-slate-900 mb-1">Alamat Kantor</span>
                    Jalan Dermojoyo 22, Payaman, Kec. Nganjuk<br />Kabupaten Nganjuk, Jawa Timur
                </div>
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70">
                    <span class="block font-bold text-slate-900 mb-1">Jam Pelayanan</span>
                    Senin – Kamis: 07.30 – 16.00 WIB<br />Jumat: 07.30 – 16.30 WIB
                </div>
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70">
                    <span class="block font-bold text-slate-900 mb-1">Layanan Informasi &amp; WA</span>
                    WA Center: 0821-3233-9933<br />Email: kabnganjuk@kemenag.go.id
                </div>
            </div>
        </div>
    </div>
@endsection