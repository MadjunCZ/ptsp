<x-filament-panels::page>
    <style id="ptsp-hide-role-header">
        html body.fi-body .fi-page > .fi-header,
        html body.fi-body .fi-page-header-main-ctn > .fi-header,
        html body.fi-body .fi-header-heading {
            display: none !important;
        }
    </style>
    @php
        $roleDescriptions = [
            'Super Admin'    => 'Akses penuh seluruh menu, master layanan, user, dan pengaturan hak akses.',
            'PTSP'           => 'Preset Front Office PTSP: verifikasi awal (Status 1→2), perbaikan berkas, dan laporan.',
            'Operator Seksi' => 'Proses teknis permohonan khusus seksinya (Status 3→4) dan upload dokumen hasil.',
            'Pimpinan'       => 'Monitoring dashboard, daftar seluruh permohonan, grafik laporan, dan ekspor CSV.',
        ];
        $modules = [
            'Permohonan Masuk' => [
                'permohonan.view_all'         => 'Lihat Permohonan Semua Seksi',
                'permohonan.view_seksi'       => 'Lihat Permohonan Khusus Seksi',
                'permohonan.approve_ptsp'     => 'Setujui Tahap PTSP (Status 1 → 2)',
                'permohonan.process_seksi'    => 'Proses Teknis Seksi (Status 3)',
                'permohonan.upload_hasil'     => 'Upload Dokumen Tindak Lanjut (Status 4)',
                'permohonan.request_revision' => 'Tandai Perbaikan & Pilih Berkas (Status 5)',
                'permohonan.delete'           => 'Hapus Data Permohonan',
            ],
            'Master Layanan' => [
                'layanan.view'   => 'Lihat Daftar Master Layanan',
                'layanan.manage' => 'Tambah, Edit, Aktif/Nonaktif & Hapus Layanan',
            ],
            'Laporan & Statistik' => [
                'laporan.view'   => 'Lihat Dashboard & Grafik Statistik',
                'laporan.export' => 'Unduh / Ekspor Laporan CSV',
            ],
            'Manajemen Pengguna & Role' => [
                'user.manage' => 'Kelola Akun Petugas (User)',
                'role.manage' => 'Atur Matriks Role & Permission',
            ],
        ];
    @endphp

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:20px;align-items:start;">
        {{-- Kolom Kiri: Daftar 4 Role --}}
        <div style="display:flex;flex-direction:column;gap:10px;">
            <div style="background:#ecfdf5;border:1px solid #a7f3d0;border-radius:14px;padding:14px;font-size:12px;color:#065f46;">
                <strong>Preset Siap Pakai</strong>
                <p style="margin:4px 0 0 0;line-height:1.5;">Role <strong>PTSP</strong> sudah dikonfigurasi otomatis agar pegawai Front Office tidak bingung mengatur centang izin manual.</p>
            </div>
            @foreach ($roleDescriptions as $rName => $desc)
                @php
                    $active = $selectedRole === $rName;
                    $roleModel = \Spatie\Permission\Models\Role::where('name', $rName)->first();
                    $pCount = $roleModel ? $roleModel->permissions()->count() : 0;
                @endphp
                <button type="button" wire:click="selectRole('{{ $rName }}')" style="text-align:left;padding:14px;border-radius:14px;background:#ffffff;cursor:pointer;border:{{ $active ? '2px solid #059669' : '1px solid #e2e8f0' }};">
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <strong style="font-size:14px;color:#0f172a;">{{ $rName }}</strong>
                        <span style="font-size:11px;font-weight:700;color:#047857;background:#ecfdf5;padding:2px 8px;border-radius:999px;">{{ $pCount }} izin</span>
                    </div>
                    <p style="font-size:12px;color:#64748b;margin:6px 0 0 0;line-height:1.4;">{{ $desc }}</p>
                </button>
            @endforeach
        </div>

        {{-- Kolom Kanan: Matriks Centang Permission --}}
        <div style="grid-column:span 2;background:#ffffff;border:1px solid #e2e8f0;border-radius:16px;padding:20px;">
            <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;padding-bottom:14px;margin-bottom:16px;border-bottom:1px solid #f1f5f9;">
                <div>
                    <h3 style="margin:0;font-size:16px;font-weight:800;color:#0f172a;">Hak Akses Role: {{ $selectedRole }}</h3>
                    <p style="margin:3px 0 0 0;font-size:12px;color:#64748b;">{{ $roleDescriptions[$selectedRole] ?? '' }}</p>
                </div>
                <div style="display:flex;gap:8px;">
                    <button type="button" wire:click="resetDefault" style="padding:8px 14px;border-radius:10px;border:1px solid #cbd5e1;background:#ffffff;color:#334155;font-size:12px;font-weight:700;cursor:pointer;">
                        Reset Default
                    </button>
                    <button type="button" wire:click="savePermissions" style="padding:8px 16px;border-radius:10px;border:none;background:#047857;color:#ffffff;font-size:12px;font-weight:700;cursor:pointer;">
                        Simpan Izin
                    </button>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px;">
                @foreach ($modules as $modName => $items)
                    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px;padding:14px;">
                        <strong style="display:block;font-size:13px;color:#0f172a;margin-bottom:10px;padding-bottom:8px;border-bottom:1px solid #e2e8f0;">{{ $modName }}</strong>
                        <div style="display:flex;flex-direction:column;gap:8px;">
                            @foreach ($items as $key => $label)
                                <label style="display:flex;align-items:start;gap:8px;font-size:12px;color:#334155;cursor:pointer;">
                                    <input type="checkbox" wire:model="selectedPermissions" value="{{ $key }}" style="margin-top:2px;accent-color:#047857;">
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-filament-panels::page>