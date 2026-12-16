@php
    $pmHideStatus1ForOperator = auth()->check()
        && method_exists(auth()->user(), 'hasRole')
        && auth()->user()->hasRole('Operator Seksi')
        && ! auth()->user()->hasAnyRole(['Super Admin', 'PTSP', 'Pimpinan']);
@endphp
<x-filament-panels::page>
    @php
        $kpi = $this->kpi;
        $records = $this->records;
        $activeRecord = $this->activeRecord;
        $canEdit = $this->canEditStatus();
        $canDelete = $this->canDeleteRecord();

        $seksiColors = [
            'SEKJEN'          => 'background:#f1f5f9;color:#334155;border-color:#e2e8f0;',
            'BIMAS_ISLAM'     => 'background:#d1fae5;color:#065f46;border-color:#a7f3d0;',
            'PENDMA'          => 'background:#e0f2fe;color:#075985;border-color:#bae6fd;',
            'PAIS'            => 'background:#fef3c7;color:#92400e;border-color:#fde68a;',
            'PD_PONTREN'      => 'background:#ede9fe;color:#5b21b6;border-color:#ddd6fe;',
            'LAYANAN_KRISTEN' => 'background:#ffe4e6;color:#9f1239;border-color:#fecdd3;',
            'LAYANAN_KATOLIK' => 'background:#fce7f3;color:#9d174d;border-color:#fbcfe8;',
        ];

        $statusStyle = function (string $st): string {
            return match ($st) {
                \App\Models\Permohonan::STATUS_SELESAI   => 'background:#d1fae5;color:#065f46;border-color:#a7f3d0;',
                \App\Models\Permohonan::STATUS_PROSES    => 'background:#e0e7ff;color:#3730a3;border-color:#c7d2fe;',
                \App\Models\Permohonan::STATUS_DITERIMA  => 'background:#e0f2fe;color:#075985;border-color:#bae6fd;',
                \App\Models\Permohonan::STATUS_PERBAIKAN => 'background:#ffe4e6;color:#9f1239;border-color:#fecdd3;',
                default                                  => 'background:#fef3c7;color:#92400e;border-color:#fde68a;',
            };
        };
    @endphp

    <style>
        .pm-wrap { display:flex; flex-direction:column; gap:20px; font-family:'Inter',system-ui,sans-serif; }
        .pm-kpi-grid { display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:12px; }
        @media (max-width:960px) { .pm-kpi-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } }
        .pm-kpi-card { text-align:left; background:#fff; border-radius:14px; padding:14px 16px; border:1px solid #e2e8f0; cursor:pointer; transition:all .15s; }
        .pm-kpi-card:hover { transform:translateY(-1px); box-shadow:0 4px 12px rgba(15,23,42,.06); }
        .pm-card { background:#fff; border:1px solid #e2e8f0; border-radius:18px; overflow:hidden; box-shadow:0 1px 3px rgba(15,23,42,.04); }
        .pm-toolbar { padding:16px; border-bottom:1px solid #e2e8f0; display:flex; flex-wrap:wrap; gap:10px; align-items:center; justify-content:space-between; }
        .pm-input, .pm-select { padding:8px 12px; border:1px solid #cbd5e1; border-radius:12px; font-size:12px; background:#fff; color:#0f172a; outline:none; }
        .pm-input:focus, .pm-select:focus { border-color:#059669; box-shadow:0 0 0 2px rgba(5,150,105,.18); }
        .pm-table-wrap { width:100%; overflow-x:auto; }
        .pm-table { width:100%; border-collapse:collapse; text-align:left; font-size:12px; }
        .pm-table thead { background:#f8fafc; border-bottom:1px solid #e2e8f0; }
        .pm-table th { padding:12px 16px; font-size:10px; font-weight:800; color:#64748b; text-transform:uppercase; letter-spacing:.04em; white-space:nowrap; }
        .pm-table td { padding:14px 16px; border-bottom:1px solid #f1f5f9; vertical-align:top; }
        .pm-table tr:hover td { background:#f8fafc; }
        .pm-badge { display:inline-block; padding:2px 8px; border-radius:8px; border:1px solid transparent; font-size:10px; font-weight:800; line-height:1.4; }
        .pm-pill { display:inline-block; padding:3px 10px; border-radius:999px; border:1px solid transparent; font-size:11px; font-weight:700; }
        .pm-btn { display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:7px 12px; border-radius:10px; font-size:11px; font-weight:700; border:1px solid transparent; cursor:pointer; text-decoration:none; transition:all .15s; }
        .pm-btn-emerald { background:#047857; color:#fff; }
        .pm-btn-emerald:hover { background:#065f46; }
        .pm-btn-outline { background:#fff; color:#334155; border-color:#cbd5e1; }
        .pm-btn-outline:hover { background:#f8fafc; }
        .pm-btn-rose { background:#e11d48; color:#fff; }
        .pm-btn-rose:hover { background:#be123c; }
        .pm-modal-backdrop { position:fixed; inset:0; z-index:60; background:rgba(15,23,42,.62); backdrop-filter:blur(2px); display:flex; align-items:center; justify-content:center; padding:16px; overflow-y:auto; }
        .pm-modal { background:#fff; border-radius:24px; width:100%; max-width:740px; max-height:90vh; overflow-y:auto; border:1px solid #e2e8f0; box-shadow:0 24px 50px rgba(15,23,42,.28); padding:22px 24px; }
        .pm-grid-2 { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
        @media (max-width:640px) { .pm-grid-2 { grid-template-columns:1fr; } }
        .pm-footer { padding:12px 16px; background:#f8fafc; border-top:1px solid #e2e8f0; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; font-size:12px; }
    </style>

    <div class="pm-wrap">
        {{-- 1. KPI 5 STATUS PERMOHONAN (IDENTIK DENGAN TEMPLATE) --}}
        <div class="pm-kpi-grid" @if(!empty($pmHideStatus1ForOperator)) style="grid-template-columns:repeat(4,minmax(0,1fr));" @endif @if(!empty($pmHideStatus1ForOperator)) style="grid-template-columns:repeat(4,minmax(0,1fr));" @endif @if(!empty($pmHideStatus1ForOperator)) style="grid-template-columns:repeat(4,minmax(0,1fr));" @endif>
            <button type="button" wire:click="filterByKpi('{{ \App\Models\Permohonan::STATUS_MENUNGGU }}')" class="pm-kpi-card" style="border-color:{{ $statusFilter === \App\Models\Permohonan::STATUS_MENUNGGU ? '#d97706' : '#fde68a' }};{{ $statusFilter === \App\Models\Permohonan::STATUS_MENUNGGU ? 'box-shadow:0 0 0 2px #fde68a;' : '' }}">
                <span style="display:block;font-size:11px;font-weight:700;color:#b45309;">1. Menunggu PTSP</span>
                <span style="display:block;font-size:26px;font-weight:800;color:#92400e;margin-top:4px;">{{ $kpi['menunggu'] }}</span>
            </button>
            <button type="button" wire:click="filterByKpi('{{ \App\Models\Permohonan::STATUS_DITERIMA }}')" class="pm-kpi-card" style="border-color:{{ $statusFilter === \App\Models\Permohonan::STATUS_DITERIMA ? '#0284c7' : '#bae6fd' }};{{ $statusFilter === \App\Models\Permohonan::STATUS_DITERIMA ? 'box-shadow:0 0 0 2px #bae6fd;' : '' }}">
                <span style="display:block;font-size:11px;font-weight:700;color:#0369a1;">2. Diterima PTSP</span>
                <span style="display:block;font-size:26px;font-weight:800;color:#075985;margin-top:4px;">{{ $kpi['diterima'] }}</span>
            </button>
            <button type="button" wire:click="filterByKpi('{{ \App\Models\Permohonan::STATUS_PROSES }}')" class="pm-kpi-card" style="border-color:{{ $statusFilter === \App\Models\Permohonan::STATUS_PROSES ? '#4f46e5' : '#c7d2fe' }};{{ $statusFilter === \App\Models\Permohonan::STATUS_PROSES ? 'box-shadow:0 0 0 2px #c7d2fe;' : '' }}">
                <span style="display:block;font-size:11px;font-weight:700;color:#4338ca;">3. Dalam Proses</span>
                <span style="display:block;font-size:26px;font-weight:800;color:#3730a3;margin-top:4px;">{{ $kpi['proses'] }}</span>
            </button>
            <button type="button" wire:click="filterByKpi('{{ \App\Models\Permohonan::STATUS_SELESAI }}')" class="pm-kpi-card" style="border-color:{{ $statusFilter === \App\Models\Permohonan::STATUS_SELESAI ? '#059669' : '#a7f3d0' }};{{ $statusFilter === \App\Models\Permohonan::STATUS_SELESAI ? 'box-shadow:0 0 0 2px #a7f3d0;' : '' }}">
                <span style="display:block;font-size:11px;font-weight:700;color:#047857;">4. Ditindaklanjuti</span>
                <span style="display:block;font-size:26px;font-weight:800;color:#065f46;margin-top:4px;">{{ $kpi['selesai'] }}</span>
            </button>
            <button type="button" wire:click="filterByKpi('{{ \App\Models\Permohonan::STATUS_PERBAIKAN }}')" class="pm-kpi-card" style="border-color:{{ $statusFilter === \App\Models\Permohonan::STATUS_PERBAIKAN ? '#e11d48' : '#fecdd3' }};{{ $statusFilter === \App\Models\Permohonan::STATUS_PERBAIKAN ? 'box-shadow:0 0 0 2px #fecdd3;' : '' }}">
                <span style="display:block;font-size:11px;font-weight:700;color:#be123c;">5. Perbaikan</span>
                <span style="display:block;font-size:26px;font-weight:800;color:#9f1239;margin-top:4px;">{{ $kpi['perbaikan'] }}</span>
            </button>
        </div>

        {{-- 2. KARTU TOOLBAR FILTER + TABEL PERMOHONAN MASUK --}}
        <div class="pm-card">
            <div class="pm-toolbar">
                <div style="flex:1;min-width:240px;max-width:420px;">
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari No. Tiket, Nama Pemohon, WA, atau Layanan..."
                        class="pm-input"
                        style="width:100%;"
                    />
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                    @if (! $this->isSeksiLocked())
                        <select wire:model.live="seksiFilter" class="pm-select" style="font-weight:600;">
                            <option value="ALL">Semua Seksi</option>
                            @foreach (\App\Models\Layanan::KATEGORI_OPTIONS as $kode => $lbl)
                                <option value="{{ $kode }}">{{ str_replace('_', ' ', $kode) }}</option>
                            @endforeach
                        </select>
                    @else
                        <span class="pm-badge" style="background:#e0f2fe;color:#075985;border-color:#bae6fd;padding:6px 10px;">
                            Seksi: {{ str_replace('_', ' ', auth()->user()->seksi ?? '') }}
                        </span>
                    @endif

                    <select wire:model.live="statusFilter" class="pm-select" style="font-weight:600;">
                        <option value="ALL">Semua Status</option>
                        @foreach (\App\Models\Permohonan::STATUS_OPTIONS as $stKey => $stLabel)
                            <option value="{{ $stKey }}">{{ $stLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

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
                        @forelse ($records as $app)
                            @php
                                $katKey = $app->layanan->kategori_seksi ?? 'SEKJEN';
                                $katLabel = str_replace('_', ' ', $katKey);
                                $katBadgeStyle = $seksiColors[$katKey] ?? $seksiColors['SEKJEN'];
                            @endphp
                            <tr wire:key="pm-row-{{ $app->id }}">
                                <td style="white-space:nowrap;">
                                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                        <strong style="color:#064e3b;font-weight:800;">{{ $app->no_tiket }}</strong>
                                        @if ($app->has_new_revision)
                                            <span class="pm-badge" style="background:#fef3c7;color:#78350f;border-color:#fcd34d;">★ Revisi Masuk</span>
                                        @endif
                                    </div>
                                    <span style="display:block;font-size:11px;color:#64748b;margin-top:3px;">
                                        {{ $app->created_at->format('d M Y, H:i') }} WIB
                                    </span>
                                </td>
                                <td>
                                    <strong style="display:block;color:#0f172a;">{{ $app->nama_lengkap }}</strong>
                                    <span style="display:block;font-size:11px;color:#64748b;margin-top:2px;">
                                        {{ $app->no_wa }} • {{ $app->asal_instansi ?: 'Perorangan' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="pm-badge" style="{{ $katBadgeStyle }}margin-bottom:4px;">{{ $katLabel }}</span>
                                    <span style="display:block;font-weight:600;color:#1e293b;max-width:280px;">{{ $app->layanan->nama ?? '-' }}</span>
                                </td>
                                <td>
                                    @if ($canEdit)
                                        <select
                                            wire:change="quickUpdateStatus({{ $app->id }}, $event.target.value)"
                                            style="padding:6px 10px;border-radius:10px;border:1px solid;font-size:11px;font-weight:700;outline:none;cursor:pointer;{{ $statusStyle($app->status) }}"
                                        >
                                            <option value="{{ \App\Models\Permohonan::STATUS_MENUNGGU }}" @selected($app->status === \App\Models\Permohonan::STATUS_MENUNGGU)>1. Menunggu persetujuan (Tim PTSP)</option>
                                            <option value="{{ \App\Models\Permohonan::STATUS_DITERIMA }}" @selected($app->status === \App\Models\Permohonan::STATUS_DITERIMA)>2. Diterima (PTSP)</option>
                                            <option value="{{ \App\Models\Permohonan::STATUS_PROSES }}" @selected($app->status === \App\Models\Permohonan::STATUS_PROSES)>3. Dalam Proses (Seksi {{ $katLabel }})</option>
                                            <option value="{{ \App\Models\Permohonan::STATUS_SELESAI }}" @selected($app->status === \App\Models\Permohonan::STATUS_SELESAI)>4. Sudah Ditindaklanjuti</option>
                                            <option value="{{ \App\Models\Permohonan::STATUS_PERBAIKAN }}" @selected($app->status === \App\Models\Permohonan::STATUS_PERBAIKAN)>5. Perbaikan</option>
                                        </select>
                                    @else
                                        <span class="pm-pill" style="{{ $statusStyle($app->status) }}">{{ $app->display_status }}</span>
                                    @endif

                                    @if (! empty($app->dokumen_hasil_path))
                                        <span style="display:block;font-size:10px;font-weight:700;color:#047857;margin-top:4px;">✓ Dokumen hasil terunggah</span>
                                    @endif
                                </td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <div style="display:inline-flex;gap:6px;align-items:center;">
                                        <button type="button" wire:click="openDetail({{ $app->id }})" class="pm-btn pm-btn-emerald">
                                            Detail
                                        </button>
                                        @if ($canDelete)
                                            <button type="button" wire:click="confirmDelete({{ $app->id }})" class="pm-btn pm-btn-outline" style="color:#be123c;border-color:#fecdd3;background:#fff1f2;">
                                                Hapus
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="text-align:center;padding:36px 16px;color:#64748b;">
                                    Tidak ada data permohonan yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Footer Pagination --}}
            <div class="pm-footer">
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                    <span style="color:#475569;font-weight:600;">
                        Menampilkan {{ $records->firstItem() ?? 0 }}–{{ $records->lastItem() ?? 0 }} dari {{ $records->total() }} permohonan
                    </span>
                    <select wire:model.live="perPage" class="pm-select" style="padding:5px 8px;font-weight:600;">
                        <option value="5">5 / halaman</option>
                        <option value="10">10 / halaman</option>
                        <option value="25">25 / halaman</option>
                    </select>
                </div>
                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                    <button type="button" wire:click="previousPage" @disabled($records->onFirstPage()) class="pm-btn pm-btn-outline" style="{{ $records->onFirstPage() ? 'opacity:.45;cursor:not-allowed;' : '' }}">
                        Sebelumnya
                    </button>
                    @for ($p = 1; $p <= max(1, $records->lastPage()); $p++)
                        <button type="button" wire:click="gotoPage({{ $p }})" class="pm-btn {{ $p === $records->currentPage() ? 'pm-btn-emerald' : 'pm-btn-outline' }}" style="min-width:32px;padding:6px 8px;">
                            {{ $p }}
                        </button>
                    @endfor
                    <button type="button" wire:click="nextPage" @disabled(! $records->hasMorePages()) class="pm-btn pm-btn-outline" style="{{ ! $records->hasMorePages() ? 'opacity:.45;cursor:not-allowed;' : '' }}">
                        Berikutnya
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ==================== MODAL DETAIL PERMOHONAN (IDENTIK TEMPLATE) ==================== --}}
    @if ($showDetailModal && $activeRecord)
        @php
            $flaggedDocs = array_values(array_filter($detailDocs, fn ($d) => ($d['status'] ?? '') === 'revision'));
            $perbaikanLink = $this->getPerbaikanSignedUrl($activeRecord);
            $tandaTerimaLink = $this->getTandaTerimaSignedUrl($activeRecord);
            $waMessage = $this->buildWaPerbaikanMessage($activeRecord);
            $waChatUrl = $this->buildWaChatUrl($activeRecord);
        @endphp
        <div class="pm-modal-backdrop" wire:key="pm-detail-modal-{{ $activeRecord->id }}">
            <div class="pm-modal" style="display:flex;flex-direction:column;gap:18px;">
                {{-- Header Modal --}}
                <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding-bottom:12px;border-bottom:1px solid #f1f5f9;">
                    <div>
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                            <h2 style="margin:0;font-size:17px;font-weight:800;color:#064e3b;">{{ $activeRecord->no_tiket }}</h2>
                            <span class="pm-pill" style="{{ $statusStyle($activeRecord->status) }}">{{ $activeRecord->display_status }}</span>
                            <a href="{{ $tandaTerimaLink }}" target="_blank" class="pm-btn pm-btn-outline" style="padding:3px 9px;font-size:10px;color:#065f46;border-color:#a7f3d0;background:#ecfdf5;">
                                Unduh Tanda Terima
                            </a>
                        </div>
                        <p style="margin:4px 0 0 0;font-size:12px;font-weight:600;color:#475569;">
                            {{ $activeRecord->seksi_label }} — {{ $activeRecord->layanan->nama ?? '-' }}
                        </p>
                    </div>
                    <button type="button" wire:click="closeDetail" class="pm-btn pm-btn-outline" style="padding:6px 10px;">✕</button>
                </div>

                {{-- Info Pemohon & Surat --}}
                <div class="pm-grid-2" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:16px;padding:14px 16px;font-size:12px;">
                    <div><span style="display:block;color:#64748b;font-size:11px;">Nama Pemohon</span><strong style="color:#0f172a;">{{ $activeRecord->nama_lengkap }}</strong></div>
                    <div><span style="display:block;color:#64748b;font-size:11px;">No. WhatsApp</span><strong style="color:#0f172a;">{{ $activeRecord->no_wa }}</strong></div>
                    <div><span style="display:block;color:#64748b;font-size:11px;">Asal Instansi</span><strong style="color:#0f172a;">{{ $activeRecord->asal_instansi ?: 'Perorangan' }}</strong></div>
                    <div><span style="display:block;color:#64748b;font-size:11px;">No. &amp; Tanggal Surat</span><strong style="color:#0f172a;">{{ $activeRecord->no_surat ?: '-' }} ({{ $activeRecord->tanggal_surat ? $activeRecord->tanggal_surat->format('d-m-Y') : '-' }})</strong></div>
                    <div><span style="display:block;color:#64748b;font-size:11px;">Waktu Pengajuan</span><strong style="color:#0f172a;">{{ $activeRecord->created_at->format('d M Y, H:i') }} WIB</strong></div>
                    <div><span style="display:block;color:#64748b;font-size:11px;">Terakhir Diperbarui</span><strong style="color:#047857;">{{ $activeRecord->updated_at->format('d M Y, H:i') }} WIB</strong></div>
                    <div style="grid-column:1 / -1;padding-top:10px;border-top:1px solid #e2e8f0;">
                        <span style="display:block;color:#64748b;font-size:11px;">Perihal Permohonan</span>
                        <p style="margin:3px 0 0 0;color:#1e293b;font-weight:500;">{{ $activeRecord->perihal }}</p>
                    </div>
                </div>

                {{-- Berkas Unggahan Pemohon (Verifikasi Per Berkas + Preview) --}}
                <div style="display:flex;flex-direction:column;gap:8px;">
                    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:6px;">
                        <h3 style="margin:0;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:#334155;">Berkas Unggahan Pemohon</h3>
                        <span style="font-size:11px;color:#64748b;">Tandai tiap berkas: <strong>Sesuai</strong> atau <strong>Perbaiki</strong> (unggah ulang)</span>
                    </div>

                    @forelse ($detailDocs as $idx => $doc)
                        @php
                            $isRev = ($doc['status'] ?? 'valid') === 'revision';
                            $isRevisedNew = ($doc['status'] ?? '') === 'revised';
                        @endphp
                        <div wire:key="pm-doc-{{ $activeRecord->id }}-{{ $idx }}" style="padding:12px;border-radius:14px;border:1px solid {{ $isRev ? '#fecdd3' : '#e2e8f0' }};background:{{ $isRev ? '#fff1f2' : '#ffffff' }};display:flex;flex-direction:column;gap:8px;font-size:12px;">
                            <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;">
                                <div style="min-width:0;flex:1;">
                                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                        <strong style="color:#0f172a;">{{ $doc['label'] }}</strong>
                                        @if ($isRevisedNew)
                                            <span class="pm-badge" style="background:#fef3c7;color:#78350f;border-color:#fcd34d;">★ Baru Diunggah Ulang</span>
                                        @endif
                                    </div>
                                    <span style="display:block;font-size:11px;color:#64748b;margin-top:2px;">
                                        {{ $doc['file_name'] }}
                                        @if (! empty($doc['previous_file_name']))
                                            (sebelumnya: {{ $doc['previous_file_name'] }})
                                        @endif
                                    </span>
                                </div>
                                <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                    <button type="button" wire:click="openDocPreview({{ $idx }})" class="pm-btn pm-btn-outline" style="background:#f1f5f9;">
                                        Preview
                                    </button>
                                    @if ($canEdit)
                                        <button type="button" wire:click="setDocStatus({{ $idx }}, 'valid')" class="pm-btn" style="{{ ! $isRev ? 'background:#059669;color:#fff;border-color:#059669;' : 'background:#fff;color:#475569;border-color:#cbd5e1;' }}">
                                            ✓ Sesuai
                                        </button>
                                        <button type="button" wire:click="setDocStatus({{ $idx }}, 'revision')" class="pm-btn" style="{{ $isRev ? 'background:#e11d48;color:#fff;border-color:#e11d48;' : 'background:#fff;color:#475569;border-color:#cbd5e1;' }}">
                                            ⚠ Perbaiki
                                        </button>
                                    @endif
                                </div>
                            </div>

                            @if ($isRev && $canEdit)
                                <input
                                    type="text"
                                    wire:model.live.debounce.250ms="detailDocs.{{ $idx }}.note"
                                    placeholder="Catatan perbaikan khusus berkas ini (misal: scan buram / stempel terpotong)..."
                                    class="pm-input"
                                    style="width:100%;border-color:#fda4af;font-size:11px;"
                                />
                            @elseif ($isRev && ! empty($doc['note']))
                                <p style="margin:0;font-size:11px;color:#9f1239;font-weight:600;">Catatan berkas: {{ $doc['note'] }}</p>
                            @endif
                        </div>
                    @empty
                        <div style="padding:12px;border-radius:12px;background:#f8fafc;border:1px dashed #cbd5e1;font-size:12px;color:#64748b;text-align:center;">
                            Tidak ada berkas unggahan.
                        </div>
                    @endforelse
                </div>

                {{-- Riwayat Status & Aktivitas --}}
                <div style="display:flex;flex-direction:column;gap:8px;">
                    <h3 style="margin:0;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:#334155;">Riwayat Status &amp; Aktivitas</h3>
                    <div style="max-height:145px;overflow-y:auto;display:flex;flex-direction:column;gap:6px;padding-right:4px;">
                        @forelse ($activeRecord->logs as $log)
                            <div style="padding:9px 12px;border-radius:12px;background:#f8fafc;border:1px solid #e2e8f0;font-size:11px;">
                                <div style="display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                                    <strong style="color:#0f172a;">{{ $log->status }}</strong>
                                    <span style="font-weight:700;color:#047857;">🕒 {{ $log->created_at->format('d M Y, H:i') }} WIB</span>
                                </div>
                                @if ($log->keterangan)
                                    <p style="margin:3px 0 0 0;color:#475569;">{{ $log->keterangan }}</p>
                                @endif
                            </div>
                        @empty
                            <div style="font-size:11px;color:#64748b;">Belum ada riwayat aktivitas.</div>
                        @endforelse
                    </div>
                </div>

                {{-- Form Tindak Lanjut & Pembaruan Status --}}
                @if ($canEdit)
                    <div style="padding:16px;border-radius:18px;background:#ecfdf5;border:1px solid #a7f3d0;display:flex;flex-direction:column;gap:14px;">
                        <h3 style="margin:0;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:#065f46;">Tindak Lanjut &amp; Pembaruan Status</h3>

                        <div class="pm-grid-2">
                            <div>
                                <label style="display:block;font-size:11px;font-weight:700;color:#334155;margin-bottom:4px;">Perbarui Status</label>
                                <select wire:model.live="detailStatus" class="pm-select" style="width:100%;font-weight:700;">
                                    <option value="{{ \App\Models\Permohonan::STATUS_MENUNGGU }}">1. Menunggu persetujuan (Tim PTSP)</option>
                                    <option value="{{ \App\Models\Permohonan::STATUS_DITERIMA }}">2. Diterima (PTSP)</option>
                                    <option value="{{ \App\Models\Permohonan::STATUS_PROSES }}">3. Dalam Proses (Seksi {{ $activeRecord->seksi_label }})</option>
                                    <option value="{{ \App\Models\Permohonan::STATUS_SELESAI }}">4. Sudah Ditindaklanjuti</option>
                                    <option value="{{ \App\Models\Permohonan::STATUS_PERBAIKAN }}">5. Perbaikan</option>
                                </select>
                            </div>
                            <div>
                                <label style="display:block;font-size:11px;font-weight:700;color:#334155;margin-bottom:4px;">
                                    @if ($detailStatus === \App\Models\Permohonan::STATUS_PERBAIKAN)
                                        Catatan Alasan Perbaikan <span style="color:#e11d48;">* (Wajib)</span>
                                    @else
                                        Catatan Petugas (Opsional)
                                    @endif
                                </label>
                                <input type="text" wire:model.live="detailCatatan" placeholder="Tuliskan catatan untuk pemohon..." class="pm-input" style="width:100%;" />
                            </div>
                        </div>

                        {{-- Panel Instruksi Perbaikan (Muncul saat Status = Perbaikan) --}}
                        @if ($detailStatus === \App\Models\Permohonan::STATUS_PERBAIKAN)
                            <div style="padding:14px;border-radius:14px;background:#fff1f2;border:1px solid #fecdd3;display:flex;flex-direction:column;gap:10px;font-size:11px;">
                                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:6px;">
                                    <strong style="color:#881337;font-size:12px;">Panel Instruksi Perbaikan untuk Pemohon</strong>
                                    <span class="pm-badge" style="background:#fff;color:#be123c;border-color:#fecdd3;">Pilih Berkas &amp; Isi Catatan</span>
                                </div>

                                <div style="padding:10px;border-radius:10px;background:#fff;border:1px solid #fecdd3;">
                                    @if (count($flaggedDocs) === 0)
                                        <span style="color:#64748b;">Belum ada berkas spesifik ditandai <strong>⚠ Perbaiki</strong>. Klik tombol <strong>⚠ Perbaiki</strong> pada berkas di atas agar pemohon tahu file mana yang wajib diunggah ulang.</span>
                                    @else
                                        <strong style="display:block;color:#9f1239;margin-bottom:4px;">Berkas wajib diunggah ulang ({{ count($flaggedDocs) }}):</strong>
                                        @foreach ($flaggedDocs as $fd)
                                            <div style="color:#881337;">• <strong>{{ $fd['label'] }}</strong>@if (! empty($fd['note'])) — {{ $fd['note'] }} @endif</div>
                                        @endforeach
                                    @endif
                                </div>

                                <div style="display:flex;flex-wrap:wrap;gap:6px;">
                                    <button type="button" wire:click="appendQuickNote('Berkas scan kurang jelas / buram, mohon unggah ulang yang terbaca.')" class="pm-btn pm-btn-outline" style="border-color:#fecdd3;color:#9f1239;padding:5px 9px;">+ Scan buram</button>
                                    <button type="button" wire:click="appendQuickNote('Surat pengantar belum ditandatangani / berstempel resmi.')" class="pm-btn pm-btn-outline" style="border-color:#fecdd3;color:#9f1239;padding:5px 9px;">+ Belum TTD/stempel</button>
                                    <button type="button" wire:click="appendQuickNote('Dokumen persyaratan belum lengkap sesuai SOP layanan.')" class="pm-btn pm-btn-outline" style="border-color:#fecdd3;color:#9f1239;padding:5px 9px;">+ Berkas belum lengkap</button>
                                </div>

                                <div style="padding:10px;border-radius:10px;background:#fff;border:1px solid #fecdd3;display:flex;flex-direction:column;gap:8px;">
                                    <span style="font-weight:700;color:#334155;">Tautan Form Perbaikan Pemohon (Signed URL):</span>
                                    <span style="font-family:monospace;font-size:10px;color:#475569;word-break:break-all;">{{ $perbaikanLink }}</span>
                                    <div style="display:flex;flex-wrap:wrap;gap:8px;">
                                        <button
                                            type="button"
                                            onclick="ptspCopyWaTemplate(this)"
                                            data-message="{{ e($waMessage) }}"
                                            class="pm-btn"
                                            style="background:#ffe4e6;color:#881337;border-color:#fecdd3;"
                                        >
                                            Salin Pesan WA + Link
                                        </button>
                                        <a href="{{ $waChatUrl }}" target="_blank" class="pm-btn pm-btn-emerald">
                                            Kirim ke WhatsApp Pemohon →
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- Upload Dokumen Tindak Lanjut (Muncul saat Status = Sudah Ditindaklanjuti) --}}
                        @if ($detailStatus === \App\Models\Permohonan::STATUS_SELESAI)
                            <div style="padding:14px;border-radius:14px;background:#fff;border:1px solid #6ee7b7;display:flex;flex-direction:column;gap:10px;font-size:12px;">
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                                    <strong style="color:#065f46;">Upload Dokumen Tindak Lanjut Permohonan <span style="color:#e11d48;">*</span></strong>
                                    <span class="pm-badge" style="background:#ecfdf5;color:#047857;border-color:#a7f3d0;">PDF / JPG / PNG (Maks 5 MB)</span>
                                </div>
                                <input type="file" wire:model="dokumenHasilUpload" accept=".pdf,.jpg,.jpeg,.png" class="pm-input" style="width:100%;" />
                                <div wire:loading wire:target="dokumenHasilUpload" style="font-size:11px;font-weight:700;color:#047857;">
                                    Mengunggah dokumen tindak lanjut...
                                </div>
                                @error('dokumenHasilUpload')
                                    <div style="font-size:11px;font-weight:700;color:#be123c;">{{ $message }}</div>
                                @enderror
                                @if ($dokumenHasilUpload || ! empty($detailResultPath))
                                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:8px 12px;border-radius:10px;background:#ecfdf5;border:1px solid #a7f3d0;font-size:11px;">
                                        <span style="font-weight:700;color:#065f46;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                            ✓ {{ $dokumenHasilUpload ? $dokumenHasilUpload->getClientOriginalName() : ($detailResultName ?: basename((string) $detailResultPath)) }}
                                        </span>
                                        <button type="button" wire:click="openResultPreview" class="pm-btn pm-btn-outline" style="padding:4px 10px;border-color:#6ee7b7;color:#065f46;">
                                            Preview
                                        </button>
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if ($detailError !== '')
                            <div style="padding:10px 12px;border-radius:10px;background:#ffe4e6;border:1px solid #fda4af;font-size:11px;font-weight:700;color:#9f1239;">
                                {{ $detailError }}
                            </div>
                        @endif

                        <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:4px;">
                            <button type="button" wire:click="closeDetail" class="pm-btn pm-btn-outline">Tutup</button>
                            <button type="button" wire:click="saveDetail" wire:loading.attr="disabled" class="pm-btn pm-btn-emerald" style="padding:9px 18px;">
                                Simpan Pembaruan
                            </button>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- ==================== MODAL PREVIEW BERKAS ==================== --}}
    @if ($showPreviewModal)
        <div class="pm-modal-backdrop" style="z-index:70;">
            <div class="pm-modal" style="max-width:780px;display:flex;flex-direction:column;gap:14px;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding-bottom:10px;border-bottom:1px solid #f1f5f9;">
                    <div style="min-width:0;">
                        <h3 style="margin:0;font-size:15px;font-weight:800;color:#0f172a;">{{ $previewTitle }}</h3>
                        <p style="margin:2px 0 0 0;font-size:11px;color:#64748b;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $previewFilename }}</p>
                    </div>
                    <button type="button" wire:click="closePreview" class="pm-btn pm-btn-outline" style="padding:5px 9px;">✕</button>
                </div>

                <div style="background:#f1f5f9;border-radius:16px;padding:16px;min-height:320px;display:flex;align-items:center;justify-content:center;">
                    @if ($previewMode === 'image' && $previewUrl !== '')
                        <img src="{{ $previewUrl }}" alt="{{ $previewFilename }}" style="max-height:65vh;max-width:100%;border-radius:12px;border:1px solid #cbd5e1;background:#fff;" />
                    @elseif ($previewMode === 'pdf' && $previewUrl !== '')
                        <iframe src="{{ $previewUrl }}" style="width:100%;height:62vh;border-radius:12px;border:1px solid #cbd5e1;background:#fff;"></iframe>
                    @elseif ($previewMode === 'pending_pdf')
                        <div style="background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:24px;max-width:420px;text-align:center;font-size:12px;color:#475569;">
                            <strong style="display:block;color:#0f172a;font-size:14px;margin-bottom:6px;">{{ $previewFilename }}</strong>
                            Dokumen PDF siap disimpan. Klik <strong>Simpan Pembaruan</strong> untuk menyimpannya secara permanen agar dapat dilihat langsung.
                        </div>
                    @elseif ($previewMode === 'download' && $previewUrl !== '')
                        <div style="background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:24px;text-align:center;font-size:12px;">
                            <strong style="display:block;color:#0f172a;margin-bottom:10px;">{{ $previewFilename }}</strong>
                            <a href="{{ $previewUrl }}" target="_blank" class="pm-btn pm-btn-emerald">Unduh Berkas</a>
                        </div>
                    @else
                        <div style="background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:28px;max-width:420px;text-align:center;font-size:12px;color:#64748b;">
                            <strong style="display:block;color:#0f172a;font-size:14px;margin-bottom:6px;">{{ $previewFilename }}</strong>
                            Ini adalah berkas contoh bawaan (seeder). Untuk berkas PDF/gambar yang diunggah langsung dari portal publik atau panel admin, isi dokumen asli akan tampil langsung di sini.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- ==================== MODAL KONFIRMASI HAPUS ==================== --}}
    @if ($showDeleteModal)
        <div class="pm-modal-backdrop" style="z-index:75;">
            <div class="pm-modal" style="max-width:380px;text-align:center;">
                <div style="width:46px;height:46px;border-radius:14px;background:#ffe4e6;color:#e11d48;font-size:20px;font-weight:800;display:flex;align-items:center;justify-content:center;margin:0 auto 12px auto;">!</div>
                <h3 style="margin:0;font-size:16px;font-weight:800;color:#0f172a;">Hapus Permohonan</h3>
                <p style="margin:6px 0 18px 0;font-size:12px;color:#64748b;">
                    Yakin ingin menghapus data permohonan <strong>{{ $deleteTargetTicket }}</strong>? Tindakan ini tidak dapat dibatalkan.
                </p>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                    <button type="button" wire:click="cancelDelete" class="pm-btn pm-btn-outline" style="padding:10px;">Batal</button>
                    <button type="button" wire:click="executeDelete" class="pm-btn pm-btn-rose" style="padding:10px;">Ya, Hapus</button>
                </div>
            </div>
        </div>
    @endif

    <script>
        function ptspCopyWaTemplate(btn) {
            const msg = btn.getAttribute('data-message') || '';
            if (!msg) return;
            try {
                const ta = document.createElement('textarea');
                ta.value = msg;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                const oldText = btn.textContent;
                btn.textContent = 'Tersalin ✓';
                setTimeout(() => { btn.textContent = oldText; }, 2000);
            } catch (e) {}
        }
    </script>
</x-filament-panels::page>