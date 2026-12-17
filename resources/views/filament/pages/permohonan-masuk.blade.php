@php
    $isOp = $this->isOperatorSeksiOnly();
    $counts = $this->statusCounts;
    $items = $this->permohonans;
    $selected = $this->selectedPermohonan;

    $seksiOptions = \App\Models\KategoriSeksi::optionsMap();

    $hasActiveFilter = trim($search) !== ''
        || $statusFilter !== 'ALL'
        || (! $isOp && $seksiFilter !== 'ALL');
@endphp

<x-filament-panels::page>
    <style>
        /* ==================== STYLING MANDIRI MENU PERMOHONAN MASUK (SESUAI TEMPLATE) ==================== */
        .pm-wrap {
            display: flex;
            flex-direction: column;
            gap: 16px;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            color: #1e293b;
        }
        /* 1. Grid 5 Kartu KPI Status */
        .pm-kpi-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 12px;
        }
        @media (max-width: 960px) {
            .pm-kpi-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        .pm-kpi-card {
            display: block;
            width: 100%;
            text-align: left;
            background: #ffffff;
            border-radius: 12px;
            padding: 13px 14px;
            border: 1px solid #e2e8f0;
            cursor: pointer;
            transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        }
        .pm-kpi-card:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.06);
        }

        /* 2. Card Utama Tabel & Toolbar */
        .pm-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        .pm-toolbar {
            padding: 14px 16px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            justify-content: space-between;
            background: #ffffff;
        }
        .pm-input,
        .pm-select {
            padding: 8px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            font-size: 12px;
            background-color: #ffffff;
            color: #0f172a;
            outline: none;
            line-height: 1.4;
        }
        .pm-input:focus,
        .pm-select:focus {
            border-color: #10b981;
            box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.2);
        }

        /* 3. Tabel 5 Kolom */
        .pm-table-wrap {
            width: 100%;
            overflow-x: auto;
        }
        .pm-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 12px;
        }
        .pm-table thead {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
        }
        .pm-table th {
            padding: 11px 16px;
            font-size: 10px;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            white-space: nowrap;
        }
        .pm-table td {
            padding: 13px 16px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: top;
        }
        .pm-table tbody tr:hover td {
            background: rgba(248, 250, 252, 0.85);
        }
        .pm-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 6px;
            border: 1px solid transparent;
            font-size: 10px;
            font-weight: 700;
            line-height: 1.4;
        }
        .pm-pill {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 9999px;
            border: 1px solid transparent;
            font-size: 11px;
            font-weight: 700;
            line-height: 1.4;
        }

        /* 4. Tombol & Footer Pagination */
        .pm-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 11px;
            font-weight: 700;
            border: 1px solid transparent;
            cursor: pointer;
            text-decoration: none;
            transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
            line-height: 1.3;
        }
        .pm-btn-emerald {
            background: #047857;
            color: #ffffff;
        }
        .pm-btn-emerald:hover {
            background: #065f46;
        }
        .pm-btn-outline {
            background: #ffffff;
            color: #334155;
            border-color: #cbd5e1;
        }
        .pm-btn-outline:hover {
            background: #f8fafc;
        }
        .pm-footer {
            padding: 12px 16px;
            background: rgba(248, 250, 252, 0.75);
            border-top: 1px solid #e2e8f0;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 12px;
        }

        /* 5. Modal Detail Permohonan (Overlay Tengah Layar) */
        .pm-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 60;
            background: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(2px);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            overflow-y: auto;
        }
        .pm-modal {
            background: #ffffff;
            border-radius: 22px;
            width: 100%;
            max-width: 680px;
            max-height: 90vh;
            overflow-y: auto;
            border: 1px solid #e2e8f0;
            box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.28);
            padding: 20px 24px;
            margin: auto;
        }
        .pm-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }
        @media (max-width: 640px) {
            .pm-grid-2 {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="pm-wrap">
        {{-- ==================== 1. KARTU KPI 5 STATUS (SESUAI TEMPLATE) ==================== --}}
        <div class="pm-kpi-grid" @if($isOp) style="grid-template-columns:repeat(4,minmax(0,1fr));" @endif>
            @if (! $isOp)
                <button
                    type="button"
                    wire:click="filterByStatus('1')"
                    class="pm-kpi-card"
                    style="background:#ffffff;border:1px solid {{ $statusFilter === '1' ? '#f59e0b' : '#fde68a' }};{{ $statusFilter === '1' ? 'box-shadow:0 0 0 2px rgba(245,158,11,.22);' : '' }}"
                >
                    <span style="display:block;font-size:11px;font-weight:700;color:#b45309;">1. Menunggu PTSP</span>
                    <span style="display:block;font-size:24px;font-weight:800;color:#92400e;margin-top:4px;line-height:1.15;">{{ $counts[1] ?? 0 }}</span>
                </button>
            @endif

            <button
                type="button"
                wire:click="filterByStatus('2')"
                class="pm-kpi-card"
                style="background:#ffffff;border:1px solid {{ $statusFilter === '2' ? '#0284c7' : '#bae6fd' }};{{ $statusFilter === '2' ? 'box-shadow:0 0 0 2px rgba(2,132,199,.22);' : '' }}"
            >
                <span style="display:block;font-size:11px;font-weight:700;color:#0369a1;">2. Diterima PTSP</span>
                <span style="display:block;font-size:24px;font-weight:800;color:#075985;margin-top:4px;line-height:1.15;">{{ $counts[2] ?? 0 }}</span>
            </button>

            <button
                type="button"
                wire:click="filterByStatus('3')"
                class="pm-kpi-card"
                style="background:#ffffff;border:1px solid {{ $statusFilter === '3' ? '#4f46e5' : '#c7d2fe' }};{{ $statusFilter === '3' ? 'box-shadow:0 0 0 2px rgba(79,70,229,.22);' : '' }}"
            >
                <span style="display:block;font-size:11px;font-weight:700;color:#4338ca;">3. Dalam Proses</span>
                <span style="display:block;font-size:24px;font-weight:800;color:#3730a3;margin-top:4px;line-height:1.15;">{{ $counts[3] ?? 0 }}</span>
            </button>

            <button
                type="button"
                wire:click="filterByStatus('4')"
                class="pm-kpi-card"
                style="background:#ffffff;border:1px solid {{ $statusFilter === '4' ? '#059669' : '#a7f3d0' }};{{ $statusFilter === '4' ? 'box-shadow:0 0 0 2px rgba(5,150,105,.22);' : '' }}"
            >
                <span style="display:block;font-size:11px;font-weight:700;color:#047857;">4. Ditindaklanjuti</span>
                <span style="display:block;font-size:24px;font-weight:800;color:#065f46;margin-top:4px;line-height:1.15;">{{ $counts[4] ?? 0 }}</span>
            </button>

            <button
                type="button"
                wire:click="filterByStatus('5')"
                class="pm-kpi-card"
                style="background:#ffffff;border:1px solid {{ $statusFilter === '5' ? '#e11d48' : '#fecdd3' }};{{ $statusFilter === '5' ? 'box-shadow:0 0 0 2px rgba(225,29,72,.22);' : '' }}"
            >
                <span style="display:block;font-size:11px;font-weight:700;color:#be123c;">5. Perbaikan</span>
                <span style="display:block;font-size:24px;font-weight:800;color:#9f1239;margin-top:4px;line-height:1.15;">{{ $counts[5] ?? 0 }}</span>
            </button>
        </div>

        {{-- ==================== 2. TOOLBAR FILTER & TABEL PERMOHONAN ==================== --}}
        <div class="pm-card">
            <div class="pm-toolbar">
                {{-- Pencarian --}}
                <div style="position:relative;flex:1;min-width:240px;max-width:440px;">
                    <svg style="width:16px;height:16px;color:#94a3b8;position:absolute;left:11px;top:50%;transform:translateY(-50%);pointer-events:none;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                    </svg>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari No. Tiket, Nama Pemohon, WA, atau Layanan..."
                        class="pm-input"
                        style="width:100%;padding-left:34px;"
                    />
                </div>

                {{-- Filter Seksi & Filter Status --}}
                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
                    <select
                        wire:model.live="seksiFilter"
                        @disabled($isOp)
                        class="pm-select"
                        style="font-weight:600;{{ $isOp ? 'opacity:0.75;cursor:not-allowed;' : '' }}"
                    >
                        <option value="ALL">Semua Seksi</option>
                        @foreach ($seksiOptions as $kode => $label)
                            <option value="{{ $kode }}">{{ $label }}</option>
                        @endforeach
                    </select>

                    <select wire:model.live="statusFilter" class="pm-select" style="font-weight:600;">
                        <option value="ALL">Semua Status</option>
                        @if (! $isOp)
                            <option value="1">1. Menunggu persetujuan (Tim PTSP)</option>
                        @endif
                        <option value="2">2. Diterima (PTSP)</option>
                        <option value="3">3. Dalam Proses (Seksi)</option>
                        <option value="4">4. Sudah Ditindaklanjuti</option>
                        <option value="5">5. Perbaikan</option>
                    </select>

                    @if ($hasActiveFilter)
                        <button type="button" wire:click="resetFilters" class="pm-btn pm-btn-outline" style="padding:7px 10px;">
                            Reset
                        </button>
                    @endif
                </div>
            </div>

            {{-- Tabel 5 Kolom Sesuai Template --}}
            <div class="pm-table-wrap">
                <table class="pm-table">
                    <thead>
                        <tr>
                            <th>No. Tiket &amp; Waktu</th>
                            <th>Pemohon</th>
                            <th>Seksi &amp; Jenis Layanan</th>
                            <th>Status &amp; Tindak Lanjut</th>
                            <th style="text-align:right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $app)
                            @php
                                $katMeta     = $this->getSeksiBadgeMeta($app->layanan?->kategori_seksi);
                                $statusInt   = (int) ($app->status ?? 1);
                                $docsList    = is_array($app->dokumen_paths) ? $app->dokumen_paths : [];
                                $hasRevised  = collect($docsList)->contains(fn ($d) => ($d['status'] ?? '') === 'revised');
                            @endphp
                            <tr wire:key="pm-row-{{ $app->id }}">
                                {{-- Kolom 1: No. Tiket & Waktu --}}
                                <td style="white-space:nowrap;">
                                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                        <strong style="color:#064e3b;font-weight:800;font-size:12px;">{{ $app->no_tiket }}</strong>
                                        @if ($hasRevised)
                                            <span style="padding:1px 6px;border-radius:4px;background:#fef3c7;color:#78350f;border:1px solid #fcd34d;font-size:10px;font-weight:800;">
                                                &#9733; Revisi Masuk
                                            </span>
                                        @endif
                                    </div>
                                    <span style="display:block;font-size:11px;color:#64748b;margin-top:2px;">
                                        {{ $app->created_at?->translatedFormat('d M Y, H:i') }} WIB
                                    </span>
                                </td>

                                {{-- Kolom 2: Pemohon --}}
                                <td>
                                    <strong style="display:block;color:#0f172a;font-weight:700;">{{ $app->nama_lengkap }}</strong>
                                    <span style="display:block;font-size:11px;color:#64748b;margin-top:2px;">
                                        {{ $app->no_wa }} &bull; {{ $app->asal_instansi ?: 'Perorangan' }}
                                    </span>
                                </td>

                                {{-- Kolom 3: Seksi & Jenis Layanan --}}
                                <td>
                                    <span class="pm-badge" style="{{ $katMeta['style'] }}margin-bottom:4px;">
                                        {{ $katMeta['label'] }}
                                    </span>
                                    <span style="display:block;color:#1e293b;font-weight:600;max-width:300px;line-height:1.35;">
                                        {{ $app->layanan?->nama ?? '-' }}
                                    </span>
                                </td>

                                {{-- Kolom 4: Status & Tindak Lanjut --}}
                                <td>
                                    <select
                                        wire:key="pm-status-{{ $app->id }}-{{ $statusInt }}"
                                        wire:change="updateStatusInline({{ $app->id }}, $event.target.value)"
                                        class="pm-select pm-status-select"
                                        data-status-code="{{ $statusInt }}"
                                        style="padding:5px 24px 5px 10px;border-radius:8px;border-width:1px;border-style:solid;font-size:11px;font-weight:700;cursor:pointer;{{ $this->statusBadgeStyle($statusInt) }}"
                                    >
                                        @if (! $isOp)
                                            <option value="1" @selected($statusInt === 1) style="background-color:#ffffff;color:#0f172a;font-weight:600;">
                                                1. Menunggu persetujuan (Tim PTSP)
                                            </option>
                                        @endif
                                        <option value="2" @selected($statusInt === 2) style="background-color:#ffffff;color:#0f172a;font-weight:600;">
                                            2. Diterima (PTSP)
                                        </option>
                                        <option value="3" @selected($statusInt === 3) style="background-color:#ffffff;color:#0f172a;font-weight:600;">
                                            3. Dalam Proses (Seksi {{ $katMeta['label'] }})
                                        </option>
                                        <option value="4" @selected($statusInt === 4) style="background-color:#ffffff;color:#0f172a;font-weight:600;">
                                            4. Sudah Ditindaklanjuti
                                        </option>
                                        <option value="5" @selected($statusInt === 5) style="background-color:#ffffff;color:#0f172a;font-weight:600;">
                                            5. Perbaikan
                                        </option>
                                    </select>

                                    @if (! empty($app->dokumen_hasil_path))
                                        <span style="display:block;font-size:10px;font-weight:700;color:#047857;margin-top:5px;">
                                            &#10003; Dokumen hasil terunggah
                                        </span>
                                    @endif
                                </td>

                                {{-- Kolom 5: Aksi --}}
                                <td style="text-align:right;white-space:nowrap;">
                                    <button
                                        type="button"
                                        wire:click="openDetailModal({{ $app->id }})"
                                        class="pm-btn pm-btn-emerald"
                                        style="padding:6px 12px;font-size:11px;"
                                    >
                                        Detail
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="padding:40px 16px;text-align:center;font-size:12px;color:#64748b;">
                                    Tidak ada data permohonan yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- ==================== 3. FOOTER PAGINATION (SESUAI TEMPLATE) ==================== --}}
            <div class="pm-footer">
                <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
                    <span style="color:#475569;font-weight:500;">
                        Menampilkan {{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} dari {{ $items->total() }} permohonan
                    </span>
                    <select wire:model.live="perPage" class="pm-select" style="padding:4px 10px;border-radius:8px;font-weight:600;">
                        <option value="5">5 / halaman</option>
                        <option value="10">10 / halaman</option>
                        <option value="25">25 / halaman</option>
                    </select>
                </div>

                <div style="display:flex;align-items:center;gap:4px;flex-wrap:wrap;justify-content:center;">
                    <button
                        type="button"
                        wire:click="previousPage"
                        @disabled($items->onFirstPage())
                        class="pm-btn pm-btn-outline"
                        style="{{ $items->onFirstPage() ? 'opacity:0.4;cursor:not-allowed;' : '' }}"
                    >
                        Sebelumnya
                    </button>

                    @for ($p = 1; $p <= max(1, $items->lastPage()); $p++)
                        <button
                            type="button"
                            wire:click="gotoPage({{ $p }})"
                            class="pm-btn {{ $p === $items->currentPage() ? 'pm-btn-emerald' : 'pm-btn-outline' }}"
                            style="width:32px;height:32px;padding:0;"
                        >
                            {{ $p }}
                        </button>
                    @endfor

                    <button
                        type="button"
                        wire:click="nextPage"
                        @disabled(! $items->hasMorePages())
                        class="pm-btn pm-btn-outline"
                        style="{{ ! $items->hasMorePages() ? 'opacity:0.4;cursor:not-allowed;' : '' }}"
                    >
                        Berikutnya
                    </button>
                </div>
            </div>
        </div>

        {{-- ==================== 4. MODAL DETAIL PERMOHONAN (SESUAI TEMPLATE) ==================== --}}
        @if ($showDetailModal && $selected)
            @php
                $selKatMeta = $this->getSeksiBadgeMeta($selected->layanan?->kategori_seksi);
                $riwayatList = array_reverse(is_array($selected->riwayat_status) ? $selected->riwayat_status : []);
                $flaggedDocs = array_filter($detailDocs, static fn ($d) => ($d['status'] ?? '') === 'revision');
            @endphp
            <div class="pm-modal-backdrop" wire:click.self="closeDetailModal">
                <div class="pm-modal" style="display:flex;flex-direction:column;gap:16px;">
                    {{-- Header Modal --}}
                    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding-bottom:12px;border-bottom:1px solid #f1f5f9;">
                        <div>
                            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                <h2 style="margin:0;font-size:16px;font-weight:800;color:#064e3b;">{{ $selected->no_tiket }}</h2>
                                <span class="pm-pill" style="border-width:1px;border-style:solid;{{ $this->statusBadgeStyle($selected->status) }}">
                                    {{ $selected->status_label }}
                                </span>
                            </div>
                            <p style="margin:4px 0 0 0;font-size:12px;font-weight:600;color:#475569;">
                                {{ $selKatMeta['label'] }} — {{ $selected->layanan?->nama ?? '-' }}
                            </p>
                        </div>
                        <button
                            type="button"
                            wire:click="closeDetailModal"
                            style="padding:6px 10px;border-radius:10px;border:none;background:transparent;color:#94a3b8;font-size:14px;font-weight:700;cursor:pointer;"
                        >
                            &#10005;
                        </button>
                    </div>

                    {{-- Informasi Pemohon & Surat --}}
                    <div class="pm-grid-2" style="background:#f8fafc;padding:14px;border-radius:16px;border:1px solid #e2e8f0;font-size:12px;gap:12px;">
                        <div>
                            <span style="display:block;font-size:11px;color:#64748b;">Nama Pemohon</span>
                            <strong style="color:#0f172a;">{{ $selected->nama_lengkap }}</strong>
                        </div>
                        <div>
                            <span style="display:block;font-size:11px;color:#64748b;">No. WhatsApp</span>
                            <strong style="color:#0f172a;">{{ $selected->no_wa }}</strong>
                        </div>
                        <div>
                            <span style="display:block;font-size:11px;color:#64748b;">Asal Instansi</span>
                            <strong style="color:#0f172a;">{{ $selected->asal_instansi ?: 'Perorangan' }}</strong>
                        </div>
                        <div>
                            <span style="display:block;font-size:11px;color:#64748b;">No. &amp; Tanggal Surat</span>
                            <strong style="color:#0f172a;">
                                {{ $selected->no_surat ?: '-' }} ({{ $selected->tanggal_surat?->format('Y-m-d') ?? '-' }})
                            </strong>
                        </div>
                        <div>
                            <span style="display:block;font-size:11px;color:#64748b;">Waktu Pengajuan</span>
                            <strong style="color:#0f172a;">{{ $selected->created_at?->translatedFormat('d M Y, H:i') }} WIB</strong>
                        </div>
                        <div>
                            <span style="display:block;font-size:11px;color:#64748b;">Terakhir Diperbarui</span>
                            <strong style="color:#065f46;">{{ $selected->updated_at?->translatedFormat('d M Y, H:i') }} WIB</strong>
                        </div>
                        <div style="grid-column:1 / -1;padding-top:8px;border-top:1px solid #e2e8f0;">
                            <span style="display:block;font-size:11px;color:#64748b;">Perihal Permohonan</span>
                            <p style="margin:2px 0 0 0;color:#1e293b;font-weight:500;">{{ $selected->perihal }}</p>
                        </div>
                    </div>

                    {{-- Berkas Unggahan Pemohon (Verifikasi per Berkas: Sesuai / Perbaiki) --}}
                    <div style="display:flex;flex-direction:column;gap:8px;">
                        <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;">
                            <h3 style="margin:0;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:#334155;">
                                Berkas Unggahan Pemohon
                            </h3>
                            <span style="font-size:11px;color:#64748b;">
                                Tandai tiap berkas: <strong>Sesuai</strong> atau <strong>Perbaiki</strong> (unggah ulang)
                            </span>
                        </div>

                        @forelse ($detailDocs as $idx => $doc)
                            @php
                                $isRev = ($doc['status'] ?? 'valid') === 'revision';
                                $isRevisedNew = ($doc['status'] ?? '') === 'revised';
                                $fileUrl = ! empty($doc['path']) ? \App\Support\SecureFileUrl::preview($doc['path'], $doc['label'] ?? 'Dokumen Persyaratan') : null;
                            @endphp
                            <div style="padding:12px;border-radius:12px;border:1px solid {{ $isRev ? '#fecdd3' : '#e2e8f0' }};background:{{ $isRev ? '#fff1f2' : '#ffffff' }};display:flex;flex-direction:column;gap:8px;font-size:12px;">
                                <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;">
                                    <div style="min-width:0;flex:1;">
                                        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                            <strong style="color:#0f172a;">{{ $doc['label'] }}</strong>
                                            @if ($isRevisedNew)
                                                <span style="padding:1px 6px;border-radius:4px;background:#fef3c7;color:#78350f;font-size:10px;font-weight:800;">
                                                    &#9733; Baru Diunggah Ulang
                                                </span>
                                            @endif
                                        </div>
                                        <span style="display:block;font-size:11px;color:#64748b;">
                                            {{ $doc['file_name'] }}
                                            @if (! empty($doc['previous_file_name']))
                                                (sebelumnya: {{ $doc['previous_file_name'] }})
                                            @endif
                                        </span>
                                    </div>

                                    <div style="display:flex;align-items:center;gap:6px;flex-shrink:0;">
                                        @if ($fileUrl)
                                            <a href="{{ $fileUrl }}" target="_blank" class="pm-btn pm-btn-outline" style="background:#f1f5f9;">
                                                Preview
                                            </a>
                                        @endif
                                        <button
                                            type="button"
                                            wire:click="setDocStatus({{ $idx }}, 'valid')"
                                            class="pm-btn"
                                            style="{{ ! $isRev ? 'background:#059669;color:#ffffff;border-color:#059669;' : 'background:#ffffff;color:#475569;border-color:#cbd5e1;' }}"
                                        >
                                            &#10003; Sesuai
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="setDocStatus({{ $idx }}, 'revision')"
                                            class="pm-btn"
                                            style="{{ $isRev ? 'background:#e11d48;color:#ffffff;border-color:#e11d48;' : 'background:#ffffff;color:#475569;border-color:#cbd5e1;' }}"
                                        >
                                            &#9888; Perbaiki
                                        </button>
                                    </div>
                                </div>

                                @if ($isRev)
                                    <div>
                                        <label style="display:block;font-size:10.5px;font-weight:700;color:#9f1239;margin-bottom:3px;">
                                            Catatan perbaikan berkas ini <span style="color:#e11d48;">* (Wajib)</span>
                                        </label>
                                        <input
                                            type="text"
                                            wire:model.live="detailDocs.{{ $idx }}.note"
                                            placeholder="Contoh: scan buram / stempel terpotong..."
                                            class="pm-input"
                                            style="width:100%;border-color:#fda4af;font-size:11px;padding:6px 10px;"
                                        />
                                        @error("detailDocs.{$idx}.note")
                                            <span style="display:block;font-size:11px;font-weight:700;color:#e11d48;margin-top:3px;">{{ $message }}</span>
                                        @enderror
                                    </div>
                                @endif
                            </div>
                        @empty
                            <p style="font-size:12px;color:#64748b;margin:0;">Tidak ada berkas lampiran.</p>
                        @endforelse
                    </div>

                    {{-- Riwayat Status & Aktivitas --}}
                    @if (! empty($riwayatList))
                        <div style="display:flex;flex-direction:column;gap:8px;">
                            <h3 style="margin:0;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:#334155;">
                                Riwayat Status &amp; Aktivitas
                            </h3>
                            <div style="max-height:140px;overflow-y:auto;display:flex;flex-direction:column;gap:6px;padding-right:4px;">
                                @foreach ($riwayatList as $log)
                                    <div style="padding:10px 12px;border-radius:12px;background:#f8fafc;border:1px solid #e2e8f0;font-size:11px;">
                                        <div style="display:flex;justify-content:space-between;gap:6px;flex-wrap:wrap;">
                                            <strong style="color:#1e293b;">{{ $log['status'] ?? '-' }}</strong>
                                            <span style="font-size:10px;font-weight:700;color:#047857;">{{ $log['waktu'] ?? '' }}</span>
                                        </div>
                                        @if (! empty($log['keterangan']))
                                            <p style="margin:3px 0 0 0;color:#475569;">{{ $log['keterangan'] }}</p>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    {{-- Form Tindak Lanjut & Pembaruan Status --}}
                    <div style="padding:16px;border-radius:16px;background:rgba(236,253,245,0.75);border:1px solid #a7f3d0;display:flex;flex-direction:column;gap:14px;">
                        <h3 style="margin:0;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.04em;color:#064e3b;">
                            Tindak Lanjut &amp; Pembaruan Status
                        </h3>

                        <div class="pm-grid-2" style="gap:12px;">
                            <div>
                                <label style="display:block;font-size:11px;font-weight:700;color:#334155;margin-bottom:4px;">
                                    Perbarui Status
                                </label>
                                <select
                                    wire:model.live="editStatus"
                                    class="pm-select pm-status-select"
                                    data-status-code="{{ (int) $editStatus }}"
                                    style="width:100%;padding:8px 26px 8px 12px;border-radius:12px;border-width:1px;border-style:solid;font-size:12px;font-weight:700;{{ $this->statusBadgeStyle($editStatus) }}"
                                >
                                    @if (! $isOp)
                                        <option value="1" style="background-color:#ffffff;color:#0f172a;font-weight:600;">
                                            1. Menunggu persetujuan (Tim PTSP)
                                        </option>
                                    @endif
                                    <option value="2" style="background-color:#ffffff;color:#0f172a;font-weight:600;">
                                        2. Diterima (PTSP)
                                    </option>
                                    <option value="3" style="background-color:#ffffff;color:#0f172a;font-weight:600;">
                                        3. Dalam Proses (Seksi {{ $selKatMeta['label'] }})
                                    </option>
                                    <option value="4" style="background-color:#ffffff;color:#0f172a;font-weight:600;">
                                        4. Sudah Ditindaklanjuti
                                    </option>
                                    <option value="5" style="background-color:#ffffff;color:#0f172a;font-weight:600;">
                                        5. Perbaikan
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label style="display:block;font-size:11px;font-weight:700;color:#334155;margin-bottom:4px;">
                                    @if ((int) $editStatus === 5)
                                        Catatan Alasan Perbaikan <span style="color:#64748b;font-weight:500;">(Opsional)</span>
                                    @else
                                        Catatan Petugas (Opsional)
                                    @endif
                                </label>
                                <input
                                    type="text"
                                    wire:model="editCatatan"
                                    placeholder="Tuliskan catatan untuk pemohon..."
                                    class="pm-input"
                                    style="width:100%;"
                                />
                                @error('editCatatan')
                                    <span style="display:block;font-size:11px;font-weight:700;color:#e11d48;margin-top:3px;">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        {{-- Panel Instruksi Perbaikan (Muncul saat Status = 5) --}}
                        @if ((int) $editStatus === 5)
                            @php
                                $perbaikanUrl = $this->getPerbaikanUrlForSelected();
                                $waMsg = $this->getWaPerbaikanMessageForSelected();
                            @endphp
                            <div style="padding:14px;border-radius:12px;background:#fff1f2;border:1px solid #fecdd3;display:flex;flex-direction:column;gap:10px;font-size:11px;">
                                <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;">
                                    <strong style="font-size:12px;color:#881337;">Panel Instruksi Perbaikan untuk Pemohon</strong>
                                    <span style="padding:2px 8px;border-radius:6px;background:#ffffff;border:1px solid #fecdd3;color:#be123c;font-size:10px;font-weight:700;">
                                        Pilih Berkas &amp; Isi Catatan
                                    </span>
                                </div>

                                <div style="padding:10px;border-radius:12px;background:#ffffff;border:1px solid #fecdd3;">
                                    @if (empty($flaggedDocs))
                                        <span style="color:#64748b;">
                                            Belum ada berkas spesifik ditandai <strong>&#9888; Perbaiki</strong>. Klik tombol <strong>&#9888; Perbaiki</strong> pada berkas di atas agar pemohon tahu file mana yang wajib diunggah ulang.
                                        </span>
                                    @else
                                        <strong style="display:block;color:#9f1239;margin-bottom:4px;">
                                            Berkas wajib diunggah ulang ({{ count($flaggedDocs) }}):
                                        </strong>
                                        @foreach ($flaggedDocs as $fd)
                                            <div style="color:#881337;">
                                                &bull; <strong>{{ $fd['label'] }}</strong>{{ ! empty($fd['note']) ? ' — ' . $fd['note'] : '' }}
                                            </div>
                                        @endforeach
                                    @endif
                                </div>

                                <div style="display:flex;flex-wrap:wrap;gap:6px;">
                                    <button type="button" wire:click="appendQuickNote('Berkas scan kurang jelas / buram, mohon unggah ulang yang terbaca.')" class="pm-btn" style="background:#ffffff;border-color:#fecdd3;color:#9f1239;">
                                        + Scan buram
                                    </button>
                                    <button type="button" wire:click="appendQuickNote('Surat pengantar belum ditandatangani / berstempel resmi.')" class="pm-btn" style="background:#ffffff;border-color:#fecdd3;color:#9f1239;">
                                        + Belum TTD/stempel
                                    </button>
                                    <button type="button" wire:click="appendQuickNote('Dokumen persyaratan belum lengkap sesuai SOP layanan.')" class="pm-btn" style="background:#ffffff;border-color:#fecdd3;color:#9f1239;">
                                        + Berkas belum lengkap
                                    </button>
                                </div>

                                <div style="padding:10px;border-radius:12px;background:#ffffff;border:1px solid #fecdd3;display:flex;flex-direction:column;gap:8px;">
                                    <strong style="color:#334155;">Tautan Form Perbaikan Pemohon:</strong>
                                    <span style="font-family:monospace;color:#475569;word-break:break-all;">{{ $perbaikanUrl }}</span>
                                    <div style="display:flex;flex-wrap:wrap;gap:8px;padding-top:2px;">
                                        <button
                                            type="button"
                                            x-data="{ copied: false }"
                                            x-on:click="navigator.clipboard?.writeText(@js($waMsg)); copied = true; setTimeout(() => copied = false, 2000)"
                                            class="pm-btn"
                                            style="background:#ffe4e6;color:#881337;"
                                        >
                                            <span x-text="copied ? 'Tersalin ✓' : 'Salin Pesan WA + Link'">Salin Pesan WA + Link</span>
                                        </button>
                                        <a
                                            href="{{ $this->getWaDirectUrlForSelected() }}"
                                            target="_blank"
                                            class="pm-btn pm-btn-emerald"
                                        >
                                            Kirim ke WhatsApp Pemohon &rarr;
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- Upload Dokumen Tindak Lanjut (Muncul saat Status = 4) --}}
                        @if ((int) $editStatus === 4)
                            <div style="padding:14px;border-radius:12px;background:#ffffff;border:1px solid #6ee7b7;display:flex;flex-direction:column;gap:10px;">
                                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                                    <label style="font-size:12px;font-weight:800;color:#064e3b;">
                                        Upload Dokumen Tindak Lanjut Permohonan <span style="color:#e11d48;">*</span>
                                    </label>
                                    <span style="padding:2px 8px;border-radius:6px;background:#ecfdf5;color:#047857;font-size:10px;font-weight:700;">
                                        PDF / JPG / PNG
                                    </span>
                                </div>

                                <input
                                    type="file"
                                    wire:model="dokumenHasilFile"
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    class="pm-input"
                                    style="width:100%;"
                                />

                                @if ($dokumenHasilFile)
                                    <div style="padding:8px 12px;border-radius:8px;background:#ecfdf5;border:1px solid #a7f3d0;font-size:12px;font-weight:600;color:#065f46;">
                                        File siap diunggah: {{ $dokumenHasilFile->getClientOriginalName() }}
                                    </div>
                                @elseif (! empty($existingHasilPath))
                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 12px;border-radius:8px;background:#ecfdf5;border:1px solid #a7f3d0;font-size:12px;">
                                        <span style="font-weight:600;color:#065f46;">
                                            &#10003; {{ $existingHasilName ?: basename($existingHasilPath) }}
                                        </span>
                                        <a href="{{ \App\Support\SecureFileUrl::preview($existingHasilPath, $existingHasilName ?: 'Dokumen Hasil Layanan') }}" target="_blank" class="pm-btn pm-btn-outline">
                                            Preview
                                        </a>
                                    </div>
                                @endif

                                @error('dokumenHasilFile')
                                    <span style="font-size:11px;font-weight:700;color:#e11d48;">{{ $message }}</span>
                                @enderror
                            </div>
                        @endif

                        <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:4px;">
                            <button type="button" wire:click="closeDetailModal" class="pm-btn pm-btn-outline" style="padding:8px 16px;">
                                Tutup
                            </button>
                            <button type="button" wire:click="saveDetail" wire:loading.attr="disabled" class="pm-btn pm-btn-emerald" style="padding:8px 20px;">
                                <span wire:loading.remove wire:target="saveDetail">Simpan Pembaruan</span>
                                <span wire:loading wire:target="saveDetail">Menyimpan...</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
