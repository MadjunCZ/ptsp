<?php

namespace Database\Seeders;

use App\Models\Layanan;
use App\Models\Permohonan;
use App\Models\PermohonanLog;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class PtspSeeder extends Seeder
{
    public const DEFAULT_PERMISSIONS = [
        'permohonan.view_all',
        'permohonan.view_seksi',
        'permohonan.approve_ptsp',
        'permohonan.process_seksi',
        'permohonan.upload_hasil',
        'permohonan.request_revision',
        'permohonan.delete',
        'layanan.view',
        'layanan.manage',
        'laporan.view',
        'laporan.export',
        'user.manage',
        'role.manage',
    ];

    public const DEFAULT_ROLE_PRESETS = [
        'Super Admin' => self::DEFAULT_PERMISSIONS,
        'PTSP' => [
            'permohonan.view_all',
            'permohonan.approve_ptsp',
            'permohonan.request_revision',
            'layanan.view',
            'laporan.view',
            'laporan.export',
        ],
        'Operator Seksi' => [
            'permohonan.view_seksi',
            'permohonan.process_seksi',
            'permohonan.upload_hasil',
            'permohonan.request_revision',
            'layanan.view',
            'laporan.view',
            'laporan.export',
        ],
        'Pimpinan' => [
            'permohonan.view_all',
            'layanan.view',
            'laporan.view',
            'laporan.export',
        ],
    ];

    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Seed seluruh Permission
        foreach (self::DEFAULT_PERMISSIONS as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        // 2. Seed 4 Role Preset
        foreach (self::DEFAULT_ROLE_PRESETS as $roleName => $perms) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($perms);
        }

        // 3. Seed 4 Akun Demo Panel Admin
        $demoUsers = [
            [
                'name'     => 'Administrator Utama',
                'username' => 'admin',
                'email'    => 'admin@kemenagnganjuk.go.id',
                'seksi'    => 'SEKJEN',
                'role'     => 'Super Admin',
            ],
            [
                'name'     => 'Siti Rahmawati, S.Sos',
                'username' => 'ptsp',
                'email'    => 'ptsp@kemenagnganjuk.go.id',
                'seksi'    => 'SEKJEN',
                'role'     => 'PTSP',
            ],
            [
                'name'     => 'Mohamad Arifin, S.Ag',
                'username' => 'pendma',
                'email'    => 'pendma@kemenagnganjuk.go.id',
                'seksi'    => 'PENDMA',
                'role'     => 'Operator Seksi',
            ],
            [
                'name'     => 'Dr. H. Abdul Rahman, M.Pd',
                'username' => 'pimpinan',
                'email'    => 'pimpinan@kemenagnganjuk.go.id',
                'seksi'    => 'SEKJEN',
                'role'     => 'Pimpinan',
            ],
        ];

        foreach ($demoUsers as $u) {
            $user = User::updateOrCreate(
                ['email' => $u['email']],
                [
                    'name'      => $u['name'],
                    'username'  => $u['username'],
                    'seksi'     => $u['seksi'],
                    'is_active' => true,
                    'password'  => Hash::make('password123'),
                ]
            );
            $user->syncRoles([$u['role']]);
        }

        // 4. Seed 16 Master Layanan (7 Seksi)
        $defaultSop = [
            ['tahap' => 'Pemohon mengajukan permohonan & mengunggah dokumen persyaratan via PTSP Online.'],
            ['tahap' => 'Tim PTSP memeriksa kelengkapan berkas dan meneruskan ke Seksi tujuan.'],
            ['tahap' => 'Seksi terkait melakukan verifikasi teknis & penyusunan dokumen tindak lanjut.'],
            ['tahap' => 'Pengesahan pimpinan dan penerbitan dokumen hasil layanan ke pemohon.'],
        ];

        $services = [
            ['SEKJEN', 'Surat Keterangan Magang / Penelitian Mahasiswa', '2 Hari Kerja', ['Surat Pengantar Kampus/Instansi', 'Proposal Singkat', 'Scan KTP/KTM'], [['nama_dokumen' => 'Surat Pengantar Kampus', 'format' => 'PDF'], ['nama_dokumen' => 'Scan KTP / KTM', 'format' => 'PDF/JPG/PNG']]],
            ['SEKJEN', 'Permohonan Informasi Publik (PPID)', '3 Hari Kerja', ['Scan KTP Pemohon', 'Rincian Informasi Publik'], [['nama_dokumen' => 'Scan KTP Pemohon', 'format' => 'PDF/JPG/PNG'], ['nama_dokumen' => 'Surat Permohonan Informasi', 'format' => 'PDF']]],
            ['SEKJEN', 'Usulan Cuti / Kenaikan Pangkat ASN Kemenag', '5 Hari Kerja', ['Surat Pengantar Kepala Satker', 'SK Terakhir & SKP 2 Tahun'], [['nama_dokumen' => 'Surat Pengantar Satker', 'format' => 'PDF'], ['nama_dokumen' => 'Berkas Kepegawaian', 'format' => 'PDF']]],
            ['BIMAS_ISLAM', 'Rekomendasi Pendirian / Renovasi Rumah Ibadah', '5 Hari Kerja', ['Surat Permohonan Takmir', 'Daftar Dukungan Masyarakat', 'Status Tanah'], [['nama_dokumen' => 'Surat Permohonan Takmir', 'format' => 'PDF'], ['nama_dokumen' => 'Lampiran Dukungan & Status Tanah', 'format' => 'PDF']]],
            ['BIMAS_ISLAM', 'Pengukuran Arah Kiblat Masjid / Musholla', '3 Hari Kerja', ['Surat Permohonan Pengurus', 'Titik Lokasi / Denah Bangunan'], [['nama_dokumen' => 'Surat Permohonan Pengukuran Kiblat', 'format' => 'PDF'], ['nama_dokumen' => 'Foto Lokasi / Shareloc', 'format' => 'PDF/JPG/PNG']]],
            ['BIMAS_ISLAM', 'Rekomendasi Pendaftaran Majelis Taklim', '3 Hari Kerja', ['Susunan Pengurus', 'Domisili Desa/Kelurahan', 'KTP Ketua & Sekretaris'], [['nama_dokumen' => 'Surat Permohonan & Susunan Pengurus', 'format' => 'PDF'], ['nama_dokumen' => 'Domisili & KTP Pengurus', 'format' => 'PDF/JPG/PNG']]],
            ['PENDMA', 'Legalisir Ijazah Madrasah (MI/MTs/MA)', '1 Hari Kerja', ['Scan Ijazah Asli Depan & Belakang', 'Scan KTP Pemohon'], [['nama_dokumen' => 'Scan Ijazah Asli', 'format' => 'PDF/JPG/PNG'], ['nama_dokumen' => 'Scan KTP Pemohon', 'format' => 'PDF/JPG/PNG']]],
            ['PENDMA', 'Rekomendasi Mutasi / Pindah Siswa Madrasah', '2 Hari Kerja', ['Surat Pindah Madrasah Asal', 'Surat Penerimaan Tujuan', 'Rapor Terakhir'], [['nama_dokumen' => 'Surat Pindah & Penerimaan', 'format' => 'PDF'], ['nama_dokumen' => 'Scan Rapor Terakhir', 'format' => 'PDF']]],
            ['PENDMA', 'Usulan Izin Operasional Madrasah Baru', '7 Hari Kerja', ['Akta Notaris & SK Kemenkumham', 'Proposal Studi Kelayakan'], [['nama_dokumen' => 'Akta Yayasan & SK Kemenkumham', 'format' => 'PDF'], ['nama_dokumen' => 'Proposal Studi Kelayakan', 'format' => 'PDF']]],
            ['PAIS', 'Penerbitan SKMT & Penyesuaian TPG Guru PAI', '3 Hari Kerja', ['Printout SIAGA Aktif', 'Jadwal Mengajar & SK Pembagian Tugas'], [['nama_dokumen' => 'Printout SIAGA & SKMT', 'format' => 'PDF'], ['nama_dokumen' => 'SK Pembagian Tugas Mengajar', 'format' => 'PDF']]],
            ['PAIS', 'Rekomendasi Mutasi Guru PAI Sekolah Umum', '4 Hari Kerja', ['Surat Pengantar Kepala Sekolah Asal', 'Persetujuan Sekolah Tujuan'], [['nama_dokumen' => 'Surat Pengantar & Persetujuan Mutasi', 'format' => 'PDF']]],
            ['PD_PONTREN', 'Pendaftaran Piagam Statistik Pondok Pesantren (IJOP)', '7 Hari Kerja', ['Profil Ponpes & Data Santri', 'Domisili Desa', 'Foto Sarpras'], [['nama_dokumen' => 'Proposal & Profil Ponpes', 'format' => 'PDF'], ['nama_dokumen' => 'Surat Domisili & Dokumentasi', 'format' => 'PDF/JPG/PNG']]],
            ['PD_PONTREN', 'Izin Operasional TPQ / Madin (LPQ/MDT)', '5 Hari Kerja', ['Surat Permohonan Kepala TPQ/Madin', 'Daftar Santri', 'Rekomendasi KUA'], [['nama_dokumen' => 'Berkas Pengajuan TPQ/Madin', 'format' => 'PDF'], ['nama_dokumen' => 'Rekomendasi KUA', 'format' => 'PDF/JPG/PNG']]],
            ['LAYANAN_KRISTEN', 'Surat Tanda Lapor Gereja / Lembaga Kristen', '4 Hari Kerja', ['Surat Permohonan Pengurus', 'AD/ART', 'KTP Pengurus'], [['nama_dokumen' => 'Surat Permohonan & AD/ART', 'format' => 'PDF'], ['nama_dokumen' => 'Scan KTP Pengurus', 'format' => 'PDF/JPG/PNG']]],
            ['LAYANAN_KRISTEN', 'Rekomendasi Bantuan Sarpras Lembaga Kristen', '5 Hari Kerja', ['Proposal Bantuan Sarpras', 'RAB & Foto Kondisi Bangunan'], [['nama_dokumen' => 'Proposal & RAB', 'format' => 'PDF']]],
            ['LAYANAN_KATOLIK', 'Rekomendasi Kegiatan & Pembinaan Umat Katolik', '3 Hari Kerja', ['Surat Permohonan Paroki', 'Proposal Kegiatan'], [['nama_dokumen' => 'Surat Permohonan & Proposal', 'format' => 'PDF']]],
        ];

        $layananByName = [];
        foreach ($services as [$kat, $nama, $sla, $syarat, $dok]) {
            $layananByName[$nama] = Layanan::firstOrCreate(
                ['kategori_seksi' => $kat, 'nama' => $nama],
                [
                    'estimasi_sla'   => $sla,
                    'biaya'          => 'Tanpa Biaya / Gratis',
                    'syarat'         => array_map(fn ($s) => ['uraian' => $s], $syarat),
                    'dokumen_wajib'  => $dok,
                    'alur_pelayanan' => $defaultSop,
                    'is_active'      => true,
                ]
            );
        }

        // 5. Seed Contoh Permohonan (untuk demo Lacak, Dashboard & Laporan)
        $samples = [
            [
                'no_tiket'      => 'PTSP-NGJ-2026-4821',
                'layanan_nama'  => 'Legalisir Ijazah Madrasah (MI/MTs/MA)',
                'nama_lengkap'  => 'Ahmad Fauzi, S.Pd',
                'no_wa'         => '081234567890',
                'no_surat'      => '045/MTsN-1/XII/2026',
                'asal_instansi' => 'MTsN 1 Nganjuk',
                'perihal'       => 'Permohonan legalisir ijazah madrasah untuk keperluan pemberkasan PPG.',
                'status'        => Permohonan::STATUS_PROSES,
                'catatan'       => 'Berkas telah diterima PTSP dan sedang diproses verifikasi ijazah oleh Seksi PENDMA.',
                'dokumen'       => [
                    ['label' => 'Scan Ijazah Asli', 'file_name' => 'Ijazah_Ahmad_Fauzi.pdf', 'path' => '', 'status' => 'valid', 'note' => ''],
                    ['label' => 'Scan KTP Pemohon', 'file_name' => 'KTP_Ahmad_Fauzi.jpg', 'path' => '', 'status' => 'valid', 'note' => ''],
                ],
                'days_ago'      => 1,
            ],
            [
                'no_tiket'      => 'PTSP-NGJ-2026-4780',
                'layanan_nama'  => 'Izin Operasional TPQ / Madin (LPQ/MDT)',
                'nama_lengkap'  => 'Siti Aminah',
                'no_wa'         => '081355667788',
                'no_surat'      => '012/TPQ-AH/XII/2026',
                'asal_instansi' => 'TPQ Al-Hidayah Loceret',
                'perihal'       => 'Pengajuan izin operasional lembaga TPQ Al-Hidayah Desa Patihan.',
                'status'        => Permohonan::STATUS_PERBAIKAN,
                'catatan'       => 'Scan surat rekomendasi KUA Kecamatan Loceret kurang terbaca. Mohon unggah ulang yang lebih jelas.',
                'dokumen'       => [
                    ['label' => 'Berkas Pengajuan TPQ/Madin', 'file_name' => 'Proposal_TPQ_AlHidayah.pdf', 'path' => '', 'status' => 'valid', 'note' => ''],
                    ['label' => 'Rekomendasi KUA', 'file_name' => 'Rekom_KUA_Buram.jpg', 'path' => '', 'status' => 'revision', 'note' => 'Scan buram & stempel terpotong, mohon unggah ulang.'],
                ],
                'days_ago'      => 2,
            ],
            [
                'no_tiket'      => 'PTSP-NGJ-2026-4799',
                'layanan_nama'  => 'Pengukuran Arah Kiblat Masjid / Musholla',
                'nama_lengkap'  => 'Drs. H. Mulyono',
                'no_wa'         => '085611223344',
                'no_surat'      => '008/TM-AI/XII/2026',
                'asal_instansi' => 'Takmir Masjid Al-Ikhlas Kertosono',
                'perihal'       => 'Permohonan pengukuran arah kiblat perluasan serambi masjid.',
                'status'        => Permohonan::STATUS_SELESAI,
                'catatan'       => 'Pengukuran arah kiblat telah selesai dilaksanakan dan Berita Acara diterbitkan.',
                'dokumen'       => [
                    ['label' => 'Surat Permohonan Pengukuran Kiblat', 'file_name' => 'Surat_Takmir_AlIkhlas.pdf', 'path' => '', 'status' => 'valid', 'note' => ''],
                ],
                'days_ago'      => 3,
            ],
            [
                'no_tiket'      => 'PTSP-NGJ-2026-4832',
                'layanan_nama'  => 'Surat Keterangan Magang / Penelitian Mahasiswa',
                'nama_lengkap'  => 'Rina Wahyuningsih',
                'no_wa'         => '082233445566',
                'no_surat'      => 'B-219/In.36/XII/2026',
                'asal_instansi' => 'IAIN Kediri',
                'perihal'       => 'Permohonan izin magang mahasiswa prodi Manajemen Pendidikan Islam.',
                'status'        => Permohonan::STATUS_MENUNGGU,
                'catatan'       => null,
                'dokumen'       => [
                    ['label' => 'Surat Pengantar Kampus', 'file_name' => 'Pengantar_IAIN_Rina.pdf', 'path' => '', 'status' => 'valid', 'note' => ''],
                ],
                'days_ago'      => 0,
            ],
            [
                'no_tiket'      => 'PTSP-NGJ-2026-4810',
                'layanan_nama'  => 'Penerbitan SKMT & Penyesuaian TPG Guru PAI',
                'nama_lengkap'  => 'Budi Santoso, S.Ag',
                'no_wa'         => '081988776655',
                'no_surat'      => '421/089/SDN2/XII/2026',
                'asal_instansi' => 'SDN 2 Tanjunganom',
                'perihal'       => 'Penerbitan SKMT Semester Ganjil 2026 untuk pencairan TPG Guru PAI.',
                'status'        => Permohonan::STATUS_DITERIMA,
                'catatan'       => 'Dokumen SIAGA valid, diteruskan ke Seksi PAIS.',
                'dokumen'       => [
                    ['label' => 'Printout SIAGA & SKMT', 'file_name' => 'SIAGA_BudiSantoso.pdf', 'path' => '', 'status' => 'valid', 'note' => ''],
                ],
                'days_ago'      => 1,
            ],
            [
                'no_tiket'      => 'PTSP-NGJ-2026-4792',
                'layanan_nama'  => 'Rekomendasi Kegiatan & Pembinaan Umat Katolik',
                'nama_lengkap'  => 'FX. Agus Wijaya',
                'no_wa'         => '085234567801',
                'no_surat'      => '033/PAR-SP/XII/2026',
                'asal_instansi' => 'Paroki St. Paulus Nganjuk',
                'perihal'       => 'Rekomendasi kegiatan pembinaan orang muda Katolik tingkat kabupaten.',
                'status'        => Permohonan::STATUS_SELESAI,
                'catatan'       => 'Surat rekomendasi telah ditandatangani Kepala Kantor.',
                'dokumen'       => [
                    ['label' => 'Surat Permohonan & Proposal', 'file_name' => 'Proposal_OMK_Nganjuk.pdf', 'path' => '', 'status' => 'valid', 'note' => ''],
                ],
                'days_ago'      => 4,
            ],
        ];

        foreach ($samples as $item) {
            $layanan = $layananByName[$item['layanan_nama']] ?? Layanan::first();
            if (! $layanan) {
                continue;
            }

            $created = now()->subDays($item['days_ago']);
            $p = Permohonan::firstOrCreate(
                ['no_tiket' => $item['no_tiket']],
                [
                    'layanan_id'       => $layanan->id,
                    'nama_lengkap'     => $item['nama_lengkap'],
                    'no_wa'            => $item['no_wa'],
                    'no_surat'         => $item['no_surat'],
                    'asal_instansi'    => $item['asal_instansi'],
                    'tujuan_atas_nama' => 'Kepala Kantor Kemenag Kab. Nganjuk',
                    'perihal'          => $item['perihal'],
                    'dokumen_paths'    => $item['dokumen'],
                    'status'           => $item['status'],
                    'catatan_petugas'  => $item['catatan'],
                    'created_at'       => $created,
                    'updated_at'       => $created,
                ]
            );

            if ($p->logs()->count() === 0) {
                PermohonanLog::create([
                    'permohonan_id' => $p->id,
                    'status'        => Permohonan::STATUS_MENUNGGU,
                    'keterangan'    => 'Permohonan masuk melalui portal PTSP Online.',
                    'created_at'    => $created,
                    'updated_at'    => $created,
                ]);
                if ($p->status !== Permohonan::STATUS_MENUNGGU) {
                    PermohonanLog::create([
                        'permohonan_id' => $p->id,
                        'status'        => $p->display_status,
                        'keterangan'    => $p->catatan_petugas ?: 'Status diperbarui oleh petugas PTSP.',
                        'created_at'    => $created->copy()->addHours(2),
                        'updated_at'    => $created->copy()->addHours(2),
                    ]);
                }
            }
        }
    }
}