<x-filament-panels::page>
    @php
        $r = $this->reportData ?? [];
        $total = $r['total'] ?? 0;
        $bySeksi = $r['bySeksi'] ?? [];
        $byLayanan = $r['byLayanan'] ?? [];
        $byDate = $r['byDate'] ?? [];
        $statusBreakdown = $r['statusBreakdown'] ?? [];
        $maxSeksi = max(1, ...array_map(fn ($x) => $x['total'], $bySeksi ?: [['total' => 1]]));
        $maxLayanan = max(1, ...array_map(fn ($x) => $x['total'], $byLayanan ?: [['total' => 1]]));

        $seksiColors = [
            'SEKJEN'          => 'background:#f1f5f9;color:#334155;border-color:#e2e8f0;',
            'BIMAS_ISLAM'     => 'background:#d1fae5;color:#065f46;border-color:#a7f3d0;',
            'PENDMA'          => 'background:#e0f2fe;color:#075985;border-color:#bae6fd;',
            'PAIS'            => 'background:#fef3c7;color:#92400e;border-color:#fde68a;',
            'PD_PONTREN'      => 'background:#ede9fe;color:#5b21b6;border-color:#ddd6fe;',
            'LAYANAN_KRISTEN' => 'background:#ffe4e6;color:#9f1239;border-color:#fecdd3;',
            'LAYANAN_KATOLIK' => 'background:#fce7f3;color:#9d174d;border-color:#fbcfe8;',
        ];

        // Kalkulasi Grafik Tren Harian (SVG Bar Chart)
        $dateKeys = array_keys($byDate);
        $maxDateVal = max(1, ...array_values($byDate ?: [1]));
        $barW = 40;
        $barGap = 18;
        $chartW = max(360, count($dateKeys) * ($barW + $barGap) + 40);

        // Kalkulasi Grafik Donut 5 Status
        $radius = 52;
        $circumference = 2 * M_PI * $radius;
        $donutOffset = 0.0;
        $donutSegments = [];
        foreach ($statusBreakdown as $sp) {
            $frac = $total > 0 ? ($sp['count'] / $total) : 0;
            $segLen = $frac * $circumference;
            $donutSegments[] = [
                'label'  => $sp['label'],
                'color'  => $sp['color'],
                'count'  => $sp['count'],
                'segLen' => $segLen,
                'offset' => -$donutOffset,
            ];
            $donutOffset += $segLen;
        }
    @endphp

    <style>
        .lp-wrap { display:flex; flex-direction:column; gap:20px; font-family:'Inter',system-ui,sans-serif; }
        .lp-card { background:#ffffff; border:1px solid #e2e8f0; border-radius:18px; padding:18px 20px; box-shadow:0 1px 3px rgba(15,23,42,.04); }
        .lp-filter-head { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin-bottom:14px; }
        .lp-filter-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; }
        .lp-kpi-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:12px; }
        .lp-charts-grid { display:grid; grid-template-columns:7fr 5fr; gap:18px; }
        @media (max-width:1024px) {
            .lp-filter-grid { grid-template-columns:repeat(2,minmax(0,1fr)); }
            .lp-charts-grid { grid-template-columns:1fr; }
        }
        @media (max-width:640px) {
            .lp-filter-grid, .lp-kpi-grid { grid-template-columns:1fr; }
        }
        .lp-label { display:block; font-size:11px; font-weight:700; color:#475569; margin-bottom:4px; }
        .lp-select, .lp-input { width:100%; padding:8px 11px; border:1px solid #cbd5e1; border-radius:12px; font-size:12px; font-weight:600; background:#fff; color:#0f172a; outline:none; }
        .lp-select:focus, .lp-input:focus { border-color:#059669; box-shadow:0 0 0 2px rgba(5,150,105,.18); }
        .lp-btn { display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:8px 14px; border-radius:12px; font-size:12px; font-weight:700; border:1px solid transparent; cursor:pointer; transition:all .15s; }
        .lp-btn-outline { background:#fff; color:#475569; border-color:#cbd5e1; }
        .lp-btn-outline:hover { background:#f8fafc; }
        .lp-btn-emerald { background:#047857; color:#fff; }
        .lp-btn-emerald:hover { background:#065f46; }
        .lp-kpi { background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:16px; }
        .lp-badge { display:inline-block; padding:2px 8px; border-radius:7px; border:1px solid transparent; font-size:10px; font-weight:800; line-height:1.4; }
        .lp-seg-wrap { display:inline-flex; padding:4px; border-radius:12px; background:#f1f5f9; border:1px solid #e2e8f0; gap:4px; }
        .lp-seg-btn { padding:6px 14px; border-radius:8px; font-size:12px; font-weight:700; border:none; cursor:pointer; transition:all .15s; }
    </style>

    <div class="lp-wrap">
        {{-- 1. PANEL FILTER LAPORAN & VISUALISASI GRAFIK --}}
        <div class="lp-card">
            <div class="lp-filter-head">
                <div>
                    <h2 style="margin:0;font-size:14px;font-weight:800;color:#0f172a;">Filter Laporan &amp; Visualisasi Grafik</h2>
                    <p style="margin:2px 0 0 0;font-size:11px;color:#64748b;">Saring data berdasarkan rentang waktu, seksi tujuan, dan status permohonan.</p>
                </div>
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    <button type="button" wire:click="resetFilters" class="lp-btn lp-btn-outline">
                        Reset Filter
                    </button>
                    @if ($this->canExport())
                        <button type="button" wire:click="exportCsv" class="lp-btn lp-btn-emerald">
                            Unduh CSV
                        </button>
                    @endif
                </div>
            </div>

            <div class="lp-filter-grid">
                <div>
                    <label class="lp-label">Rentang Waktu</label>
                    <select wire:model.live="timePreset" class="lp-select">
                        <option value="ALL">Semua Waktu</option>
                        <option value="TODAY">Hari Ini</option>
                        <option value="7D">7 Hari Terakhir</option>
                        <option value="14D">14 Hari Terakhir</option>
                        <option value="30D">30 Hari Terakhir</option>
                        <option value="CUSTOM">Tanggal Kustom</option>
                    </select>
                </div>

                <div>
                    <label class="lp-label">Seksi Tujuan</label>
                    @if ($this->isSeksiLocked())
                        <div style="padding:8px 11px;border-radius:12px;border:1px solid #bae6fd;background:#e0f2fe;color:#075985;font-size:12px;font-weight:700;">
                            {{ str_replace('_', ' ', auth()->user()->seksi ?? '-') }}
                        </div>
                    @else
                        <select wire:model.live="seksiFilter" class="lp-select">
                            <option value="ALL">Semua Seksi</option>
                            @foreach (\App\Models\Layanan::KATEGORI_OPTIONS as $kode => $lbl)
                                <option value="{{ $kode }}">{{ str_replace('_', ' ', $kode) }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>

                <div>
                    <label class="lp-label">Status Permohonan</label>
                    <select wire:model.live="statusFilter" class="lp-select">
                        <option value="ALL">Semua Status</option>
                        @foreach (\App\Models\Permohonan::STATUS_OPTIONS as $stKey => $stLabel)
                            <option value="{{ $stKey }}">{{ $stLabel }}</option>
                        @endforeach
                    </select>
                </div>

                @if ($timePreset === 'CUSTOM')
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                        <div>
                            <label class="lp-label">Mulai</label>
                            <input type="date" wire:model.live="startDate" class="lp-input" style="padding:7px 8px;" />
                        </div>
                        <div>
                            <label class="lp-label">Sampai</label>
                            <input type="date" wire:model.live="endDate" class="lp-input" style="padding:7px 8px;" />
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- 2. KPI LAPORAN TERFILTER (4 KARTU) --}}
        <div class="lp-kpi-grid">
            <div class="lp-kpi">
                <span style="display:block;font-size:11px;font-weight:700;color:#64748b;">Total Terfilter</span>
                <span style="display:block;font-size:26px;font-weight:800;color:#0f172a;margin-top:4px;">{{ $r['total'] }}</span>
            </div>
            <div class="lp-kpi" style="border-color:#a7f3d0;">
                <span style="display:block;font-size:11px;font-weight:700;color:#047857;">Sudah Ditindaklanjuti</span>
                <span style="display:block;font-size:26px;font-weight:800;color:#047857;margin-top:4px;">{{ $r['selesai'] }}</span>
            </div>
            <div class="lp-kpi" style="border-color:#c7d2fe;">
                <span style="display:block;font-size:11px;font-weight:700;color:#4338ca;">Aktif (PTSP &amp; Seksi)</span>
                <span style="display:block;font-size:26px;font-weight:800;color:#4338ca;margin-top:4px;">{{ $r['aktif'] }}</span>
            </div>
            <div class="lp-kpi" style="border-color:#fecdd3;">
                <span style="display:block;font-size:11px;font-weight:700;color:#be123c;">Perlu Perbaikan</span>
                <span style="display:block;font-size:26px;font-weight:800;color:#be123c;margin-top:4px;">{{ $r['perbaikan'] }}</span>
            </div>
        </div>

        {{-- 3. ROW CHARTS: GRAFIK TREN HARIAN + DONUT DISTRIBUSI 5 STATUS --}}
        <div class="lp-charts-grid">
            {{-- Grafik Tren Harian (SVG Bar Chart) --}}
            <div class="lp-card" style="display:flex;flex-direction:column;gap:12px;">
                <h3 style="margin:0;font-size:14px;font-weight:800;color:#0f172a;">Grafik Tren Harian Permohonan</h3>
                @if (count($dateKeys) === 0)
                    <div style="padding:48px 0;text-align:center;font-size:12px;color:#94a3b8;">
                        Tidak ada data pada filter yang dipilih.
                    </div>
                @else
                    <div style="width:100%;overflow-x:auto;">
                        <svg viewBox="0 0 {{ $chartW }} 180" style="width:100%;height:192px;min-width:320px;">
                            @foreach ($dateKeys as $idx => $dKey)
                                @php
                                    $val = $r['byDate'][$dKey];
                                    $h = (int) round(($val / $maxDateVal) * 120);
                                    $x = 24 + $idx * ($barW + $barGap);
                                    $y = 140 - $h;
                                    $shortLbl = substr($dKey, 5);
                                @endphp
                                <g>
                                    <rect x="{{ $x }}" y="{{ $y }}" width="{{ $barW }}" height="{{ $h }}" rx="8" fill="#047857"></rect>
                                    <text x="{{ $x + ($barW / 2) }}" y="{{ $y - 6 }}" text-anchor="middle" font-size="11" font-weight="700" fill="#0f172a">{{ $val }}</text>
                                    <text x="{{ $x + ($barW / 2) }}" y="160" text-anchor="middle" font-size="10" fill="#64748b">{{ $shortLbl }}</text>
                                </g>
                            @endforeach
                        </svg>
                    </div>
                @endif
            </div>

            {{-- Grafik Donut Distribusi Status Permohonan --}}
            <div class="lp-card" style="display:flex;flex-direction:column;gap:12px;">
                <h3 style="margin:0;font-size:14px;font-weight:800;color:#0f172a;">Distribusi Status Permohonan</h3>
                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:20px;padding-top:6px;">
                    <svg viewBox="0 0 140 140" style="width:144px;height:144px;flex-shrink:0;margin:0 auto;">
                        <circle cx="70" cy="70" r="{{ $radius }}" fill="transparent" stroke="#e2e8f0" stroke-width="18"></circle>
                        @foreach ($donutSegments as $seg)
                            @if ($seg['segLen'] > 0)
                                <circle
                                    cx="70"
                                    cy="70"
                                    r="{{ $radius }}"
                                    fill="transparent"
                                    stroke="{{ $seg['color'] }}"
                                    stroke-width="18"
                                    stroke-dasharray="{{ number_format($seg['segLen'], 2, '.', '') }} {{ number_format($circumference, 2, '.', '') }}"
                                    stroke-dashoffset="{{ number_format($seg['offset'], 2, '.', '') }}"
                                    transform="rotate(-90 70 70)"
                                ></circle>
                            @endif
                        @endforeach
                        <text x="70" y="68" text-anchor="middle" font-size="20" font-weight="800" fill="#0f172a">{{ $total }}</text>
                        <text x="70" y="84" text-anchor="middle" font-size="10" fill="#64748b">Tiket</text>
                    </svg>

                    <div style="flex:1;min-width:165px;display:flex;flex-direction:column;gap:8px;font-size:12px;">
                        @foreach ($donutSegments as $seg)
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
                                <span style="display:flex;align-items:center;gap:8px;color:#334155;font-weight:500;">
                                    <span style="width:10px;height:10px;border-radius:999px;flex-shrink:0;background:{{ $seg['color'] }};"></span>
                                    {{ $seg['label'] }}
                                </span>
                                <strong style="color:#0f172a;font-weight:800;">{{ $seg['count'] }}</strong>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- 4. TAB DISTRIBUSI: BERDASARKAN SEKSI VS BERDASARKAN JENIS LAYANAN --}}
        <div class="lp-card" style="display:flex;flex-direction:column;gap:16px;">
            <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;padding-bottom:12px;border-bottom:1px solid #f1f5f9;">
                <div>
                    <h3 style="margin:0;font-size:14px;font-weight:800;color:#0f172a;">
                        {{ $distTab === 'seksi' ? 'Distribusi Berdasarkan Seksi Tujuan' : 'Statistik Berdasarkan Jenis Layanan' }}
                    </h3>
                    <p style="margin:2px 0 0 0;font-size:11px;color:#64748b;">
                        {{ $distTab === 'seksi'
                            ? 'Perbandingan volume permohonan pada setiap seksi/penyelenggara.'
                            : 'Peringkat volume permohonan beserta rincian status untuk masing-masing jenis layanan.' }}
                    </p>
                </div>
                <div class="lp-seg-wrap">
                    <button
                        type="button"
                        wire:click="$set('distTab', 'seksi')"
                        class="lp-seg-btn"
                        style="{{ $distTab === 'seksi' ? 'background:#ffffff;color:#065f46;box-shadow:0 1px 3px rgba(0,0,0,.08);' : 'background:transparent;color:#475569;' }}"
                    >
                        Berdasarkan Seksi
                    </button>
                    <button
                        type="button"
                        wire:click="$set('distTab', 'layanan')"
                        class="lp-seg-btn"
                        style="{{ $distTab === 'layanan' ? 'background:#ffffff;color:#065f46;box-shadow:0 1px 3px rgba(0,0,0,.08);' : 'background:transparent;color:#475569;' }}"
                    >
                        Berdasarkan Jenis Layanan
                    </button>
                </div>
            </div>

            @if ($total === 0)
                <p style="font-size:12px;color:#94a3b8;text-align:center;padding:24px 0;margin:0;">
                    Tidak ada data untuk ditampilkan.
                </p>
            @elseif ($distTab === 'seksi')
                <div style="display:flex;flex-direction:column;gap:12px;">
                    @foreach ($r['bySeksi'] as $row)
                        @php
                            $pctOfTotal = $total > 0 ? round(($row['total'] / $total) * 100) : 0;
                            $barPct = round(($row['total'] / $maxSeksi) * 100);
                            $badgeStyle = $seksiColors[$row['kode']] ?? $seksiColors['SEKJEN'];
                        @endphp
                        <div style="display:flex;flex-direction:column;gap:5px;">
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:12px;">
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <span class="lp-badge" style="{{ $badgeStyle }}">{{ $row['label'] }}</span>
                                    <span style="font-size:11px;color:#64748b;">({{ $row['selesai'] }} selesai)</span>
                                </div>
                                <strong style="color:#0f172a;">{{ $row['total'] }} ({{ $pctOfTotal }}%)</strong>
                            </div>
                            <div style="width:100%;height:10px;background:#f1f5f9;border-radius:999px;overflow:hidden;">
                                <div style="height:100%;background:#059669;border-radius:999px;width:{{ $barPct }}%;"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div style="display:flex;flex-direction:column;gap:10px;">
                    @foreach ($r['byLayanan'] as $idx => $row)
                        @php
                            $pctOfTotal = $total > 0 ? round(($row['total'] / $total) * 100) : 0;
                            $barPct = round(($row['total'] / $maxLayanan) * 100);
                            $badgeStyle = $seksiColors[$row['kode']] ?? $seksiColors['SEKJEN'];
                        @endphp
                        <div style="padding:12px 14px;border-radius:14px;background:#f8fafc;border:1px solid #e2e8f0;display:flex;flex-direction:column;gap:8px;">
                            <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;font-size:12px;">
                                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;min-width:0;">
                                    <span style="width:20px;height:20px;border-radius:6px;background:#047857;color:#fff;font-size:10px;font-weight:800;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">
                                        {{ $idx + 1 }}
                                    </span>
                                    <strong style="color:#0f172a;">{{ $row['nama'] }}</strong>
                                    <span class="lp-badge" style="{{ $badgeStyle }}">{{ $row['seksi'] }}</span>
                                </div>
                                <strong style="color:#064e3b;white-space:nowrap;">{{ $row['total'] }} permohonan ({{ $pctOfTotal }}%)</strong>
                            </div>
                            <div style="width:100%;height:8px;background:#e2e8f0;border-radius:999px;overflow:hidden;">
                                <div style="height:100%;background:#059669;border-radius:999px;width:{{ $barPct }}%;"></div>
                            </div>
                            <div style="display:flex;flex-wrap:wrap;gap:12px;font-size:11px;font-weight:700;">
                                <span style="color:#047857;">Selesai: {{ $row['selesai'] }}</span>
                                <span style="color:#4338ca;">PTSP / Proses: {{ $row['proses'] }}</span>
                                <span style="color:#be123c;">Perbaikan: {{ $row['perbaikan'] }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>