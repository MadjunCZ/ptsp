@extends('layouts.ptsp')
@section('title', 'Beranda — PTSP Kemenag Kabupaten Nganjuk')

@php
    $kategoriList = [
        'SEKJEN'          => ['label' => 'SEKJEN', 'subtitle' => 'Subbag Tata Usaha & Kepegawaian', 'badge' => 'bg-slate-100 text-slate-700 border-slate-200'],
        'BIMAS_ISLAM'     => ['label' => 'BIMAS ISLAM', 'subtitle' => 'Bimbingan Masyarakat Islam & KUA', 'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-200'],
        'PENDMA'          => ['label' => 'PENDMA', 'subtitle' => 'Pendidikan Madrasah (MI/MTs/MA)', 'badge' => 'bg-sky-100 text-sky-800 border-sky-200'],
        'PAIS'            => ['label' => 'PAIS', 'subtitle' => 'Pendidikan Agama Islam Sekolah Umum', 'badge' => 'bg-amber-100 text-amber-800 border-amber-200'],
        'PD_PONTREN'      => ['label' => 'PD PONTREN', 'subtitle' => 'Pendidikan Diniyah & Pondok Pesantren', 'badge' => 'bg-violet-100 text-violet-800 border-violet-200'],
        'LAYANAN_KRISTEN' => ['label' => 'LAYANAN KRISTEN', 'subtitle' => 'Penyelenggara Bimas Kristen', 'badge' => 'bg-rose-100 text-rose-800 border-rose-200'],
        'LAYANAN_KATOLIK' => ['label' => 'LAYANAN KATOLIK', 'subtitle' => 'Penyelenggara Bimas Katolik', 'badge' => 'bg-pink-100 text-pink-800 border-pink-200'],
    ];
@endphp

@section('content')
    <section class="relative overflow-hidden bg-gradient-to-br from-emerald-900 via-emerald-800 to-teal-900 text-white">
        <div class="absolute inset-0 opacity-10 pointer-events-none" style="background-image: radial-gradient(#ffffff 1px, transparent 1px); background-size: 24px 24px;"></div>
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20 relative">
            <div class="grid lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-7 space-y-5">
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/10 border border-white/20 text-xs font-semibold text-emerald-100">
                        <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                        Kantor Kementerian Agama Kabupaten Nganjuk
                    </div>
                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-tight">
                        Pelayanan Terpadu Satu Pintu <span class="text-amber-400">Cepat, Transparan &amp; Digital</span>
                    </h1>
                    <p class="text-sm sm:text-base text-emerald-100/90 leading-relaxed max-w-2xl">
                        Ajukan berbagai layanan administrasi keagamaan dan pendidikan madrasah dari mana saja, unduh Tanda Terima Pendaftaran resmi, pantau progres posisi berkas beserta timestamp secara real-time, dan unduh dokumen tindak lanjut langsung secara daring.
                    </p>
                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <a href="{{ route('ptsp.ajukan') }}" class="px-6 py-3.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-extrabold text-sm shadow-lg shadow-black/20 transition flex items-center gap-2">
                            <span>Ajukan Permohonan</span>
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </a>
                        <button type="button" onclick="openTrackModal()" class="px-6 py-3.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/25 text-white font-bold text-sm transition flex items-center gap-2">
                            <svg class="w-4 h-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                            </svg>
                            <span>Lacak Status Layanan</span>
                        </button>
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <div class="bg-white/10 backdrop-blur-md border border-white/20 rounded-3xl p-6 space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-bold text-emerald-100 uppercase tracking-wider">Ringkasan Layanan PTSP</h2>
                            <span class="px-2.5 py-1 rounded-full bg-emerald-500/30 border border-emerald-300/30 text-[11px] font-bold text-emerald-100">Aktif 24/7</span>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="p-4 rounded-2xl bg-white/10 border border-white/15">
                                <span class="block text-2xl font-extrabold text-amber-400">{{ $totalKategori }}</span>
                                <span class="block text-xs text-emerald-100 mt-0.5">Seksi / Penyelenggara</span>
                            </div>
                            <div class="p-4 rounded-2xl bg-white/10 border border-white/15">
                                <span class="block text-2xl font-extrabold text-white">{{ $totalLayanan }}</span>
                                <span class="block text-xs text-emerald-100 mt-0.5">Jenis Layanan Aktif</span>
                            </div>
                            <div class="p-4 rounded-2xl bg-white/10 border border-white/15">
                                <span class="block text-2xl font-extrabold text-white">Rp 0</span>
                                <span class="block text-xs text-emerald-100 mt-0.5">Tanpa Biaya / Gratis</span>
                            </div>
                            <div class="p-4 rounded-2xl bg-white/10 border border-white/15">
                                <span class="block text-2xl font-extrabold text-amber-400">Real-Time</span>
                                <span class="block text-xs text-emerald-100 mt-0.5">Pelacakan &amp; Tanda Terima</span>
                            </div>
                        </div>
                        <div class="pt-1 text-xs text-emerald-100/85 flex items-center gap-2">
                            <span>Coba demo lacak tiket: <button type="button" onclick="openTrackModal('PTSP-NGJ-2026-4821','081234567890')" class="underline font-bold text-amber-300 hover:text-white">PTSP-NGJ-2026-4821</button></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 space-y-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <span class="text-xs font-extrabold uppercase tracking-wider text-emerald-700">Unit Kerja &amp; Seksi</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">7 Kategori Layanan Tersedia</h2>
                <p class="text-sm text-slate-500 mt-1">Pilih unit seksi di bawah ini untuk langsung menuju formulir pengajuan layanan.</p>
            </div>
            <a href="{{ route('ptsp.panduan') }}" class="text-sm font-bold text-emerald-700 hover:text-emerald-900 flex items-center gap-1 transition">Lihat Panduan &amp; Alur Status →</a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($kategoriList as $kode => $meta)
                <div class="bg-white rounded-2xl border border-slate-200/90 p-5 hover:border-emerald-400 hover:shadow-md transition flex flex-col justify-between gap-4">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-1 rounded-lg border text-[11px] font-extrabold {{ $meta['badge'] }}">{{ $meta['label'] }}</span>
                            <span class="text-xs font-bold text-slate-500">{{ $kategoriCounts[$kode] ?? 0 }} Layanan</span>
                        </div>
                        <h3 class="text-sm font-extrabold text-slate-900">{{ $meta['subtitle'] }}</h3>
                    </div>
                    <a href="{{ route('ptsp.ajukan', ['kategori' => $kode]) }}" class="block w-full text-center py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-700 text-emerald-800 hover:text-white text-xs font-bold transition">
                        Ajukan Layanan {{ $meta['label'] }} →
                    </a>
                </div>
            @endforeach
        </div>
    </section>
@endsection