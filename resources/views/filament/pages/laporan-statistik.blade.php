<x-filament-panels::page>
    @php
        $r = $this->reportData;
        $maxSeksi = max(1, ...array_map(fn ($x) => $x['total'], $r['bySeksi'] ?: [['total' => 1]]));
        $maxLayanan = max(1, ...array_map(fn ($x) => $x['total'], $r['byLayanan'] ?: [['total' => 1]]));
    @endphp

    <div style="display:flex;flex-direction:column;gap:20px;">
        {{-- Panel Filter & Export --}}
        <div style="background:#ffffff;border:1px solid #e2e8f0;border-radius:16px;padding:18px;display:flex;flex-wrap:wrap;gap:12px;align-items:end;justify-content:space-between;">
            <div style="display:flex;flex-wrap:wrap;gap:12px;flex:1;">
                <div style="min-width:160px;">
                    <label style="display:block;font-size:11px;font-weight:700;color:#475569;margin-bottom:4px;">Rentang Waktu</label>
                    <select wire:model.live="timePreset" style="width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:10px;font-size:13px;">
                        <option value="ALL">Semua Waktu</option>
                        <option value="TODAY">Hari Ini</option>
                        <option value="7D">7 Hari Terakhir</option>
                        <option value="30D">30 Hari Terakhir</option>
                    </select>
                </div>
                <div style="min-width:180px;">
                    <label style="display:block;font-size:11px;font-weight:700;color:#475569;margin-bottom:4px;">Seksi Tujuan</label>
                    <select wire:model.live="seksiFilter" style="width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:10px;font-size:13px;">
                        <option value="ALL">Semua Seksi</option>
                        @foreach (\App\Models\Layanan::KATEGORI_OPTIONS as $kode => $label)
                            <option value="{{ $kode }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="min-width:200px;">
                    <label style="display:block;font-size:11px;font-weight:700;color:#475569;margin-bottom:4px;">Status Permohonan</label>
                    <select wire:model.live="statusFilter" style="width:100%;padding:8px 10px;border:1px solid #cbd5e1;border-radius:10px;font-size:13px;">
                        <option value="ALL">Semua Status</option>
                        @foreach (\App\Models\Permohonan::STATUS_OPTIONS as $kode => $label)
                            <option value="{{ $kode }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <button type="button" wire:click="exportCsv" style="padding:9px 16px;border-radius:10px;background:#047857;color:#ffffff;font-size:13px;font-weight:700;border:none;cursor:pointer;">
                Unduh Laporan CSV
            </button>
        </div>

        {{-- 4 KPI Ringkasan --}}
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;">
            <div style="background:#ffffff;border:1px solid #e2e8f0;border-radius:14px;padding:16px;">
                <div style="font-size:12px;font-weight:700;color:#64748b;">Total Terfilter</div>
                <div style="font-size:28px;font-weight:800;color:#0f172a;margin-top:4px;">{{ $r['total'] }}</div>
            </div>
            <div style="background:#ffffff;border:1px solid #a7f3d0;border-radius:14px;padding:16px;">
                <div style="font-size:12px;font-weight:700;color:#047857;">Sudah Ditindaklanjuti</div>
                <div style="font-size:28px;font-weight:800;color:#047857;margin-top:4px;">{{ $r['selesai'] }}</div>
            </div>
            <div style="background:#ffffff;border:1px solid #c7d2fe;border-radius:14px;padding:16px;">
                <div style="font-size:12px;font-weight:700;color:#4338ca;">Aktif (PTSP &amp; Seksi)</div>
                <div style="font-size:28px;font-weight:800;color:#4338ca;margin-top:4px;">{{ $r['aktif'] }}</div>
            </div>
            <div style="background:#ffffff;border:1px solid #fecdd3;border-radius:14px;padding:16px;">
                <div style="font-size:12px;font-weight:700;color:#be123c;">Perlu Perbaikan</div>
                <div style="font-size:28px;font-weight:800;color:#be123c;margin-top:4px;">{{ $r['perbaikan'] }}</div>
            </div>
        </div>

        {{-- Tab Distribusi: Berdasarkan Seksi vs Berdasarkan Jenis Layanan --}}
        <div style="background:#ffffff;border:1px solid #e2e8f0;border-radius:16px;padding:20px;">
            <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px;margin-bottom:16px;padding-bottom:12px;border-bottom:1px solid #f1f5f9;">
                <div>
                    <h3 style="font-size:15px;font-weight:800;color:#0f172a;margin:0;">
                        {{ $distTab === 'seksi' ? 'Distribusi Berdasarkan Seksi Tujuan' : 'Statistik Berdasarkan Jenis Layanan' }}
                    </h3>
                </div>
                <div style="display:inline-flex;gap:4px;padding:4px;background:#f1f5f9;border-radius:12px;">
                    <button type="button" wire:click="$set('distTab','seksi')" style="padding:6px 14px;border-radius:9px;font-size:12px;font-weight:700;border:none;cursor:pointer;{{ $distTab === 'seksi' ? 'background:#ffffff;color:#065f46;box-shadow:0 1px 3px rgba(0,0,0,.08);' : 'background:transparent;color:#475569;' }}">
                        Berdasarkan Seksi
                    </button>
                    <button type="button" wire:click="$set('distTab','layanan')" style="padding:6px 14px;border-radius:9px;font-size:12px;font-weight:700;border:none;cursor:pointer;{{ $distTab === 'layanan' ? 'background:#ffffff;color:#065f46;box-shadow:0 1px 3px rgba(0,0,0,.08);' : 'background:transparent;color:#475569;' }}">
                        Berdasarkan Jenis Layanan
                    </button>
                </div>
            </div>

            @if ($distTab === 'seksi')
                <div style="display:flex;flex-direction:column;gap:12px;">
                    @foreach ($r['bySeksi'] as $row)
                        <div>
                            <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:4px;">
                                <span style="font-weight:700;color:#1e293b;">{{ $row['label'] }} <span style="color:#64748b;font-weight:500;">({{ $row['selesai'] }} selesai)</span></span>
                                <strong style="color:#0f172a;">{{ $row['total'] }}</strong>
                            </div>
                            <div style="width:100%;height:10px;background:#f1f5f9;border-radius:999px;overflow:hidden;">
                                <div style="height:100%;background:#059669;border-radius:999px;width:{{ round(($row['total'] / $maxSeksi) * 100) }}%;"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div style="display:flex;flex-direction:column;gap:10px;">
                    @forelse ($r['byLayanan'] as $idx => $row)
                        <div style="padding:12px;border-radius:12px;background:#f8fafc;border:1px solid #e2e8f0;">
                            <div style="display:flex;justify-content:space-between;gap:10px;font-size:13px;margin-bottom:6px;">
                                <strong style="color:#0f172a;">{{ $idx + 1 }}. {{ $row['nama'] }} <span style="font-size:11px;color:#047857;">[{{ $row['seksi'] }}]</span></strong>
                                <strong style="color:#065f46;">{{ $row['total'] }} permohonan</strong>
                            </div>
                            <div style="width:100%;height:8px;background:#e2e8f0;border-radius:999px;overflow:hidden;">
                                <div style="height:100%;background:#059669;width:{{ round(($row['total'] / $maxLayanan) * 100) }}%;"></div>
                            </div>
                            <div style="margin-top:6px;font-size:11px;color:#475569;">
                                Selesai: <strong>{{ $row['selesai'] }}</strong> • Perbaikan: <strong style="color:#be123c;">{{ $row['perbaikan'] }}</strong>
                            </div>
                        </div>
                    @empty
                        <p style="font-size:13px;color:#64748b;text-align:center;padding:24px 0;">Belum ada data pada filter yang dipilih.</p>
                    @endforelse
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>