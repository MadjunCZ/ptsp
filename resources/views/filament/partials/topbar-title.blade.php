@php
    $path = trim(request()->path(), '/');
    $meta = match (true) {
        str_contains($path, 'permohonan-masuk') => [
            'title' => 'Permohonan Masuk',
            'sub'   => 'Verifikasi berkas, kelola perbaikan, perbarui 5 status layanan, dan unggah dokumen tindak lanjut.',
        ],
                str_contains($path, 'kategori-seksi') => [
            'title' => 'Kategori Seksi / Penyelenggara',
            'sub'   => 'Tambah, ubah, atur urutan, warna lencana, dan status aktif unit seksi pelayanan.',
        ],
        str_contains($path, 'master-layanan') => [
            'title' => 'Master Layanan',
            'sub'   => 'Tambah, ubah, atur syarat/SOP, dan aktifkan/nonaktifkan jenis layanan portal publik.',
        ],
        str_contains($path, 'laporan-statistik') => [
            'title' => 'Laporan & Statistik',
            'sub'   => 'Analisis grafik tren harian, status, seksi tujuan, serta jenis layanan dengan ekspor CSV.',
        ],
        str_contains($path, 'role-permission') => [
            'title' => 'Role & Permission',
            'sub'   => 'Atur preset hak akses untuk Super Admin, PTSP, Operator Seksi, dan Pimpinan.',
        ],
        str_contains($path, 'users') => [
            'title' => 'Manajemen User',
            'sub'   => 'Kelola akun petugas, unit seksi, serta penetapan role akses.',
        ],
        default => [
            'title' => 'Dashboard',
            'sub'   => 'Ringkasan performa layanan, distribusi per seksi, dan aktivitas permohonan terbaru.',
        ],
    };
@endphp
<div class="ptsp-topbar-title-box" style="display:flex;flex-direction:column;min-width:0;margin-left:6px;padding-left:12px;border-left:1px solid #e2e8f0;">
    <span class="ptsp-topbar-heading" style="font-size:15px;font-weight:800;color:#0f172a;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
        {{ $meta['title'] }}
    </span>
    <span class="ptsp-topbar-sub" style="font-size:11px;font-weight:500;color:#64748b;line-height:1.25;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:460px;">
        {{ $meta['sub'] }}
    </span>
</div>
