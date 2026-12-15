<x-filament-panels::page>
    @php
        $records = $this->records;
        $viewRecord = $this->viewRecord;
        $canManage = $this->canManage();

        $seksiColors = [
            'SEKJEN'          => 'background:#f1f5f9;color:#334155;border-color:#e2e8f0;',
            'BIMAS_ISLAM'     => 'background:#d1fae5;color:#065f46;border-color:#a7f3d0;',
            'PENDMA'          => 'background:#e0f2fe;color:#075985;border-color:#bae6fd;',
            'PAIS'            => 'background:#fef3c7;color:#92400e;border-color:#fde68a;',
            'PD_PONTREN'      => 'background:#ede9fe;color:#5b21b6;border-color:#ddd6fe;',
            'LAYANAN_KRISTEN' => 'background:#ffe4e6;color:#9f1239;border-color:#fecdd3;',
            'LAYANAN_KATOLIK' => 'background:#fce7f3;color:#9d174d;border-color:#fbcfe8;',
        ];
    @endphp

    <style>
        .ml-wrap { display:flex; flex-direction:column; gap:18px; font-family:'Inter',system-ui,sans-serif; }
        .ml-top { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; }
        .ml-card { background:#ffffff; border:1px solid #e2e8f0; border-radius:18px; overflow:hidden; box-shadow:0 1px 3px rgba(15,23,42,.04); }
        .ml-toolbar { padding:16px; border-bottom:1px solid #e2e8f0; display:flex; flex-wrap:wrap; gap:10px; align-items:center; justify-content:space-between; }
        .ml-input, .ml-select { padding:8px 12px; border:1px solid #cbd5e1; border-radius:12px; font-size:12px; background:#fff; color:#0f172a; outline:none; }
        .ml-input:focus, .ml-select:focus { border-color:#059669; box-shadow:0 0 0 2px rgba(5,150,105,.18); }
        .ml-table-wrap { width:100%; overflow-x:auto; }
        .ml-table { width:100%; border-collapse:collapse; text-align:left; font-size:12px; }
        .ml-table thead { background:#f8fafc; border-bottom:1px solid #e2e8f0; }
        .ml-table th { padding:12px 14px; font-size:10px; font-weight:800; color:#64748b; text-transform:uppercase; letter-spacing:.04em; white-space:nowrap; }
        .ml-table td { padding:13px 14px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
        .ml-table tr:hover td { background:#f8fafc; }
        .ml-badge { display:inline-block; padding:3px 9px; border-radius:8px; border:1px solid transparent; font-size:10px; font-weight:800; line-height:1.4; }
        .ml-btn { display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:7px 12px; border-radius:10px; font-size:11px; font-weight:700; border:1px solid transparent; cursor:pointer; text-decoration:none; transition:all .15s; }
        .ml-btn-emerald { background:#047857; color:#fff; }
        .ml-btn-emerald:hover { background:#065f46; }
        .ml-btn-emerald-soft { background:#ecfdf5; color:#065f46; border-color:#a7f3d0; }
        .ml-btn-emerald-soft:hover { background:#d1fae5; }
        .ml-btn-slate-soft { background:#f1f5f9; color:#334155; }
        .ml-btn-slate-soft:hover { background:#e2e8f0; }
        .ml-btn-rose { background:#e11d48; color:#fff; }
        .ml-btn-rose:hover { background:#be123c; }
        .ml-btn-rose-soft { background:#fff1f2; color:#be123c; border-color:#fecdd3; }
        .ml-btn-rose-soft:hover { background:#ffe4e6; }
        .ml-btn-outline { background:#fff; color:#334155; border-color:#cbd5e1; }
        .ml-btn-outline:hover { background:#f8fafc; }
        .ml-switch { position:relative; width:40px; height:22px; border-radius:999px; border:none; padding:2px; cursor:pointer; transition:background .15s; display:inline-flex; align-items:center; }
        .ml-switch-knob { width:18px; height:18px; border-radius:999px; background:#fff; box-shadow:0 1px 3px rgba(0,0,0,.22); transition:transform .15s; }
        .ml-footer { padding:12px 16px; background:#f8fafc; border-top:1px solid #e2e8f0; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; font-size:12px; }
        .ml-modal-backdrop { position:fixed; inset:0; z-index:60; background:rgba(15,23,42,.62); backdrop-filter:blur(2px); display:flex; align-items:center; justify-content:center; padding:16px; overflow-y:auto; }
        .ml-modal { background:#fff; border-radius:24px; width:100%; max-width:780px; max-height:90vh; overflow-y:auto; border:1px solid #e2e8f0; box-shadow:0 24px 50px rgba(15,23,42,.28); padding:22px 24px; }
        .ml-section { padding:16px; border-radius:16px; background:#f8fafc; border:1px solid #e2e8f0; display:flex; flex-direction:column; gap:12px; }
        .ml-grid-2 { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
        @media (max-width:680px) { .ml-grid-2 { grid-template-columns:1fr; } }
    </style>

    <div class="ml-wrap">
        {{-- Header Atas + Tombol Aksi Utama (Identik Template) --}}
        <div class="ml-top">
            <div>
                <h2 style="margin:0;font-size:16px;font-weight:800;color:#0f172a;">Master Layanan (Skema Filament v5)</h2>
                <p style="margin:3px 0 0 0;font-size:12px;color:#64748b;">Perubahan status aktif/nonaktif atau tambah layanan langsung tersinkronisasi ke portal publik.</p>
            </div>
            @if ($canManage)
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                    @if (count($selectedIds) > 0)
                        <button type="button" wire:click="confirmDeleteBulk" class="ml-btn ml-btn-rose" style="padding:9px 14px;">
                            Hapus Terpilih ({{ count($selectedIds) }})
                        </button>
                    @endif
                    <button type="button" wire:click="openFormModal()" class="ml-btn ml-btn-emerald" style="padding:9px 16px;font-size:12px;">
                        + Tambah Layanan Baru
                    </button>
                </div>
            @endif
        </div>

        {{-- Kartu Toolbar + Tabel Master Layanan --}}
        <div class="ml-card">
            <div class="ml-toolbar">
                <div style="flex:1;min-width:220px;max-width:360px;">
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari nama layanan atau SLA..."
                        class="ml-input"
                        style="width:100%;"
                    />
                </div>
                <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                    @if (! $this->isSeksiLocked())
                        <select wire:model.live="kategoriFilter" class="ml-select" style="font-weight:600;">
                            <option value="ALL">Semua Kategori</option>
                            @foreach (\App\Models\Layanan::KATEGORI_OPTIONS as $kode => $lbl)
                                <option value="{{ $kode }}">{{ str_replace('_', ' ', $kode) }}</option>
                            @endforeach
                        </select>
                    @else
                        <span class="ml-badge" style="background:#e0f2fe;color:#075985;border-color:#bae6fd;padding:6px 10px;">
                            Seksi: {{ str_replace('_', ' ', auth()->user()->seksi ?? '') }}
                        </span>
                    @endif
                    <select wire:model.live="activeFilter" class="ml-select" style="font-weight:600;">
                        <option value="ALL">Semua Publikasi</option>
                        <option value="ACTIVE">Hanya Aktif</option>
                        <option value="INACTIVE">Nonaktif</option>
                    </select>
                </div>
            </div>

            <div class="ml-table-wrap">
                <table class="ml-table">
                    <thead>
                        <tr>
                            @if ($canManage)
                                <th style="width:40px;">
                                    <input type="checkbox" wire:model.live="selectAll" style="accent-color:#047857;cursor:pointer;" />
                                </th>
                            @endif
                            <th>Kategori</th>
                            <th>Nama Layanan</th>
                            <th>SLA</th>
                            <th>Berkas / Alur</th>
                            <th>Aktif</th>
                            <th style="text-align:right;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($records as $svc)
                            @php
                                $katKey = $svc->kategori_seksi;
                                $katLabel = str_replace('_', ' ', $katKey);
                                $katStyle = $seksiColors[$katKey] ?? $seksiColors['SEKJEN'];
                                $dokCount = is_array($svc->dokumen_wajib) ? count($svc->dokumen_wajib) : 0;
                                $alurCount = is_array($svc->alur_pelayanan) ? count($svc->alur_pelayanan) : 0;
                            @endphp
                            <tr wire:key="ml-row-{{ $svc->id }}">
                                @if ($canManage)
                                    <td>
                                        <input type="checkbox" wire:model.live="selectedIds" value="{{ $svc->id }}" style="accent-color:#047857;cursor:pointer;" />
                                    </td>
                                @endif
                                <td style="white-space:nowrap;">
                                    <span class="ml-badge" style="{{ $katStyle }}">{{ $katLabel }}</span>
                                </td>
                                <td style="font-weight:700;color:#0f172a;">
                                    {{ $svc->nama }}
                                </td>
                                <td style="color:#475569;white-space:nowrap;">
                                    {{ $svc->estimasi_sla }}
                                </td>
                                <td style="color:#64748b;font-size:11px;white-space:nowrap;">
                                    {{ $dokCount }} berkas &bull; {{ $alurCount }} alur
                                </td>
                                <td>
                                    @if ($canManage)
                                        <button
                                            type="button"
                                            wire:click="toggleActive({{ $svc->id }})"
                                            class="ml-switch"
                                            style="background:{{ $svc->is_active ? '#059669' : '#cbd5e1' }};"
                                            title="Toggle Aktif di Portal Publik"
                                        >
                                            <span class="ml-switch-knob" style="transform:translateX({{ $svc->is_active ? '18px' : '0px' }});"></span>
                                        </button>
                                    @else
                                        <span class="ml-badge" style="{{ $svc->is_active ? 'background:#d1fae5;color:#065f46;border-color:#a7f3d0;' : 'background:#f1f5f9;color:#64748b;border-color:#e2e8f0;' }}">
                                            {{ $svc->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    @endif
                                </td>
                                <td style="text-align:right;white-space:nowrap;">
                                    <div style="display:inline-flex;gap:5px;align-items:center;">
                                        <button type="button" wire:click="openViewModal({{ $svc->id }})" class="ml-btn ml-btn-slate-soft">Detail</button>
                                        @if ($canManage)
                                            <button type="button" wire:click="openFormModal({{ $svc->id }})" class="ml-btn ml-btn-emerald-soft">Edit</button>
                                            <button type="button" wire:click="confirmDeleteSingle({{ $svc->id }})" class="ml-btn ml-btn-rose-soft">Hapus</button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManage ? 7 : 6 }}" style="text-align:center;padding:36px 16px;color:#64748b;">
                                    Tidak ada data layanan yang cocok.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Footer Pagination --}}
            <div class="ml-footer">
                <span style="color:#475569;font-weight:600;">
                    Menampilkan {{ $records->firstItem() ?? 0 }}–{{ $records->lastItem() ?? 0 }} dari {{ $records->total() }} layanan
                </span>
                <div style="display:flex;align-items:center;gap:5px;flex-wrap:wrap;">
                    @for ($p = 1; $p <= max(1, $records->lastPage()); $p++)
                        <button
                            type="button"
                            wire:click="gotoPage({{ $p }})"
                            class="ml-btn {{ $p === $records->currentPage() ? 'ml-btn-emerald' : 'ml-btn-outline' }}"
                            style="min-width:30px;padding:5px 8px;"
                        >
                            {{ $p }}
                        </button>
                    @endfor
                </div>
            </div>
        </div>
    </div>

    {{-- ==================== MODAL DETAIL MASTER LAYANAN ==================== --}}
    @if ($showViewModal && $viewRecord)
        @php
            $vKatStyle = $seksiColors[$viewRecord->kategori_seksi] ?? $seksiColors['SEKJEN'];
            $vSyarat = is_array($viewRecord->syarat) ? $viewRecord->syarat : [];
            $vDokumen = is_array($viewRecord->dokumen_wajib) ? $viewRecord->dokumen_wajib : [];
            $vAlur = is_array($viewRecord->alur_pelayanan) ? $viewRecord->alur_pelayanan : [];
        @endphp
        <div class="ml-modal-backdrop" wire:key="ml-view-{{ $viewRecord->id }}">
            <div class="ml-modal" style="max-width:580px;display:flex;flex-direction:column;gap:16px;">
                <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;padding-bottom:12px;border-bottom:1px solid #f1f5f9;">
                    <div>
                        <span class="ml-badge" style="{{ $vKatStyle }}">{{ str_replace('_', ' ', $viewRecord->kategori_seksi) }}</span>
                        <h3 style="margin:6px 0 0 0;font-size:16px;font-weight:800;color:#0f172a;">{{ $viewRecord->nama }}</h3>
                        <p style="margin:4px 0 0 0;font-size:12px;color:#64748b;">
                            SLA: {{ $viewRecord->estimasi_sla }} &bull; Biaya: {{ $viewRecord->biaya }} &bull; Status: <strong>{{ $viewRecord->is_active ? 'Aktif' : 'Nonaktif' }}</strong>
                        </p>
                    </div>
                    <button type="button" wire:click="closeViewModal" class="ml-btn ml-btn-outline" style="padding:5px 9px;">✕</button>
                </div>

                <div style="display:flex;flex-direction:column;gap:12px;font-size:12px;">
                    <div>
                        <strong style="display:block;color:#1e293b;margin-bottom:4px;">Persyaratan:</strong>
                        <ul style="margin:0;padding-left:18px;color:#475569;display:flex;flex-direction:column;gap:3px;">
                            @forelse ($vSyarat as $s)
                                <li>{{ is_string($s) ? $s : ($s['uraian'] ?? '-') }}</li>
                            @empty
                                <li>-</li>
                            @endforelse
                        </ul>
                    </div>
                    <div>
                        <strong style="display:block;color:#1e293b;margin-bottom:4px;">Dokumen Wajib:</strong>
                        <ul style="margin:0;padding-left:18px;color:#475569;display:flex;flex-direction:column;gap:3px;">
                            @forelse ($vDokumen as $d)
                                <li>
                                    {{ is_string($d) ? $d : ($d['nama_dokumen'] ?? $d['nama'] ?? '-') }}
                                    <span style="color:#64748b;">({{ is_string($d) ? 'PDF/JPG/PNG' : ($d['format'] ?? 'PDF/JPG/PNG') }})</span>
                                </li>
                            @empty
                                <li>-</li>
                            @endforelse
                        </ul>
                    </div>
                    <div>
                        <strong style="display:block;color:#1e293b;margin-bottom:4px;">Alur Pelayanan (SOP):</strong>
                        <ol style="margin:0;padding-left:18px;color:#475569;display:flex;flex-direction:column;gap:3px;">
                            @forelse ($vAlur as $a)
                                <li>{{ is_string($a) ? $a : ($a['tahap'] ?? '-') }}</li>
                            @empty
                                <li>-</li>
                            @endforelse
                        </ol>
                    </div>
                </div>

                <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:12px;border-top:1px solid #f1f5f9;">
                    <button type="button" wire:click="closeViewModal" class="ml-btn ml-btn-outline">Tutup</button>
                    @if ($canManage)
                        <button type="button" wire:click="editFromViewModal" class="ml-btn ml-btn-emerald">Edit Layanan</button>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- ==================== MODAL CREATE / EDIT MASTER LAYANAN (3 SECTION) ==================== --}}
    @if ($showFormModal && $canManage)
        <div class="ml-modal-backdrop" wire:key="ml-form-{{ $editId ?? 'new' }}">
            <div class="ml-modal" style="display:flex;flex-direction:column;gap:16px;">
                <div style="display:flex;align-items:center;justify-content:space-between;padding-bottom:12px;border-bottom:1px solid #f1f5f9;">
                    <h3 style="margin:0;font-size:16px;font-weight:800;color:#0f172a;">
                        {{ $editId ? 'Edit Master Layanan' : 'Tambah Master Layanan Baru' }}
                    </h3>
                    <button type="button" wire:click="closeFormModal" class="ml-btn ml-btn-outline" style="padding:5px 9px;">✕</button>
                </div>

                {{-- Section 1: Informasi Utama --}}
                <div class="ml-section">
                    <span style="font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:#065f46;">Section 1 — Informasi Utama</span>
                    <div class="ml-grid-2">
                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;color:#334155;margin-bottom:4px;">Kategori Seksi *</label>
                            @if ($this->isSeksiLocked())
                                <div style="padding:8px 12px;border-radius:12px;border:1px solid #bae6fd;background:#e0f2fe;color:#075985;font-size:12px;font-weight:700;">
                                    {{ \App\Models\Layanan::KATEGORI_OPTIONS[auth()->user()->seksi] ?? str_replace('_', ' ', auth()->user()->seksi ?? '') }}
                                </div>
                            @else
                                <select wire:model="formKategori" class="ml-select" style="width:100%;font-weight:600;">
                                    @foreach (\App\Models\Layanan::KATEGORI_OPTIONS as $kode => $lbl)
                                        <option value="{{ $kode }}">{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;color:#334155;margin-bottom:4px;">Estimasi SLA *</label>
                            <input type="text" wire:model="formSla" placeholder="Contoh: 3 Hari Kerja" class="ml-input" style="width:100%;" />
                        </div>
                        <div style="grid-column:1 / -1;">
                            <label style="display:block;font-size:11px;font-weight:700;color:#334155;margin-bottom:4px;">Nama Jenis Layanan *</label>
                            <input type="text" wire:model="formNama" placeholder="Contoh: Legalisir Ijazah Madrasah (MI/MTs/MA)" class="ml-input" style="width:100%;" />
                        </div>
                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;color:#334155;margin-bottom:4px;">Biaya Layanan *</label>
                            <input type="text" wire:model="formBiaya" placeholder="Tanpa Biaya / Gratis" class="ml-input" style="width:100%;" />
                        </div>
                        <div style="display:flex;align-items:center;gap:8px;padding-top:18px;">
                            <input id="mlFormActive" type="checkbox" wire:model="formIsActive" style="accent-color:#047857;width:15px;height:15px;cursor:pointer;" />
                            <label for="mlFormActive" style="font-size:12px;font-weight:700;color:#334155;cursor:pointer;">Tampilkan Aktif di Portal Publik</label>
                        </div>
                    </div>
                </div>

                {{-- Section 2: Persyaratan & Dokumen Wajib --}}
                <div class="ml-section">
                    <span style="font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:#065f46;">Section 2 — Persyaratan &amp; Dokumen Wajib</span>
                    <div class="ml-grid-2">
                        <div style="display:flex;flex-direction:column;gap:8px;">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <strong style="font-size:12px;color:#334155;">Daftar Persyaratan</strong>
                                <button type="button" wire:click="addSyaratRow" style="background:none;border:none;color:#047857;font-size:11px;font-weight:700;cursor:pointer;">+ Tambah</button>
                            </div>
                            @foreach ($formSyarat as $idx => $row)
                                <div wire:key="ml-syarat-{{ $idx }}" style="display:flex;gap:6px;align-items:center;">
                                    <input type="text" wire:model="formSyarat.{{ $idx }}.uraian" placeholder="Uraian persyaratan..." class="ml-input" style="flex:1;padding:7px 10px;" />
                                    <button type="button" wire:click="removeSyaratRow({{ $idx }})" class="ml-btn ml-btn-rose-soft" style="padding:6px 9px;">✕</button>
                                </div>
                            @endforeach
                        </div>

                        <div style="display:flex;flex-direction:column;gap:8px;">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <strong style="font-size:12px;color:#334155;">Dokumen Wajib Diunggah</strong>
                                <button type="button" wire:click="addDokumenRow" style="background:none;border:none;color:#047857;font-size:11px;font-weight:700;cursor:pointer;">+ Tambah</button>
                            </div>
                            @foreach ($formDokumen as $idx => $row)
                                <div wire:key="ml-dok-{{ $idx }}" style="display:flex;gap:6px;align-items:center;">
                                    <input type="text" wire:model="formDokumen.{{ $idx }}.nama_dokumen" placeholder="Nama berkas wajib..." class="ml-input" style="flex:1;padding:7px 10px;" />
                                    <select wire:model="formDokumen.{{ $idx }}.format" class="ml-select" style="padding:7px 8px;font-weight:600;">
                                        <option value="PDF/JPG/PNG">PDF/JPG/PNG</option>
                                        <option value="PDF">PDF Saja</option>
                                    </select>
                                    <button type="button" wire:click="removeDokumenRow({{ $idx }})" class="ml-btn ml-btn-rose-soft" style="padding:6px 9px;">✕</button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Section 3: Alur Pelayanan SOP --}}
                <div class="ml-section">
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <span style="font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.05em;color:#065f46;">Section 3 — Alur Pelayanan (SOP)</span>
                        <button type="button" wire:click="addAlurRow" style="background:none;border:none;color:#047857;font-size:11px;font-weight:700;cursor:pointer;">+ Tambah Tahapan</button>
                    </div>
                    <div style="display:flex;flex-direction:column;gap:7px;">
                        @foreach ($formAlur as $idx => $row)
                            <div wire:key="ml-alur-{{ $idx }}" style="display:flex;gap:6px;align-items:center;">
                                <input type="text" wire:model="formAlur.{{ $idx }}.tahap" placeholder="Deskripsi tahapan SOP..." class="ml-input" style="flex:1;padding:7px 10px;" />
                                <button type="button" wire:click="moveAlurRow({{ $idx }}, -1)" class="ml-btn ml-btn-outline" style="padding:6px 8px;" title="Naik">↑</button>
                                <button type="button" wire:click="moveAlurRow({{ $idx }}, 1)" class="ml-btn ml-btn-outline" style="padding:6px 8px;" title="Turun">↓</button>
                                <button type="button" wire:click="removeAlurRow({{ $idx }})" class="ml-btn ml-btn-rose-soft" style="padding:6px 9px;">✕</button>
                            </div>
                        @endforeach
                    </div>
                </div>

                @if ($formError !== '')
                    <div style="padding:10px 12px;border-radius:10px;background:#ffe4e6;border:1px solid #fda4af;font-size:11px;font-weight:700;color:#9f1239;">
                        {{ $formError }}
                    </div>
                @endif

                <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:4px;">
                    <button type="button" wire:click="closeFormModal" class="ml-btn ml-btn-outline">Batal</button>
                    <button type="button" wire:click="saveForm" class="ml-btn ml-btn-emerald" style="padding:9px 18px;">Simpan Layanan</button>
                </div>
            </div>
        </div>
    @endif

    {{-- ==================== MODAL KONFIRMASI HAPUS ==================== --}}
    @if ($showDeleteModal)
        <div class="ml-modal-backdrop" style="z-index:75;">
            <div class="ml-modal" style="max-width:380px;text-align:center;">
                <div style="width:46px;height:46px;border-radius:14px;background:#ffe4e6;color:#e11d48;font-size:20px;font-weight:800;display:flex;align-items:center;justify-content:center;margin:0 auto 12px auto;">!</div>
                <h3 style="margin:0;font-size:16px;font-weight:800;color:#0f172a;">{{ $deleteModalTitle }}</h3>
                <p style="margin:6px 0 18px 0;font-size:12px;color:#64748b;">{{ $deleteModalMessage }}</p>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                    <button type="button" wire:click="cancelDelete" class="ml-btn ml-btn-outline" style="padding:10px;">Batal</button>
                    <button type="button" wire:click="executeDelete" class="ml-btn ml-btn-rose" style="padding:10px;">Ya, Hapus</button>
                </div>
            </div>
        </div>
    @endif
</x-filament-panels::page>