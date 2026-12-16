@php
    $items = $this->items;
    $presets = \App\Models\KategoriSeksi::colorPresets();
    $canManage = $this->canManage();
@endphp

<x-filament-panels::page>
    <style>
        .ks-wrap { display:flex; flex-direction:column; gap:12px; font-family:'Inter',system-ui,sans-serif; color:#0f172a; }
        .ks-top { display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:10px; }
        .ks-card { background:#ffffff; border:1px solid #e2e8f0; border-radius:14px; overflow:hidden; box-shadow:0 1px 2px rgba(15,23,42,.04); }
        .ks-toolbar { padding:12px 14px; border-bottom:1px solid #e2e8f0; display:flex; flex-wrap:wrap; gap:8px; align-items:center; justify-content:space-between; }
        .ks-input, .ks-select { padding:7px 11px; border:1px solid #cbd5e1; border-radius:10px; font-size:12px; background:#fff; color:#0f172a; outline:none; }
        .ks-input:focus, .ks-select:focus { border-color:#059669; box-shadow:0 0 0 2px rgba(5,150,105,.18); }
        .ks-table-wrap { width:100%; overflow-x:auto; }
        .ks-table { width:100%; border-collapse:collapse; text-align:left; font-size:12px; }
        .ks-table thead { background:#f8fafc; border-bottom:1px solid #e2e8f0; }
        .ks-table th { padding:10px 14px; font-size:10px; font-weight:800; color:#64748b; text-transform:uppercase; letter-spacing:.04em; white-space:nowrap; }
        .ks-table td { padding:11px 14px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
        .ks-table tbody tr:hover td { background:#f8fafc; }
        .ks-badge { display:inline-block; padding:3px 9px; border-radius:7px; border:1px solid transparent; font-size:10.5px; font-weight:800; line-height:1.4; }
        .ks-btn { display:inline-flex; align-items:center; justify-content:center; gap:5px; padding:6px 12px; border-radius:9px; font-size:11.5px; font-weight:700; border:1px solid transparent; cursor:pointer; transition:all .15s; }
        .ks-btn-emerald { background:#047857; color:#fff; }
        .ks-btn-emerald:hover { background:#065f46; }
        .ks-btn-emerald-soft { background:#ecfdf5; color:#065f46; border-color:#a7f3d0; }
        .ks-btn-emerald-soft:hover { background:#d1fae5; }
        .ks-btn-rose { background:#e11d48; color:#fff; }
        .ks-btn-rose:hover { background:#be123c; }
        .ks-btn-rose-soft { background:#fff1f2; color:#be123c; border-color:#fecdd3; }
        .ks-btn-rose-soft:hover { background:#ffe4e6; }
        .ks-btn-outline { background:#fff; color:#334155; border-color:#cbd5e1; }
        .ks-btn-outline:hover { background:#f8fafc; }
        .ks-switch { position:relative; width:38px; height:20px; border-radius:999px; border:none; padding:2px; cursor:pointer; transition:background .15s; display:inline-flex; align-items:center; }
        .ks-switch-knob { width:16px; height:16px; border-radius:999px; background:#fff; box-shadow:0 1px 3px rgba(0,0,0,.22); transition:transform .15s; }
        .ks-modal-backdrop { position:fixed; inset:0; z-index:60; background:rgba(15,23,42,.62); backdrop-filter:blur(2px); display:flex; align-items:center; justify-content:center; padding:16px; overflow-y:auto; }
        .ks-modal { background:#ffffff; border-radius:18px; width:100%; max-width:540px; max-height:92vh; overflow-y:auto; border:1px solid #e2e8f0; box-shadow:0 24px 50px rgba(15,23,42,.28); padding:18px 20px; }
        .ks-grid-2 { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:10px; }
        @media (max-width:640px) { .ks-grid-2 { grid-template-columns:1fr; } }
    </style>

    <div class="ks-wrap">
        {{-- Bar Atas --}}
        <div class="ks-top">
            <div>
                <p style="margin:0;font-size:12px;color:#64748b;">
                    Kelola unit kerja / seksi penyelenggara layanan. Perubahan otomatis tampil di Portal Publik, Form Pengajuan, dan Master Layanan.
                </p>
            </div>
            @if ($canManage)
                <button type="button" wire:click="openCreateModal" class="ks-btn ks-btn-emerald" style="padding:8px 14px;font-size:12px;">
                    + Tambah Kategori Seksi
                </button>
            @endif
        </div>

        {{-- Card Tabel --}}
        <div class="ks-card">
            <div class="ks-toolbar">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari kode, nama seksi, atau deskripsi..."
                    class="ks-input"
                    style="min-width:250px;max-width:360px;width:100%;"
                />

                <div style="display:flex;align-items:center;gap:8px;">
                    <select wire:model.live="statusFilter" class="ks-select" style="font-weight:600;">
                        <option value="ALL">Semua Status</option>
                        <option value="ACTIVE">Hanya Aktif</option>
                        <option value="INACTIVE">Nonaktif</option>
                    </select>
                </div>
            </div>

            <div class="ks-table-wrap">
                <table class="ks-table">
                    <thead>
                        <tr>
                            <th style="width:60px;">Urutan</th>
                            <th>Lencana &amp; Kode</th>
                            <th>Nama Kategori &amp; Subjudul</th>
                            <th>Jumlah Layanan</th>
                            <th>Status Aktif</th>
                            @if ($canManage)
                                <th style="text-align:right;">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $row)
                            @php
                                $preset = $presets[$row->warna] ?? $presets['slate'];
                            @endphp
                            <tr wire:key="ks-row-{{ $row->id }}">
                                <td style="font-weight:800;color:#475569;">#{{ $row->urutan }}</td>
                                <td style="white-space:nowrap;">
                                    <span class="ks-badge" style="{{ $preset['style'] }}">{{ $row->nama }}</span>
                                    <span style="display:block;font-family:monospace;font-size:11px;color:#64748b;margin-top:3px;">
                                        {{ $row->kode }}
                                    </span>
                                </td>
                                <td>
                                    <strong style="display:block;color:#0f172a;font-size:12.5px;">{{ $row->nama }}</strong>
                                    <span style="display:block;font-size:11px;color:#64748b;margin-top:2px;">
                                        {{ $row->subjudul ?: 'Unit Kerja / Penyelenggara PTSP' }}
                                    </span>
                                </td>
                                <td style="white-space:nowrap;">
                                    <strong style="color:#065f46;">{{ $row->active_layanans_count ?? 0 }} aktif</strong>
                                    <span style="color:#64748b;"> / {{ $row->layanans_count ?? 0 }} total</span>
                                </td>
                                <td>
                                    <button
                                        type="button"
                                        @if ($canManage) wire:click="toggleActive({{ $row->id }})" @endif
                                        class="ks-switch"
                                        style="background:{{ $row->is_active ? '#059669' : '#cbd5e1' }};{{ ! $canManage ? 'cursor:default;opacity:0.75;' : '' }}"
                                        title="Toggle Aktif/Nonaktif"
                                    >
                                        <span class="ks-switch-knob" style="transform:translateX({{ $row->is_active ? '18px' : '0px' }});"></span>
                                    </button>
                                </td>
                                @if ($canManage)
                                    <td style="text-align:right;white-space:nowrap;">
                                        <div style="display:inline-flex;gap:6px;">
                                            <button type="button" wire:click="openEditModal({{ $row->id }})" class="ks-btn ks-btn-emerald-soft">
                                                Edit
                                            </button>
                                            <button type="button" wire:click="confirmDelete({{ $row->id }})" class="ks-btn ks-btn-rose-soft">
                                                Hapus
                                            </button>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManage ? 6 : 5 }}" style="padding:36px 16px;text-align:center;color:#64748b;">
                                    Belum ada data Kategori Seksi / Penyelenggara yang sesuai filter.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- ==================== MODAL TAMBAH / EDIT KATEGORI SEKSI ==================== --}}
        @if ($showFormModal)
            @php
                $previewPreset = $presets[$formWarna] ?? $presets['emerald'];
            @endphp
            <div class="ks-modal-backdrop" wire:click.self="closeFormModal">
                <div class="ks-modal" style="display:flex;flex-direction:column;gap:14px;">
                    <div style="display:flex;align-items:center;justify-content:space-between;padding-bottom:10px;border-bottom:1px solid #f1f5f9;">
                        <h3 style="margin:0;font-size:15px;font-weight:800;color:#0f172a;">
                            {{ $editId ? 'Edit Kategori Seksi / Penyelenggara' : 'Tambah Kategori Seksi / Penyelenggara' }}
                        </h3>
                        <button type="button" wire:click="closeFormModal" style="border:none;background:transparent;color:#94a3b8;font-size:15px;font-weight:700;cursor:pointer;">
                            &#10005;
                        </button>
                    </div>

                    <div class="ks-grid-2">
                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;color:#334155;margin-bottom:4px;">
                                Nama Tampil Seksi <span style="color:#e11d48;">*</span>
                            </label>
                            <input
                                type="text"
                                wire:model.live="formNama"
                                placeholder="Contoh: PENYELENGGARA ZAKAT & WAKAF"
                                class="ks-input"
                                style="width:100%;"
                            />
                            @error('formNama')
                                <span style="display:block;font-size:11px;font-weight:700;color:#e11d48;margin-top:3px;">{{ $message }}</span>
                            @enderror
                        </div>

                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;color:#334155;margin-bottom:4px;">
                                Kode Unit (Unik) <span style="color:#e11d48;">*</span>
                            </label>
                            <input
                                type="text"
                                wire:model="formKode"
                                placeholder="Contoh: ZAKAT_WAKAF"
                                class="ks-input"
                                style="width:100%;font-family:monospace;text-transform:uppercase;"
                            />
                            @error('formKode')
                                <span style="display:block;font-size:11px;font-weight:700;color:#e11d48;margin-top:3px;">{{ $message }}</span>
                            @enderror
                        </div>
                    </div>

                    <div>
                        <label style="display:block;font-size:11px;font-weight:700;color:#334155;margin-bottom:4px;">
                            Subjudul / Keterangan Singkat (Tampil di Portal Publik)
                        </label>
                        <input
                            type="text"
                            wire:model="formSubjudul"
                            placeholder="Contoh: Penyelenggara Zakat dan Wakaf Kab. Nganjuk"
                            class="ks-input"
                            style="width:100%;"
                        />
                        @error('formSubjudul')
                            <span style="display:block;font-size:11px;font-weight:700;color:#e11d48;margin-top:3px;">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="ks-grid-2">
                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;color:#334155;margin-bottom:4px;">
                                Warna Lencana (Badge)
                            </label>
                            <select wire:model.live="formWarna" class="ks-select" style="width:100%;font-weight:600;">
                                @foreach ($presets as $colorKey => $colorMeta)
                                    <option value="{{ $colorKey }}">{{ $colorMeta['label'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label style="display:block;font-size:11px;font-weight:700;color:#334155;margin-bottom:4px;">
                                Urutan Tampil
                            </label>
                            <input
                                type="number"
                                min="1"
                                max="999"
                                wire:model="formUrutan"
                                class="ks-input"
                                style="width:100%;"
                            />
                        </div>
                    </div>

                    {{-- Pratinjau Lencana --}}
                    <div style="padding:10px 12px;border-radius:12px;background:#f8fafc;border:1px solid #e2e8f0;display:flex;align-items:center;justify-content:space-between;gap:8px;">
                        <span style="font-size:11px;font-weight:600;color:#64748b;">Pratinjau Lencana:</span>
                        <span class="ks-badge" style="{{ $previewPreset['style'] }}">
                            {{ trim($formNama) !== '' ? $formNama : 'CONTOH SEKSI' }}
                        </span>
                    </div>

                    <label style="display:flex;align-items:center;gap:8px;font-size:12px;font-weight:700;color:#334155;cursor:pointer;">
                        <input type="checkbox" wire:model="formIsActive" style="border-radius:4px;" />
                        <span>Tampilkan Aktif di Portal Publik &amp; Pilihan Layanan</span>
                    </label>

                    <div style="display:flex;justify-content:flex-end;gap:8px;padding-top:6px;border-top:1px solid #f1f5f9;">
                        <button type="button" wire:click="closeFormModal" class="ks-btn ks-btn-outline">
                            Batal
                        </button>
                        <button type="button" wire:click="save" wire:loading.attr="disabled" class="ks-btn ks-btn-emerald">
                            <span wire:loading.remove wire:target="save">Simpan Kategori</span>
                            <span wire:loading wire:target="save">Menyimpan...</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif

        {{-- ==================== MODAL KONFIRMASI HAPUS ==================== --}}
        @if ($showDeleteModal)
            <div class="ks-modal-backdrop" wire:click.self="closeDeleteModal">
                <div class="ks-modal" style="max-width:400px;text-align:center;display:flex;flex-direction:column;gap:14px;">
                    <div style="width:44px;height:44px;border-radius:14px;background:#ffe4e6;color:#e11d48;display:flex;align-items:center;justify-content:center;margin:0 auto;font-size:18px;font-weight:800;">
                        !
                    </div>
                    <div>
                        <h3 style="margin:0;font-size:15px;font-weight:800;color:#0f172a;">Hapus Kategori Seksi</h3>
                        <p style="margin:6px 0 0 0;font-size:12px;color:#64748b;">
                            Yakin ingin menghapus kategori <strong>{{ $deleteNama }}</strong>?
                        </p>
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                        <button type="button" wire:click="closeDeleteModal" class="ks-btn ks-btn-outline" style="padding:8px;">
                            Batal
                        </button>
                        <button type="button" wire:click="executeDelete" class="ks-btn ks-btn-rose" style="padding:8px;">
                            Ya, Hapus
                        </button>
                    </div>
                </div>
            </div>
        @endif
    </div>
</x-filament-panels::page>
