@extends('layouts.ptsp')

@section('title', 'Tautan Perbaikan Sudah Digunakan — PTSP Kemenag Kabupaten Nganjuk')

@section('content')
    @php
        $statusText = $permohonan->status_label
            ?? (\App\Models\Permohonan::statusLabel($permohonan->status ?? 1));
        $lacakDirectUrl = route('ptsp.beranda') . '?' . http_build_query([
            'lacak' => $permohonan->no_tiket,
            'no_wa' => $permohonan->no_wa,
        ]);
    @endphp

    <div class="max-w-xl w-full mx-auto px-4 py-10 sm:py-14">
        <div class="bg-white rounded-3xl border border-slate-200 shadow-sm p-6 sm:p-8 text-center space-y-5">
            <div class="w-14 h-14 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center mx-auto">
                <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
            </div>

            <div class="space-y-1.5">
                <span class="inline-block px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-extrabold uppercase tracking-wider">
                    Tautan Sudah Tidak Aktif
                </span>
                <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">
                    Berkas Perbaikan Sudah Dikirim
                </h1>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                    Tautan formulir perbaikan ini hanya berlaku untuk <strong>satu kali pengiriman</strong> dan otomatis dikunci setelah berkas revisi Anda diterima oleh sistem.
                </p>
            </div>

            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/90 text-left space-y-1.5 text-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-500">Nomor Tiket</span>
                    <strong class="font-extrabold text-emerald-900">{{ $permohonan->no_tiket }}</strong>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-500">Pemohon</span>
                    <strong class="text-slate-800">{{ $permohonan->nama_lengkap }}</strong>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-500">Status Saat Ini</span>
                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 font-bold text-[11px]">
                        {{ $statusText }}
                    </span>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-2.5 pt-1">
                <a
                    href="{{ $lacakDirectUrl }}"
                    class="w-full sm:w-auto px-5 py-3 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold shadow-sm transition"
                >
                    Lacak Progres Permohonan →
                </a>
                <a
                    href="{{ route('ptsp.beranda') }}"
                    class="w-full sm:w-auto px-5 py-3 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition"
                >
                    Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>
@endsection
