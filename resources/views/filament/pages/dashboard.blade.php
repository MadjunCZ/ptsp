@php
    $isOp    = $this->isOperatorSeksiOnly();
    $stats   = $this->stats;
    $seksis  = $this->seksiDistribution;
    $recents = $this->recentPermohonans;
@endphp

<x-filament-panels::page>
    <style>
        /* Sembunyikan header duplikat di halaman Dashboard karena judul sudah tampil di Topbar */
        html body.fi-body .fi-page:has(.db-wrap) > .fi-header,
        html body.fi-body .fi-page:has(.db-wrap) .fi-page-header-main-ctn > .fi-header {
            display: none !important;
        }

        /* ==================== STYLING DASHBOARD ADMIN (SESUAI TEMPLATE) ==================== */
        .db-wrap {
            display: flex;
            flex-direction: column;
            gap: 16px;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            color: #1e293b;
        }

        /* Row 1: 5 Kartu KPI Utama dalam 1 Row */
        .db-kpi-5 {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 12px;
        }
        @media (max-width: 1280px) {
            .db-kpi-5 {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }
        @media (max-width: 820px) {
            .db-kpi-5 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (max-width: 600px) {
            .db-kpi-5 {
                grid-template-columns: 1fr;
            }
        }
        .db-kpi-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            padding: 18px 20px;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
        }
        .db-kpi-top {
            display: flex;
            align-items: baseline;
            justify-content: space-between;
            gap: 8px;
            margin-top: 8px;
        }
        .db-kpi-val {
            font-size: 30px;
            font-weight: 800;
            line-height: 1.1;
            letter-spacing: -0.02em;
        }
        .db-kpi-pill {
            display: inline-block;
            padding: 2px 9px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        /* Row 2: Grid 2 Kolom (5:7) Distribusi per Seksi & 5 Permohonan Terbaru */
        .db-main-grid {
            display: grid;
            grid-template-columns: 5fr 7fr;
            gap: 20px;
            align-items: start;
        }
        @media (max-width: 1080px) {
            .db-main-grid {
                grid-template-columns: 1fr;
            }
        }
        .db-panel {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03);
            overflow: hidden;
        }
        .db-panel-head {
            padding: 16px 20px;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .db-link {
            font-size: 12px;
            font-weight: 700;
            color: #047857;
            text-decoration: none;
            white-space: nowrap;
        }
        .db-link:hover {
            text-decoration: underline;
        }

        /* Progress Bar Seksi */
        .db-seksi-body {
            padding: 18px 20px;
            display: flex;
            flex-direction: column;
            gap: 13px;
        }
        .db-bar-track {
            width: 100%;
            height: 10px;
            background: #f1f5f9;
            border-radius: 9999px;
            overflow: hidden;
            margin-top: 5px;
        }
        .db-bar-fill {
            height: 100%;
            background: #059669;
            border-radius: 9999px;
            transition: width 0.3s ease;
        }

        /* Tabel Permohonan Terbaru */
        .db-table-wrap {
            width: 100%;
            overflow-x: auto;
        }
        .db-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-size: 12px;
        }
        .db-table thead {
            background: #f8fafc;
            border-bottom: 1px solid #f1f5f9;
        }
        .db-table th {
            padding: 11px 16px;
            font-size: 10px;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            white-space: nowrap;
        }
        .db-table td {
            padding: 12px 16px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }
        .db-table tbody tr:last-child td {
            border-bottom: none;
        }
        .db-table tbody tr:hover td {
            background: rgba(248, 250, 252, 0.85);
        }
        .db-seksi-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 6px;
            border: 1px solid transparent;
            font-size: 10px;
            font-weight: 700;
            line-height: 1.4;
            margin-bottom: 3px;
        }
        .db-status-pill {
            display: inline-block;
            padding: 2px 9px;
            border-radius: 9999px;
            border: 1px solid transparent;
            font-size: 10px;
            font-weight: 700;
            line-height: 1.4;
            white-space: nowrap;
        }
        .db-detail-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 5px 11px;
            border-radius: 8px;
            background: #ecfdf5;
            color: #065f46;
            font-size: 11px;
            font-weight: 700;
            text-decoration: none;
            transition: background-color 0.15s ease;
        }
        .db-detail-btn:hover {
            background: #d1fae5;
        }
    </style>

    <div class="db-wrap">
        {{-- ==================== 1. ROW KPI UTAMA (5 KARTU DALAM 1 ROW) ==================== --}}
        <div class="db-kpi-5">
            {{-- Kartu 1: Total Permohonan --}}
            <div class="db-kpi-card">
                <span style="display:block;font-size:12px;font-weight:700;color:#64748b;">Total Permohonan</span>
                <div class="db-kpi-top">
                    <span class="db-kpi-val" style="color:#0f172a;">{{ $stats['total'] }}</span>
                    <span class="db-kpi-pill" style="background:#ecfdf5;color:#047857;">Semua Waktu</span>
                </div>
            </div>

            {{-- Kartu 2: Tahap PTSP (Menunggu & Diterima) --}}
            <div class="db-kpi-card" style="border-color:#fde68a;">
                <span style="display:block;font-size:12px;font-weight:700;color:#b45309;">
                    {{ $isOp ? 'Diterima PTSP (Antrean Seksi)' : 'Tahap PTSP (Menunggu & Diterima)' }}
                </span>
                <div class="db-kpi-top">
                    <span class="db-kpi-val" style="color:#b45309;">{{ $stats['ptsp_total'] }}</span>
                </div>
                <span style="display:block;font-size:11px;color:#64748b;margin-top:6px;">
                    @if ($isOp)
                        {{ $stats['diterima'] }} siap diproses seksi
                    @else
                        {{ $stats['menunggu'] }} menunggu • {{ $stats['diterima'] }} diterima PTSP
                    @endif
                </span>
            </div>

            {{-- Kartu 3: Dalam Proses (Seksi) --}}
            <div class="db-kpi-card" style="border-color:#c7d2fe;">
                <span style="display:block;font-size:12px;font-weight:700;color:#4338ca;">Dalam Proses (Seksi)</span>
                <div class="db-kpi-top">
                    <span class="db-kpi-val" style="color:#4338ca;">{{ $stats['proses'] }}</span>
                    <span class="db-kpi-pill" style="background:#eef2ff;color:#4338ca;">Aktif</span>
                </div>
            </div>

            {{-- Kartu 4: Sudah Ditindaklanjuti --}}
            <div class="db-kpi-card" style="border-color:#a7f3d0;">
                <span style="display:block;font-size:12px;font-weight:700;color:#047857;">Sudah Ditindaklanjuti</span>
                <div class="db-kpi-top">
                    <span class="db-kpi-val" style="color:#047857;">{{ $stats['selesai'] }}</span>
                </div>
                <span style="display:block;font-size:11px;font-weight:600;color:#047857;margin-top:6px;">
                    {{ $stats['rate'] }}% tingkat penyelesaian
                </span>
            </div>

            {{-- Kartu 5: Status Perbaikan --}}
            <div class="db-kpi-card" style="border-color:#fecdd3;">
                <span style="display:block;font-size:12px;font-weight:700;color:#be123c;">Status Perbaikan</span>
                <div class="db-kpi-top">
                    <span class="db-kpi-val" style="color:#e11d48;">{{ $stats['perbaikan'] }}</span>
                    <span class="db-kpi-pill" style="background:#fff1f2;color:#be123c;">Revisi</span>
                </div>
            </div>
        </div>

        {{-- ==================== 2. ROW DISTRIBUSI SEKSI / LAYANAN & PERMOHONAN TERBARU ==================== --}}
        <div class="db-main-grid">
            {{-- Kolom Kiri (5/12): Distribusi Permohonan per Seksi / per Layanan (Operator Seksi) --}}
            <div class="db-panel">
                <div class="db-panel-head">
                    <h2 style="margin:0;font-size:14px;font-weight:800;color:#0f172a;">
                        {{ $isOp ? 'Distribusi Permohonan per Layanan' : 'Distribusi Permohonan per Seksi' }}
                    </h2>
                    <a href="{{ $this->getLaporanUrl() }}" class="db-link">Laporan Lengkap →</a>
                </div>
                <div class="db-seksi-body">
                    @forelse ($seksis as $item)
                        <div>
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;font-size:12px;">
                                <span style="font-weight:700;color:#334155;line-height:1.35;">{{ $item['label'] }}</span>
                                <span style="font-weight:800;color:#0f172a;flex-shrink:0;">{{ $item['count'] }}</span>
                            </div>
                            <div class="db-bar-track">
                                <div class="db-bar-fill" style="width:{{ $item['pct'] }}%;"></div>
                            </div>
                        </div>
                    @empty
                        <p style="margin:0;font-size:12px;color:#64748b;text-align:center;padding:16px 0;">
                            Belum ada data layanan pada seksi ini.
                        </p>
                    @endforelse
                </div>
            </div>

            {{-- Kolom Kanan (7/12): 5 Permohonan Terbaru --}}
            <div class="db-panel">
                <div class="db-panel-head">
                    <h2 style="margin:0;font-size:14px;font-weight:800;color:#0f172a;">Permohonan Terbaru</h2>
                    <a href="{{ $this->getPermohonanUrl() }}" class="db-link">Lihat Semua →</a>
                </div>
                <div class="db-table-wrap">
                    <table class="db-table">
                        <thead>
                            <tr>
                                <th style="padding-left:20px;">No. Tiket</th>
                                <th>Pemohon</th>
                                <th>Seksi & Layanan</th>
                                <th>Status</th>
                                <th style="padding-right:20px;text-align:right;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recents as $app)
                                @php
                                    $katMeta = $this->getSeksiBadgeMeta($app->layanan?->kategori_seksi);
                                    $statusText = $app->status_label
                                        ?? (\App\Models\Permohonan::statusLabel($app->status ?? 1, $katMeta['label']));
                                @endphp
                                <tr>
                                    <td style="padding-left:20px;font-weight:800;color:#064e3b;white-space:nowrap;">
                                        {{ $app->no_tiket }}
                                    </td>
                                    <td style="font-weight:600;color:#1e293b;">
                                        {{ $app->nama_lengkap }}
                                    </td>
                                    <td>
                                        <span class="db-seksi-badge" style="{{ $katMeta['style'] }}">
                                            {{ $katMeta['label'] }}
                                        </span>
                                        <span style="display:block;font-size:11px;color:#475569;max-width:210px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                            {{ $app->layanan?->nama ?? '-' }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="db-status-pill" style="border-width:1px;border-style:solid;{{ $this->statusBadgeStyle($app->status ?? 1) }}">
                                            {{ $statusText }}
                                        </span>
                                    </td>
                                    <td style="padding-right:20px;text-align:right;white-space:nowrap;">
                                        <a href="{{ $this->getPermohonanUrl($app->id) }}" class="db-detail-btn">
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" style="padding:32px 20px;text-align:center;color:#64748b;font-size:12px;">
                                        Belum ada data permohonan masuk.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>