<?php

/**
 * ============================================================================
 * AUTO-INSTALLER PROYEK LARAVEL 13 + FILAMENT v5 — PTSP KEMENAG KAB. NGANJUK
 * ============================================================================
 *
 * Script 1 file lintas platform (Windows / macOS / Linux) yang otomatis:
 *   1. Memasang paket Filament v5, Spatie Laravel Permission, & DomPDF.
 *   2. Membuat 4 Migrations, 4 Models, dan PtspSeeder (16 layanan, 4 Role
 *      preset + 13 permission, 4 akun demo, & 6 contoh permohonan + log).
 *   3. Membuat PtspController & routes/web.php lengkap (Beranda, Ajukan,
 *      Lacak + Timestamp, Perbaikan per berkas, Unduh Hasil, Tanda Terima PDF).
 *   4. Membuat Panel Admin Filament v5 sesuai template UI:
 *      - Halaman Login custom ber-logo Kemenag Nganjuk + tombol Isi Otomatis
 *      - Menu 1: Dashboard (Statistik KPI + Tabel Permohonan Terbaru)
 *      - Menu 2: Permohonan Masuk (Scoping per seksi, verifikasi per berkas)
 *      - Menu 3: Master Layanan (CRUD + Toggle Aktif)
 *      - Menu 4: Laporan & Statistik (Filter, Grafik Tren, Donut, Tab Seksi/Layanan, CSV)
 *      - Menu 5: Manajemen User
 *      - Menu 6: Role & Permission (Preset Super Admin, PTSP, Operator Seksi, Pimpinan)
 *   5. Memecah seluruh Blade Portal Publik secara modular (head, header,
 *      navbar, footer, modal-lacak, a11y-widget, beranda, ajukan, perbaikan,
 *      tanda-terima, panduan).
 *   6. Menjalankan storage:link, migrate --seed, dan optimize:clear.
 *
 * CARA PAKAI:
 *   1. Simpan file ini di root folder proyek Laravel dengan nama:
 *      install_ptsp_laravel.php  (pastikan bukan .php.php)
 *   2. Instalasi baru penuh:
 *      php install_ptsp_laravel.php
 *   3. Jika paket Composer sudah terpasang dan hanya ingin update file:
 *      php install_ptsp_laravel.php --files-only
 *      php artisan migrate --seed
 *      php artisan optimize:clear
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit("Script ini harus dijalankan melalui terminal (CLI): php install_ptsp_laravel.php\n");
}

$basePath  = getcwd();
$filesOnly = in_array('--files-only', $argv ?? [], true);

echo "\n==================================================================\n";
echo "  AUTO-INSTALLER PTSP KEMENAG KAB. NGANJUK (LARAVEL + FILAMENT v5)\n";
echo "==================================================================\n\n";

// Validasi direktori proyek Laravel
if (! file_exists($basePath . '/artisan') || ! file_exists($basePath . '/composer.json')) {
    fwrite(STDERR, "[ERROR] File 'artisan' tidak ditemukan di direktori saat ini ({$basePath}).\n");
    fwrite(STDERR, "Jalankan perintah berikut terlebih dahulu:\n");
    fwrite(STDERR, "  composer create-project laravel/laravel ptsp-nganjuk\n");
    fwrite(STDERR, "  cd ptsp-nganjuk\n");
    fwrite(STDERR, "  php install_ptsp_laravel.php\n\n");
    exit(1);
}

/**
 * Menjalankan perintah shell dengan output langsung ke terminal.
 */
function runCmd(string $command, bool $fatal = true): bool
{
    echo ">>> {$command}\n";
    passthru($command, $exitCode);
    if ($exitCode !== 0) {
        fwrite(STDERR, "[PERINGATAN] Perintah gagal (kode {$exitCode}): {$command}\n");
        if ($fatal) {
            exit($exitCode);
        }
        return false;
    }
    return true;
}

/**
 * Menulis file secara aman sekaligus membuat folder induknya bila belum ada.
 */
function writeProjectFile(string $basePath, string $relativePath, string $content): void
{
    $fullPath = $basePath . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath);
    $dir      = dirname($fullPath);

    if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
        fwrite(STDERR, "[ERROR] Gagal membuat direktori: {$dir}\n");
        exit(1);
    }

    if (file_put_contents($fullPath, ltrim($content, "\r\n")) === false) {
        fwrite(STDERR, "[ERROR] Gagal menulis file: {$relativePath}\n");
        exit(1);
    }

    echo "  [OK] {$relativePath}\n";
}

/**
 * Menghapus file atau direktori lama agar tidak terjadi duplikasi menu saat upgrade.
 */
function removeProjectPath(string $basePath, string $relativePath): void
{
    $fullPath = $basePath . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath);
    if (! file_exists($fullPath)) {
        return;
    }

    if (is_dir($fullPath)) {
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($fullPath, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            $item->isDir() ? @rmdir($item->getRealPath()) : @unlink($item->getRealPath());
        }
        @rmdir($fullPath);
    } else {
        @unlink($fullPath);
    }

    echo "  [BERSIH] Menghapus file lama: {$relativePath}\n";
}

// ============================================================================
// TAHAP 1: INSTALASI PAKET COMPOSER (FILAMENT v5, SPATIE PERMISSION, DOMPDF)
// ============================================================================
if (! $filesOnly) {
    echo "[1/4] Memasang paket Composer (Filament v5, Spatie Permission, DomPDF)...\n";
    runCmd('composer require filament/filament:"^5.0" spatie/laravel-permission barryvdh/laravel-dompdf -W');

    if (! file_exists($basePath . '/app/Providers/Filament/AdminPanelProvider.php')) {
        echo "\n[1.1] Menginisialisasi Filament Admin Panel (/admin)...\n";
        runCmd('php artisan filament:install --panels --no-interaction');
    }

    echo "\n[1.2] Mempublikasikan migrasi & config Spatie Laravel Permission...\n";
    runCmd('php artisan vendor:publish --provider="Spatie\Permission\PermissionServiceProvider"', false);
} else {
    echo "[MODE --files-only] Melewati instalasi Composer & artisan.\n";
}

// ============================================================================
// TAHAP 2: MENULIS SELURUH FILE APLIKASI PTSP KEMENAG KABUPATEN NGANJUK
// ============================================================================
echo "\n[2/4] Membuat seluruh file Migrations, Models, Seeders, Controllers, Filament & Blade...\n";

// Hapus PermohonanResource lama jika ada agar digantikan halaman PermohonanMasuk sesuai template
removeProjectPath($basePath, 'app/Filament/Resources/PermohonanResource.php');
removeProjectPath($basePath, 'app/Filament/Resources/PermohonanResource');

// Hapus LayananResource lama jika ada agar digantikan halaman MasterLayanan sesuai template
removeProjectPath($basePath, 'app/Filament/Resources/LayananResource.php');
removeProjectPath($basePath, 'app/Filament/Resources/LayananResource');

$files = [];

// ----------------------------------------------------------------------------
// 2.1 DATABASE MIGRATIONS
// ----------------------------------------------------------------------------
$files['database/migrations/2026_01_01_000001_add_ptsp_columns_to_users_table.php'] = <<<'FILE_CONTENT'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'username')) {
                $table->string('username', 80)->nullable()->unique()->after('name');
            }
            if (! Schema::hasColumn('users', 'seksi')) {
                $table->string('seksi', 50)->default('SEKJEN')->after('email');
            }
            if (! Schema::hasColumn('users', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('seksi');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['username', 'seksi', 'is_active'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
FILE_CONTENT;

$files['database/migrations/2026_01_01_000002_create_layanans_table.php'] = <<<'FILE_CONTENT'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('layanans')) {
            Schema::create('layanans', function (Blueprint $table) {
                $table->id();
                $table->string('kategori_seksi', 50)->index();
                $table->string('nama');
                $table->string('estimasi_sla', 100)->default('3 Hari Kerja');
                $table->string('biaya', 100)->default('Tanpa Biaya / Gratis');
                $table->json('syarat')->nullable();
                $table->json('dokumen_wajib')->nullable();
                $table->json('alur_pelayanan')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('layanans');
    }
};
FILE_CONTENT;

$files['database/migrations/2026_01_01_000003_create_permohonans_table.php'] = <<<'FILE_CONTENT'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permohonans')) {
            Schema::create('permohonans', function (Blueprint $table) {
                $table->id();
                $table->string('no_tiket', 40)->unique();
                $table->foreignId('layanan_id')->constrained('layanans')->cascadeOnDelete();
                $table->string('nama_lengkap', 150);
                $table->string('no_wa', 25)->index();
                $table->string('no_surat', 100)->nullable();
                $table->date('tanggal_surat')->nullable();
                $table->string('asal_instansi', 150)->nullable();
                $table->string('tujuan_atas_nama', 150)->nullable();
                $table->text('perihal');
                $table->json('dokumen_paths')->nullable();
                $table->string('dokumen_hasil_path')->nullable();
                $table->string('dokumen_hasil_nama')->nullable();
                $table->string('status', 100)
                    ->default('Menunggu persetujuan (Tim Pelayanan Terpadu Satu Pintu)')
                    ->index();
                $table->text('catatan_petugas')->nullable();
                $table->boolean('has_new_revision')->default(false);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('permohonans');
    }
};
FILE_CONTENT;

$files['database/migrations/2026_01_01_000004_create_permohonan_logs_table.php'] = <<<'FILE_CONTENT'
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permohonan_logs')) {
            Schema::create('permohonan_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('permohonan_id')->constrained('permohonans')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status', 120);
                $table->text('keterangan')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('permohonan_logs');
    }
};
FILE_CONTENT;

// ----------------------------------------------------------------------------
// 2.2 ELOQUENT MODELS
// ----------------------------------------------------------------------------
$files['app/Models/User.php'] = <<<'FILE_CONTENT'
<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory;
    use Notifiable;
    use HasRoles;

    protected $fillable = [
        'name',
        'username',
        'email',
        'seksi',
        'is_active',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return (bool) $this->is_active;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('Super Admin');
    }

    public function isOperatorSeksiOnly(): bool
    {
        return $this->hasRole('Operator Seksi')
            && ! $this->hasAnyRole(['Super Admin', 'PTSP', 'Pimpinan']);
    }
}
FILE_CONTENT;

$files['app/Models/Layanan.php'] = <<<'FILE_CONTENT'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Layanan extends Model
{
    public const KATEGORI_OPTIONS = [
        'SEKJEN'          => 'SEKJEN (Subbag Tata Usaha)',
        'BIMAS_ISLAM'     => 'BIMAS ISLAM',
        'PENDMA'          => 'PENDMA (Pendidikan Madrasah)',
        'PAIS'            => 'PAIS (Pendidikan Agama Islam)',
        'PD_PONTREN'      => 'PD PONTREN (Diniyah & Ponpes)',
        'LAYANAN_KRISTEN' => 'LAYANAN KRISTEN',
        'LAYANAN_KATOLIK' => 'LAYANAN KATOLIK',
    ];

    protected $fillable = [
        'kategori_seksi',
        'nama',
        'estimasi_sla',
        'biaya',
        'syarat',
        'dokumen_wajib',
        'alur_pelayanan',
        'is_active',
    ];

    protected $casts = [
        'syarat'         => 'array',
        'dokumen_wajib'  => 'array',
        'alur_pelayanan' => 'array',
        'is_active'      => 'boolean',
    ];

    public function permohonans(): HasMany
    {
        return $this->hasMany(Permohonan::class);
    }
}
FILE_CONTENT;

$files['app/Models/Permohonan.php'] = <<<'FILE_CONTENT'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Permohonan extends Model
{
    public const STATUS_MENUNGGU  = 'Menunggu persetujuan (Tim Pelayanan Terpadu Satu Pintu)';
    public const STATUS_DITERIMA  = 'Diterima (PTSP)';
    public const STATUS_PROSES    = 'Dalam Proses (Seksi)';
    public const STATUS_SELESAI   = 'Sudah Ditindaklanjuti';
    public const STATUS_PERBAIKAN = 'Perbaikan';

    public const STATUS_OPTIONS = [
        self::STATUS_MENUNGGU  => '1. Menunggu persetujuan (Tim PTSP)',
        self::STATUS_DITERIMA  => '2. Diterima (PTSP)',
        self::STATUS_PROSES    => '3. Dalam Proses (Seksi)',
        self::STATUS_SELESAI   => '4. Sudah Ditindaklanjuti',
        self::STATUS_PERBAIKAN => '5. Perbaikan',
    ];

    protected $fillable = [
        'no_tiket',
        'layanan_id',
        'nama_lengkap',
        'no_wa',
        'no_surat',
        'tanggal_surat',
        'asal_instansi',
        'tujuan_atas_nama',
        'perihal',
        'dokumen_paths',
        'dokumen_hasil_path',
        'dokumen_hasil_nama',
        'status',
        'catatan_petugas',
        'has_new_revision',
    ];

    protected $casts = [
        'tanggal_surat'    => 'date',
        'dokumen_paths'    => 'array',
        'has_new_revision' => 'boolean',
    ];

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Layanan::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(PermohonanLog::class)->orderByDesc('created_at');
    }

    public function getSeksiLabelAttribute(): string
    {
        return str_replace('_', ' ', $this->layanan->kategori_seksi ?? 'SEKJEN');
    }

    public function getDisplayStatusAttribute(): string
    {
        if ($this->status === self::STATUS_PROSES) {
            return 'Dalam Proses (Seksi ' . $this->seksi_label . ')';
        }

        return $this->status;
    }
}
FILE_CONTENT;

$files['app/Models/PermohonanLog.php'] = <<<'FILE_CONTENT'
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PermohonanLog extends Model
{
    protected $fillable = [
        'permohonan_id',
        'user_id',
        'status',
        'keterangan',
    ];

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
FILE_CONTENT;

// ----------------------------------------------------------------------------
// 2.3 SEEDERS (4 ROLE PRESET, 13 PERMISSION, 4 AKUN DEMO, 16 LAYANAN, 6 TIKET)
// ----------------------------------------------------------------------------
$files['database/seeders/PtspSeeder.php'] = <<<'FILE_CONTENT'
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
FILE_CONTENT;

$files['database/seeders/DatabaseSeeder.php'] = <<<'FILE_CONTENT'
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PtspSeeder::class,
        ]);
    }
}
FILE_CONTENT;

// ----------------------------------------------------------------------------
// 2.4 ROUTES & PUBLIC CONTROLLER
// ----------------------------------------------------------------------------
$files['routes/web.php'] = <<<'FILE_CONTENT'
<?php

use App\Http\Controllers\PtspController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PtspController::class, 'beranda'])->name('ptsp.beranda');
Route::get('/ajukan', [PtspController::class, 'ajukan'])->name('ptsp.ajukan');
Route::post('/ajukan', [PtspController::class, 'storePermohonan'])->name('ptsp.store');
Route::post('/lacak', [PtspController::class, 'lacak'])->name('ptsp.lacak');
Route::get('/panduan', [PtspController::class, 'panduan'])->name('ptsp.panduan');

Route::get('/tanda-terima/{no_tiket}', [PtspController::class, 'tandaTerima'])
    ->name('ptsp.tanda-terima')
    ->middleware('signed');

Route::get('/perbaikan/{no_tiket}', [PtspController::class, 'showPerbaikan'])
    ->name('ptsp.perbaikan.show')
    ->middleware('signed');

Route::post('/perbaikan/{no_tiket}', [PtspController::class, 'submitPerbaikan'])
    ->name('ptsp.perbaikan.submit')
    ->middleware('signed');

Route::get('/unduh-hasil/{no_tiket}', [PtspController::class, 'downloadHasil'])
    ->name('ptsp.hasil.download')
    ->middleware('signed');
FILE_CONTENT;

$files['app/Http/Controllers/PtspController.php'] = <<<'FILE_CONTENT'
<?php

namespace App\Http\Controllers;

use App\Models\Layanan;
use App\Models\Permohonan;
use App\Models\PermohonanLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PtspController extends Controller
{
    public function beranda(): View
    {
        $layananAktif   = Layanan::where('is_active', true)->get();
        $totalKategori  = $layananAktif->pluck('kategori_seksi')->unique()->count();
        $totalLayanan   = $layananAktif->count();
        $kategoriCounts = $layananAktif->groupBy('kategori_seksi')->map->count()->toArray();

        return view('ptsp.beranda', compact('totalKategori', 'totalLayanan', 'kategoriCounts'));
    }

    public function ajukan(): View
    {
        $layananByKategori = Layanan::where('is_active', true)
            ->orderBy('kategori_seksi')
            ->orderBy('nama')
            ->get()
            ->groupBy('kategori_seksi');

        return view('ptsp.ajukan', compact('layananByKategori'));
    }

    public function panduan(): View
    {
        return view('ptsp.panduan');
    }

    public function storePermohonan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'layanan_id'       => ['required', 'integer', 'exists:layanans,id'],
            'nama_lengkap'     => ['required', 'string', 'max:150'],
            'no_wa'            => ['required', 'string', 'min:9', 'max:25'],
            'no_surat'         => ['nullable', 'string', 'max:100'],
            'tanggal_surat'    => ['nullable', 'date'],
            'asal_instansi'    => ['nullable', 'string', 'max:150'],
            'tujuan_atas_nama' => ['nullable', 'string', 'max:150'],
            'perihal'          => ['required', 'string', 'max:1000'],
            'dokumen'          => ['required', 'array', 'min:1'],
            'dokumen.*'        => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'dokumen.*.mimes' => 'Setiap berkas harus berformat PDF, JPG, atau PNG.',
            'dokumen.*.max'   => 'Ukuran maksimal setiap berkas adalah 5 MB.',
        ]);

        $uploadedPaths = [];

        try {
            $permohonan = DB::transaction(function () use ($request, $validated, &$uploadedPaths) {
                $layanan = Layanan::where('id', $validated['layanan_id'])
                    ->where('is_active', true)
                    ->firstOrFail();

                $noTiket = $this->generateTicketNumber();
                $folder  = 'dokumen-ptsp/' . date('Y/m') . '/' . $noTiket;

                foreach ($request->file('dokumen', []) as $index => $file) {
                    $label = $layanan->dokumen_wajib[$index]['nama_dokumen'] ?? ('Dokumen ' . ($index + 1));
                    $path  = $file->store($folder, 'public');

                    $uploadedPaths[] = [
                        'label'     => $label,
                        'file_name' => $file->getClientOriginalName(),
                        'path'      => $path,
                        'status'    => 'valid',
                        'note'      => '',
                    ];
                }

                $p = Permohonan::create([
                    'no_tiket'         => $noTiket,
                    'layanan_id'       => $layanan->id,
                    'nama_lengkap'     => $validated['nama_lengkap'],
                    'no_wa'            => $this->normalizePhone($validated['no_wa']),
                    'no_surat'         => $validated['no_surat'] ?? null,
                    'tanggal_surat'    => $validated['tanggal_surat'] ?? null,
                    'asal_instansi'    => $validated['asal_instansi'] ?: 'Perorangan',
                    'tujuan_atas_nama' => $validated['tujuan_atas_nama'] ?? null,
                    'perihal'          => $validated['perihal'],
                    'dokumen_paths'    => $uploadedPaths,
                    'status'           => Permohonan::STATUS_MENUNGGU,
                ]);

                PermohonanLog::create([
                    'permohonan_id' => $p->id,
                    'status'        => Permohonan::STATUS_MENUNGGU,
                    'keterangan'    => 'Permohonan baru berhasil dikirim melalui portal PTSP Online.',
                ]);

                return $p;
            });

            $permohonan->load('layanan');

            $tandaTerimaUrl = URL::temporarySignedRoute(
                'ptsp.tanda-terima',
                now()->addDays(7),
                ['no_tiket' => $permohonan->no_tiket]
            );

            return response()->json([
                'success' => true,
                'message' => 'Permohonan berhasil dikirim.',
                'data'    => [
                    'no_tiket'         => $permohonan->no_tiket,
                    'nama_lengkap'     => $permohonan->nama_lengkap,
                    'no_wa'            => $permohonan->no_wa,
                    'layanan'          => $permohonan->layanan->nama,
                    'estimasi_sla'     => $permohonan->layanan->estimasi_sla,
                    'status'           => $permohonan->display_status,
                    'tanda_terima_url' => $tandaTerimaUrl,
                ],
            ], 201);
        } catch (Throwable $e) {
            foreach ($uploadedPaths as $item) {
                if (! empty($item['path'])) {
                    Storage::disk('public')->delete($item['path']);
                }
            }

            Log::error('Gagal menyimpan permohonan PTSP: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses permohonan. Silakan coba kembali.',
            ], 500);
        }
    }

    public function lacak(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'no_tiket' => ['required', 'string', 'max:40'],
            'no_wa'    => ['required', 'string', 'min:9', 'max:25'],
        ]);

        $ticketCode   = strtoupper(trim($validated['no_tiket']));
        $normalizedWa = $this->normalizePhone($validated['no_wa']);

        $permohonan = Permohonan::with(['layanan', 'logs'])
            ->where('no_tiket', $ticketCode)
            ->first();

        if (! $permohonan) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor tiket tidak ditemukan. Periksa kembali kode tiket Anda.',
            ], 404);
        }

        if ($this->normalizePhone($permohonan->no_wa) !== $normalizedWa) {
            return response()->json([
                'success' => false,
                'message' => 'No. WhatsApp tidak sesuai dengan data pendaftaran untuk tiket tersebut.',
            ], 422);
        }

        $tandaTerimaUrl = URL::temporarySignedRoute(
            'ptsp.tanda-terima',
            now()->addDays(1),
            ['no_tiket' => $permohonan->no_tiket]
        );

        $perbaikanUrl = null;
        $berkasPerbaikan = [];
        if ($permohonan->status === Permohonan::STATUS_PERBAIKAN) {
            $perbaikanUrl = URL::temporarySignedRoute(
                'ptsp.perbaikan.show',
                now()->addDays(3),
                ['no_tiket' => $permohonan->no_tiket]
            );
            $docs = is_array($permohonan->dokumen_paths) ? $permohonan->dokumen_paths : [];
            $flagged = array_values(array_filter($docs, fn ($d) => ($d['status'] ?? '') === 'revision'));
            $berkasPerbaikan = count($flagged) > 0 ? $flagged : $docs;
        }

        $dokumenHasilUrl = null;
        if ($permohonan->status === Permohonan::STATUS_SELESAI && ! empty($permohonan->dokumen_hasil_path)) {
            $dokumenHasilUrl = URL::temporarySignedRoute(
                'ptsp.hasil.download',
                now()->addHours(12),
                ['no_tiket' => $permohonan->no_tiket]
            );
        }

        return response()->json([
            'success' => true,
            'data'    => [
                'no_tiket'           => $permohonan->no_tiket,
                'nama_lengkap'       => $permohonan->nama_lengkap,
                'no_wa'              => $permohonan->no_wa,
                'layanan'            => $permohonan->seksi_label . ' — ' . ($permohonan->layanan->nama ?? '-'),
                'status'             => $permohonan->display_status,
                'status_raw'         => $permohonan->status,
                'catatan_petugas'    => $permohonan->catatan_petugas,
                'diperbarui'         => $permohonan->updated_at->format('d M Y, H:i') . ' WIB',
                'tanda_terima_url'   => $tandaTerimaUrl,
                'perbaikan_url'      => $perbaikanUrl,
                'berkas_perbaikan'   => $berkasPerbaikan,
                'dokumen_hasil_url'  => $dokumenHasilUrl,
                'dokumen_hasil_nama' => $permohonan->dokumen_hasil_nama ?: basename((string) $permohonan->dokumen_hasil_path),
                'riwayat'            => $permohonan->logs->map(fn ($log) => [
                    'status'     => $log->status,
                    'waktu'      => $log->created_at->format('d M Y, H:i') . ' WIB',
                    'keterangan' => $log->keterangan,
                ])->values(),
            ],
        ]);
    }

    public function tandaTerima(Request $request, string $no_tiket): Response|View
    {
        $permohonan = Permohonan::with('layanan')
            ->where('no_tiket', strtoupper(trim($no_tiket)))
            ->firstOrFail();

        $data = [
            'permohonan'    => $permohonan,
            'tanggalDaftar' => $permohonan->created_at->format('d-m-Y') . ' (' . $permohonan->created_at->format('H:i') . ' WIB)',
            'lacakUrl'      => route('ptsp.beranda') . '?lacak=' . urlencode($permohonan->no_tiket),
        ];

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('ptsp.tanda-terima', $data)
                ->setPaper('a5', 'landscape');

            return $pdf->download("Tanda_Terima_{$permohonan->no_tiket}.pdf");
        }

        return view('ptsp.tanda-terima', $data);
    }

    public function showPerbaikan(Request $request, string $no_tiket): View
    {
        $permohonan = Permohonan::with('layanan')
            ->where('no_tiket', strtoupper(trim($no_tiket)))
            ->firstOrFail();

        $submitUrl = URL::temporarySignedRoute(
            'ptsp.perbaikan.submit',
            now()->addHours(6),
            ['no_tiket' => $permohonan->no_tiket]
        );

        return view('ptsp.perbaikan', compact('permohonan', 'submitUrl'));
    }

    public function submitPerbaikan(Request $request, string $no_tiket): RedirectResponse
    {
        $permohonan = Permohonan::where('no_tiket', strtoupper(trim($no_tiket)))->firstOrFail();

        $request->validate([
            'perihal'        => ['nullable', 'string', 'max:1000'],
            'catatan_rev'    => ['nullable', 'string', 'max:500'],
            'revisi_files'   => ['required', 'array', 'min:1'],
            'revisi_files.*' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $docs = is_array($permohonan->dokumen_paths) ? $permohonan->dokumen_paths : [];
        $folder = 'dokumen-ptsp/' . date('Y/m') . '/' . $permohonan->no_tiket;
        $replacedLabels = [];

        foreach ($request->file('revisi_files', []) as $idx => $file) {
            if (! isset($docs[$idx])) {
                continue;
            }
            $path = $file->store($folder, 'public');
            $oldName = $docs[$idx]['file_name'] ?? '';
            $docs[$idx]['previous_file_name'] = $oldName;
            $docs[$idx]['file_name'] = $file->getClientOriginalName();
            $docs[$idx]['path'] = $path;
            $docs[$idx]['status'] = 'revised';
            $docs[$idx]['note'] = '';
            $replacedLabels[] = $docs[$idx]['label'] ?? ('Dokumen ' . ($idx + 1));
        }

        $extraNote = trim((string) $request->input('catatan_rev', ''));
        $permohonan->update([
            'perihal'          => trim((string) $request->input('perihal')) ?: $permohonan->perihal,
            'dokumen_paths'    => $docs,
            'status'           => Permohonan::STATUS_MENUNGGU,
            'has_new_revision' => true,
            'catatan_petugas'  => $extraNote ? "[Revisi Pemohon] {$extraNote}" : 'Berkas revisi telah diunggah ulang oleh pemohon.',
        ]);

        PermohonanLog::create([
            'permohonan_id' => $permohonan->id,
            'status'        => Permohonan::STATUS_MENUNGGU,
            'keterangan'    => 'Pemohon mengunggah ulang berkas: ' . implode(', ', $replacedLabels) . ($extraNote ? " — \"{$extraNote}\"" : ''),
        ]);

        return redirect()
            ->route('ptsp.beranda')
            ->with('status_revisi', "Berkas perbaikan untuk tiket {$permohonan->no_tiket} berhasil dikirim dan kembali masuk antrean verifikasi Tim PTSP.");
    }

    public function downloadHasil(string $no_tiket): Response
    {
        $permohonan = Permohonan::where('no_tiket', strtoupper(trim($no_tiket)))->firstOrFail();

        abort_if(empty($permohonan->dokumen_hasil_path), 404, 'Dokumen hasil belum tersedia.');
        abort_unless(Storage::disk('public')->exists($permohonan->dokumen_hasil_path), 404, 'File dokumen tidak ditemukan.');

        return Storage::disk('public')->download(
            $permohonan->dokumen_hasil_path,
            $permohonan->dokumen_hasil_nama ?: basename($permohonan->dokumen_hasil_path)
        );
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '62')) {
            return '0' . substr($digits, 2);
        }
        return $digits;
    }

    private function generateTicketNumber(): string
    {
        $year = date('Y');
        do {
            $random = str_pad((string) random_int(1000, 9999), 4, '0', STR_PAD_LEFT);
            $code   = "PTSP-NGJ-{$year}-{$random}";
        } while (Permohonan::where('no_tiket', $code)->exists());

        return $code;
    }
}
FILE_CONTENT;

// ----------------------------------------------------------------------------
// 2.5 FILAMENT v5 ADMIN PANEL (LOGIN CUSTOM, BRANDING, 6 MENU & WIDGET)
// ----------------------------------------------------------------------------
$files['app/Providers/Filament/AdminPanelProvider.php'] = <<<'FILE_CONTENT'
<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\LaporanStatistik;
use App\Filament\Pages\MasterLayanan;
use App\Filament\Pages\PermohonanMasuk;
use App\Filament\Pages\RolePermissionManager;
use App\Filament\Widgets\PermohonanTerbaruWidget;
use App\Filament\Widgets\PtspStatsOverview;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(Login::class)
            ->brandName('Admin PTSP — Kemenag Nganjuk')
            ->brandLogo(fn (): View => view('filament.brand-logo'))
            ->brandLogoHeight('2.5rem')
            ->font('Inter')
            ->sidebarCollapsibleOnDesktop()
            ->darkMode(false)
            ->colors([
                'primary' => Color::Emerald,
                'warning' => Color::Amber,
                'danger'  => Color::Rose,
                'info'    => Color::Sky,
                'success' => Color::Emerald,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): View => view('filament.custom-theme')
            )
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_AFTER,
                fn (): View => view('filament.login-demo-box')
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_FOOTER,
                fn (): View => view('filament.sidebar-footer')
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                Dashboard::class,
                PermohonanMasuk::class,
                MasterLayanan::class,
                LaporanStatistik::class,
                RolePermissionManager::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([
                PtspStatsOverview::class,
                PermohonanTerbaruWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
FILE_CONTENT;

$files['app/Filament/Pages/Auth/Login.php'] = <<<'FILE_CONTENT'
<?php

namespace App\Filament\Pages\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Illuminate\Contracts\Support\Htmlable;

class Login extends BaseLogin
{
    public function getHeading(): string|Htmlable
    {
        return 'Login Panel Petugas PTSP';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Masuk untuk mengelola permohonan, master layanan, laporan, dan user.';
    }

    /**
     * Mengisi otomatis kredensial demo saat tombol akun di halaman login diklik.
     */
    public function fillDemo(string $email): void
    {
        $this->form->fill([
            'email'    => $email,
            'password' => 'password123',
            'remember' => true,
        ]);
    }
}
FILE_CONTENT;

$files['resources/views/filament/brand-logo.blade.php'] = <<<'FILE_CONTENT'
@php
    $logoUrl = file_exists(public_path('images/logo-kemenag.webp'))
        ? asset('images/logo-kemenag.webp')
        : (file_exists(public_path('images/logo-kemenag.png'))
            ? asset('images/logo-kemenag.png')
            : asset('images/logo-kemenag.svg'));
@endphp
<div style="display:flex;align-items:center;gap:10px;text-align:left;">
    <img src="{{ $logoUrl }}" alt="Logo Kemenag" style="width:36px;height:36px;object-fit:contain;flex-shrink:0;" />
    <div style="line-height:1.2;">
        <div style="font-size:14px;font-weight:800;color:#0f172a;letter-spacing:-0.01em;">Admin PTSP</div>
        <div style="font-size:11px;font-weight:600;color:#047857;">Kemenag Nganjuk</div>
    </div>
</div>
FILE_CONTENT;

$files['resources/views/filament/custom-theme.blade.php'] = <<<'FILE_CONTENT'
<style>
    /* Penyelarasan Tampilan Login & Sidebar Filament v5 dengan Template PTSP Kemenag Nganjuk */
    body.fi-body {
        background-color: #f1f5f9 !important;
        font-family: 'Inter', system-ui, -apple-system, sans-serif !important;
    }
    .fi-simple-layout {
        background: linear-gradient(135deg, #064e3b 0%, #065f46 50%, #115e59 100%) !important;
        min-height: 100vh !important;
    }
    .fi-simple-main {
        border-radius: 1.5rem !important;
        border: 1px solid #e2e8f0 !important;
        box-shadow: 0 20px 45px rgba(15, 23, 42, 0.25) !important;
        padding: 2rem !important;
        background: #ffffff !important;
    }
    .fi-sidebar {
        background-color: #ffffff !important;
        border-right: 1px solid #e2e8f0 !important;
    }
    .fi-sidebar-item-active > a,
    .fi-sidebar-item-active > button {
        background-color: #ecfdf5 !important;
        color: #065f46 !important;
        font-weight: 700 !important;
        border-radius: 0.75rem !important;
    }
    .fi-topbar {
        border-bottom: 1px solid #e2e8f0 !important;
    }
</style>
FILE_CONTENT;

$files['resources/views/filament/login-demo-box.blade.php'] = <<<'FILE_CONTENT'
<div style="margin-top:16px;padding:14px;border-radius:16px;background:#f8fafc;border:1px solid #e2e8f0;font-size:12px;">
    <div style="font-weight:800;color:#0f172a;margin-bottom:8px;">Akun Demo Petugas (Klik untuk Isi Otomatis):</div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;">
        <button type="button" wire:click="fillDemo('admin@kemenagnganjuk.go.id')" style="padding:7px 10px;border-radius:10px;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;font-weight:700;cursor:pointer;text-align:left;">
            Super Admin
        </button>
        <button type="button" wire:click="fillDemo('ptsp@kemenagnganjuk.go.id')" style="padding:7px 10px;border-radius:10px;background:#f5f3ff;border:1px solid #ddd6fe;color:#5b21b6;font-weight:700;cursor:pointer;text-align:left;">
            PTSP (Front Office)
        </button>
        <button type="button" wire:click="fillDemo('pendma@kemenagnganjuk.go.id')" style="padding:7px 10px;border-radius:10px;background:#f0f9ff;border:1px solid #bae6fd;color:#075985;font-weight:700;cursor:pointer;text-align:left;">
            Operator PENDMA
        </button>
        <button type="button" wire:click="fillDemo('pimpinan@kemenagnganjuk.go.id')" style="padding:7px 10px;border-radius:10px;background:#fffbeb;border:1px solid #fde68a;color:#92400e;font-weight:700;cursor:pointer;text-align:left;">
            Pimpinan
        </button>
    </div>
    <div style="margin-top:10px;padding-top:10px;border-top:1px solid #e2e8f0;display:flex;justify-content:space-between;align-items:center;color:#64748b;font-size:11px;">
        <span>Password: <strong style="color:#0f172a;">password123</strong></span>
        <a href="{{ route('ptsp.beranda') }}" style="color:#047857;font-weight:700;text-decoration:none;">← Portal Publik</a>
    </div>
</div>
FILE_CONTENT;

$files['resources/views/filament/sidebar-footer.blade.php'] = <<<'FILE_CONTENT'
<div style="padding:12px;border-top:1px solid #e2e8f0;">
    <a href="{{ route('ptsp.beranda') }}" style="display:flex;align-items:center;gap:8px;padding:9px 12px;border-radius:12px;background:#f8fafc;border:1px solid #e2e8f0;color:#334155;font-size:12px;font-weight:700;text-decoration:none;">
        <span>← Kembali ke Portal Publik</span>
    </a>
</div>
FILE_CONTENT;

// MENU 3: MASTER LAYANAN (SESUAI TEMPLATE: FILTER, TOGGLE SWITCH, BULK DELETE, MODAL DETAIL & FORM 3 SECTION)
$files['app/Filament/Pages/MasterLayanan.php'] = <<<'FILE_CONTENT'
<?php

namespace App\Filament\Pages;

use App\Models\Layanan;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Livewire\WithPagination;
use Throwable;
use UnitEnum;

class MasterLayanan extends Page
{
    use WithPagination;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-squares-2x2';
    protected static string|UnitEnum|null $navigationGroup = 'PTSP Kemenag Nganjuk';
    protected static ?string $navigationLabel = 'Master Layanan';
    protected static ?string $title = 'Master Layanan';
    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.master-layanan';

    // Filter, Pencarian & Pagination
    public string $search = '';
    public string $kategoriFilter = 'ALL';
    public string $activeFilter = 'ALL';
    public int $perPage = 8;

    // Seleksi Hapus Massal
    public array $selectedIds = [];
    public bool $selectAll = false;

    // Modal Detail Layanan
    public bool $showViewModal = false;
    public ?int $viewRecordId = null;

    // Modal Tambah / Edit Layanan (3 Section + Repeaters)
    public bool $showFormModal = false;
    public ?int $editId = null;
    public string $formKategori = 'SEKJEN';
    public string $formSla = '3 Hari Kerja';
    public string $formNama = '';
    public string $formBiaya = 'Tanpa Biaya / Gratis';
    public bool $formIsActive = true;
    public array $formSyarat = [];
    public array $formDokumen = [];
    public array $formAlur = [];
    public string $formError = '';

    // Modal Konfirmasi Hapus (Satuan & Massal)
    public bool $showDeleteModal = false;
    public string $deleteMode = 'single';
    public ?int $deleteTargetId = null;
    public string $deleteModalTitle = 'Konfirmasi Hapus';
    public string $deleteModalMessage = '';

    public const DEFAULT_SOP = [
        'Pemohon mengajukan permohonan & mengunggah dokumen persyaratan via PTSP Online.',
        'Tim PTSP memeriksa kelengkapan berkas dan meneruskan ke Seksi tujuan.',
        'Seksi terkait melakukan verifikasi teknis & penyusunan dokumen tindak lanjut.',
        'Pengesahan pimpinan dan penerbitan dokumen hasil layanan ke pemohon.',
    ];

    public static function canAccess(): bool
    {
        $user = auth()->user();
        return $user && (
            $user->isSuperAdmin()
            || $user->can('layanan.view')
            || $user->can('layanan.manage')
        );
    }

    /**
     * Membatasi query Master Layanan sesuai seksi khusus untuk role Operator Seksi.
     */
    public static function getScopedQuery(): Builder
    {
        $query = Layanan::query();
        $user  = auth()->user();

        if ($user && $user->isOperatorSeksiOnly() && ! empty($user->seksi)) {
            $query->where('kategori_seksi', $user->seksi);
        }

        return $query;
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            return (string) static::getScopedQuery()->where('is_active', true)->count();
        } catch (Throwable) {
            return null;
        }
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'success';
    }

    public function canManage(): bool
    {
        $user = auth()->user();
        return (bool) ($user && ($user->isSuperAdmin() || $user->can('layanan.manage')));
    }

    public function isSeksiLocked(): bool
    {
        $user = auth()->user();
        return (bool) ($user && $user->isOperatorSeksiOnly() && ! empty($user->seksi));
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
        $this->selectAll = false;
    }

    public function updatedKategoriFilter(): void
    {
        $this->resetPage();
        $this->selectAll = false;
    }

    public function updatedActiveFilter(): void
    {
        $this->resetPage();
        $this->selectAll = false;
    }

    public function updatedSelectAll(bool $value): void
    {
        if ($value) {
            $this->selectedIds = $this->getFilteredQuery()
                ->pluck('id')
                ->map(fn ($id) => (string) $id)
                ->toArray();
        } else {
            $this->selectedIds = [];
        }
    }

    public function updatedSelectedIds(): void
    {
        $totalFiltered = $this->getFilteredQuery()->count();
        $this->selectAll = $totalFiltered > 0 && count($this->selectedIds) >= $totalFiltered;
    }

    protected function getFilteredQuery()
    {
        $query = static::getScopedQuery()->orderBy('kategori_seksi')->orderBy('nama');

        if (! $this->isSeksiLocked() && $this->kategoriFilter !== 'ALL') {
            $query->where('kategori_seksi', $this->kategoriFilter);
        }

        if ($this->activeFilter === 'ACTIVE') {
            $query->where('is_active', true);
        } elseif ($this->activeFilter === 'INACTIVE') {
            $query->where('is_active', false);
        }

        $q = trim($this->search);
        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('nama', 'like', "%{$q}%")
                    ->orWhere('estimasi_sla', 'like', "%{$q}%")
                    ->orWhere('kategori_seksi', 'like', "%{$q}%");
            });
        }

        return $query;
    }

    public function getRecordsProperty()
    {
        return $this->getFilteredQuery()->paginate($this->perPage);
    }

    public function getViewRecordProperty(): ?Layanan
    {
        if (! $this->viewRecordId) {
            return null;
        }

        return static::getScopedQuery()->find($this->viewRecordId);
    }

    public function toggleActive(int $id): void
    {
        if (! $this->canManage()) {
            Notification::make()->title('Anda tidak memiliki izin mengubah Master Layanan.')->danger()->send();
            return;
        }

        $svc = static::getScopedQuery()->find($id);
        if (! $svc) {
            return;
        }

        $svc->update(['is_active' => ! $svc->is_active]);

        Notification::make()
            ->title('Layanan "' . $svc->nama . '" ' . ($svc->is_active ? 'diaktifkan.' : 'dinonaktifkan.'))
            ->success()
            ->send();
    }

    public function openViewModal(int $id): void
    {
        $svc = static::getScopedQuery()->find($id);
        if (! $svc) {
            return;
        }

        $this->viewRecordId  = $svc->id;
        $this->showViewModal = true;
    }

    public function closeViewModal(): void
    {
        $this->showViewModal = false;
        $this->viewRecordId  = null;
    }

    public function editFromViewModal(): void
    {
        $id = $this->viewRecordId;
        $this->closeViewModal();
        if ($id) {
            $this->openFormModal($id);
        }
    }

    public function openFormModal(?int $id = null): void
    {
        if (! $this->canManage()) {
            Notification::make()->title('Anda tidak memiliki izin mengelola Master Layanan.')->danger()->send();
            return;
        }

        $this->formError = '';

        if ($id) {
            $svc = static::getScopedQuery()->find($id);
            if (! $svc) {
                return;
            }

            $this->editId       = $svc->id;
            $this->formKategori = $this->isSeksiLocked() ? (string) auth()->user()->seksi : $svc->kategori_seksi;
            $this->formSla      = $svc->estimasi_sla ?: '3 Hari Kerja';
            $this->formNama     = $svc->nama;
            $this->formBiaya    = $svc->biaya ?: 'Tanpa Biaya / Gratis';
            $this->formIsActive = (bool) $svc->is_active;

            $rawSyarat = is_array($svc->syarat) ? $svc->syarat : [];
            $this->formSyarat = array_values(array_map(
                fn ($x) => ['uraian' => is_string($x) ? $x : (string) ($x['uraian'] ?? '')],
                $rawSyarat
            ));
            if (empty($this->formSyarat)) {
                $this->formSyarat = [['uraian' => 'Scan KTP Pemohon']];
            }

            $rawDok = is_array($svc->dokumen_wajib) ? $svc->dokumen_wajib : [];
            $this->formDokumen = array_values(array_map(
                fn ($d) => [
                    'nama_dokumen' => is_string($d) ? $d : (string) ($d['nama_dokumen'] ?? $d['nama'] ?? ''),
                    'format'       => is_string($d) ? 'PDF/JPG/PNG' : (string) ($d['format'] ?? 'PDF/JPG/PNG'),
                ],
                $rawDok
            ));
            if (empty($this->formDokumen)) {
                $this->formDokumen = [['nama_dokumen' => 'Surat Permohonan', 'format' => 'PDF']];
            }

            $rawAlur = is_array($svc->alur_pelayanan) ? $svc->alur_pelayanan : [];
            $this->formAlur = array_values(array_map(
                fn ($a) => ['tahap' => is_string($a) ? $a : (string) ($a['tahap'] ?? '')],
                $rawAlur
            ));
            if (empty($this->formAlur)) {
                $this->formAlur = array_map(fn ($s) => ['tahap' => $s], self::DEFAULT_SOP);
            }
        } else {
            $this->editId       = null;
            $this->formKategori = $this->isSeksiLocked() ? (string) auth()->user()->seksi : 'SEKJEN';
            $this->formSla      = '3 Hari Kerja';
            $this->formNama     = '';
            $this->formBiaya    = 'Tanpa Biaya / Gratis';
            $this->formIsActive = true;
            $this->formSyarat   = [['uraian' => 'Scan KTP Pemohon']];
            $this->formDokumen  = [['nama_dokumen' => 'Surat Permohonan', 'format' => 'PDF']];
            $this->formAlur     = array_map(fn ($s) => ['tahap' => $s], self::DEFAULT_SOP);
        }

        $this->showFormModal = true;
    }

    public function closeFormModal(): void
    {
        $this->showFormModal = false;
        $this->editId        = null;
        $this->formError     = '';
    }

    public function addSyaratRow(): void
    {
        $this->formSyarat[] = ['uraian' => ''];
    }

    public function removeSyaratRow(int $idx): void
    {
        if (count($this->formSyarat) <= 1) {
            return;
        }
        unset($this->formSyarat[$idx]);
        $this->formSyarat = array_values($this->formSyarat);
    }

    public function addDokumenRow(): void
    {
        $this->formDokumen[] = ['nama_dokumen' => '', 'format' => 'PDF/JPG/PNG'];
    }

    public function removeDokumenRow(int $idx): void
    {
        if (count($this->formDokumen) <= 1) {
            return;
        }
        unset($this->formDokumen[$idx]);
        $this->formDokumen = array_values($this->formDokumen);
    }

    public function addAlurRow(): void
    {
        $this->formAlur[] = ['tahap' => ''];
    }

    public function removeAlurRow(int $idx): void
    {
        if (count($this->formAlur) <= 1) {
            return;
        }
        unset($this->formAlur[$idx]);
        $this->formAlur = array_values($this->formAlur);
    }

    public function moveAlurRow(int $idx, int $dir): void
    {
        $target = $idx + $dir;
        if (! isset($this->formAlur[$idx]) || ! isset($this->formAlur[$target])) {
            return;
        }

        $temp = $this->formAlur[$idx];
        $this->formAlur[$idx] = $this->formAlur[$target];
        $this->formAlur[$target] = $temp;
        $this->formAlur = array_values($this->formAlur);
    }

    public function saveForm(): void
    {
        if (! $this->canManage()) {
            return;
        }

        $this->formError = '';

        $nama  = trim($this->formNama);
        $sla   = trim($this->formSla);
        $biaya = trim($this->formBiaya);

        if ($nama === '' || $sla === '' || $biaya === '') {
            $this->formError = 'Nama Jenis Layanan, Estimasi SLA, dan Biaya Layanan wajib diisi.';
            return;
        }

        $syarat = array_values(array_filter(
            array_map(fn ($r) => ['uraian' => trim((string) ($r['uraian'] ?? ''))], $this->formSyarat),
            fn ($r) => $r['uraian'] !== ''
        ));
        if (empty($syarat)) {
            $syarat = [['uraian' => 'Sesuai ketentuan layanan yang berlaku']];
        }

        $dokumen = array_values(array_filter(
            array_map(fn ($r) => [
                'nama_dokumen' => trim((string) ($r['nama_dokumen'] ?? '')),
                'format'       => in_array(($r['format'] ?? ''), ['PDF', 'PDF/JPG/PNG'], true) ? $r['format'] : 'PDF/JPG/PNG',
            ], $this->formDokumen),
            fn ($r) => $r['nama_dokumen'] !== ''
        ));
        if (empty($dokumen)) {
            $dokumen = [['nama_dokumen' => 'Berkas Persyaratan', 'format' => 'PDF']];
        }

        $alur = array_values(array_filter(
            array_map(fn ($r) => ['tahap' => trim((string) ($r['tahap'] ?? ''))], $this->formAlur),
            fn ($r) => $r['tahap'] !== ''
        ));
        if (empty($alur)) {
            $alur = array_map(fn ($s) => ['tahap' => $s], self::DEFAULT_SOP);
        }

        $payload = [
            'kategori_seksi' => $this->isSeksiLocked() ? (string) auth()->user()->seksi : $this->formKategori,
            'nama'           => $nama,
            'estimasi_sla'   => $sla,
            'biaya'          => $biaya,
            'is_active'      => $this->formIsActive,
            'syarat'         => $syarat,
            'dokumen_wajib'  => $dokumen,
            'alur_pelayanan' => $alur,
        ];

        if ($this->editId) {
            $svc = static::getScopedQuery()->find($this->editId);
            if ($svc) {
                $svc->update($payload);
            }
            $msg = 'Master layanan berhasil diperbarui.';
        } else {
            Layanan::create($payload);
            $msg = 'Layanan baru berhasil ditambahkan.';
        }

        $this->closeFormModal();
        Notification::make()->title($msg)->success()->send();
    }

    public function confirmDeleteSingle(int $id): void
    {
        if (! $this->canManage()) {
            return;
        }

        $svc = static::getScopedQuery()->find($id);
        if (! $svc) {
            return;
        }

        $this->deleteMode         = 'single';
        $this->deleteTargetId     = $svc->id;
        $this->deleteModalTitle   = 'Hapus Master Layanan';
        $this->deleteModalMessage = 'Yakin ingin menghapus layanan "' . $svc->nama . '"? Data permohonan terkait layanan ini juga akan terpengaruh.';
        $this->showDeleteModal    = true;
    }

    public function confirmDeleteBulk(): void
    {
        if (! $this->canManage() || empty($this->selectedIds)) {
            return;
        }

        $count = count($this->selectedIds);
        $this->deleteMode         = 'bulk';
        $this->deleteTargetId     = null;
        $this->deleteModalTitle   = 'Hapus Layanan Terpilih';
        $this->deleteModalMessage = "Hapus {$count} layanan yang dipilih dari Master Layanan?";
        $this->showDeleteModal    = true;
    }

    public function cancelDelete(): void
    {
        $this->showDeleteModal = false;
        $this->deleteTargetId  = null;
    }

    public function executeDelete(): void
    {
        if (! $this->canManage()) {
            return;
        }

        if ($this->deleteMode === 'bulk') {
            $ids = array_map('intval', $this->selectedIds);
            $count = static::getScopedQuery()->whereIn('id', $ids)->delete();
            $this->selectedIds = [];
            $this->selectAll   = false;
            Notification::make()->title("{$count} layanan berhasil dihapus.")->success()->send();
        } elseif ($this->deleteTargetId) {
            $svc = static::getScopedQuery()->find($this->deleteTargetId);
            if ($svc) {
                $svc->delete();
                $this->selectedIds = array_values(array_filter(
                    $this->selectedIds,
                    fn ($x) => (int) $x !== $this->deleteTargetId
                ));
                Notification::make()->title('Layanan berhasil dihapus.')->success()->send();
            }
        }

        $this->cancelDelete();
    }
}
FILE_CONTENT;

$files['resources/views/filament/pages/master-layanan.blade.php'] = <<<'FILE_CONTENT'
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
FILE_CONTENT;

// MENU 2: PERMOHONAN MASUK (SESUAI TEMPLATE: 5 KPI, INLINE STATUS, MODAL DETAIL + PREVIEW + WA)
$files['app/Filament/Pages/PermohonanMasuk.php'] = <<<'FILE_CONTENT'
<?php

namespace App\Filament\Pages;

use App\Models\Layanan;
use App\Models\Permohonan;
use App\Models\PermohonanLog;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\WithFileUploads;
use Livewire\WithPagination;
use Throwable;
use UnitEnum;

class PermohonanMasuk extends Page
{
    use WithFileUploads;
    use WithPagination;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';
    protected static string|UnitEnum|null $navigationGroup = 'PTSP Kemenag Nganjuk';
    protected static ?string $navigationLabel = 'Permohonan Masuk';
    protected static ?string $title = 'Permohonan Masuk';
    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.permohonan-masuk';

    // Filter & Pagination Tabel
    public string $search = '';
    public string $seksiFilter = 'ALL';
    public string $statusFilter = 'ALL';
    public int $perPage = 5;

    // State Modal Detail Permohonan
    public bool $showDetailModal = false;
    public ?int $activeId = null;
    public string $detailStatus = '';
    public string $detailCatatan = '';
    public array $detailDocs = [];
    public ?string $detailResultPath = null;
    public ?string $detailResultName = null;
    public $dokumenHasilUpload = null;
    public string $detailError = '';

    // State Modal Preview Berkas
    public bool $showPreviewModal = false;
    public string $previewTitle = '';
    public string $previewFilename = '';
    public string $previewUrl = '';
    public string $previewMode = 'demo';

    // State Modal Konfirmasi Hapus
    public bool $showDeleteModal = false;
    public ?int $deleteTargetId = null;
    public string $deleteTargetTicket = '';

    public static function canAccess(): bool
    {
        $user = auth()->user();
        return $user && (
            $user->isSuperAdmin()
            || $user->can('permohonan.view_all')
            || $user->can('permohonan.view_seksi')
        );
    }

    public static function getScopedQuery(): Builder
    {
        $query = Permohonan::query()->with('layanan');
        $user  = auth()->user();

        if ($user && $user->isOperatorSeksiOnly() && ! empty($user->seksi)) {
            $query->whereHas('layanan', fn (Builder $q) => $q->where('kategori_seksi', $user->seksi));
        }

        return $query;
    }

    public static function getNavigationBadge(): ?string
    {
        try {
            return (string) static::getScopedQuery()
                ->where('status', Permohonan::STATUS_MENUNGGU)
                ->count();
        } catch (Throwable) {
            return null;
        }
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public function mount(): void
    {
        $ticket = trim((string) request('ticket', ''));
        if ($ticket !== '') {
            $record = static::getScopedQuery()->where('no_tiket', $ticket)->first();
            if ($record) {
                $this->openDetail($record->id);
            }
        }
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSeksiFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function canEditStatus(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        return $user->isSuperAdmin()
            || $user->can('permohonan.approve_ptsp')
            || $user->can('permohonan.process_seksi')
            || $user->can('permohonan.upload_hasil')
            || $user->can('permohonan.request_revision');
    }

    public function canDeleteRecord(): bool
    {
        $user = auth()->user();
        return $user && ($user->isSuperAdmin() || $user->can('permohonan.delete'));
    }

    public function isSeksiLocked(): bool
    {
        $user = auth()->user();
        return (bool) ($user && $user->isOperatorSeksiOnly());
    }

    public function filterByKpi(string $status): void
    {
        $this->statusFilter = $this->statusFilter === $status ? 'ALL' : $status;
        $this->resetPage();
    }

    public function getKpiProperty(): array
    {
        $base = static::getScopedQuery();

        return [
            'menunggu'  => (clone $base)->where('status', Permohonan::STATUS_MENUNGGU)->count(),
            'diterima'  => (clone $base)->where('status', Permohonan::STATUS_DITERIMA)->count(),
            'proses'    => (clone $base)->where('status', Permohonan::STATUS_PROSES)->count(),
            'selesai'   => (clone $base)->where('status', Permohonan::STATUS_SELESAI)->count(),
            'perbaikan' => (clone $base)->where('status', Permohonan::STATUS_PERBAIKAN)->count(),
        ];
    }

    public function getRecordsProperty()
    {
        $query = static::getScopedQuery()->latest('created_at');

        if (! $this->isSeksiLocked() && $this->seksiFilter !== 'ALL') {
            $query->whereHas('layanan', fn (Builder $q) => $q->where('kategori_seksi', $this->seksiFilter));
        }

        if ($this->statusFilter !== 'ALL') {
            $query->where('status', $this->statusFilter);
        }

        $q = trim($this->search);
        if ($q !== '') {
            $query->where(function (Builder $sub) use ($q) {
                $sub->where('no_tiket', 'like', "%{$q}%")
                    ->orWhere('nama_lengkap', 'like', "%{$q}%")
                    ->orWhere('no_wa', 'like', "%{$q}%")
                    ->orWhere('asal_instansi', 'like', "%{$q}%")
                    ->orWhereHas('layanan', fn (Builder $lq) => $lq->where('nama', 'like', "%{$q}%"));
            });
        }

        return $query->paginate($this->perPage);
    }

    public function getActiveRecordProperty(): ?Permohonan
    {
        if (! $this->activeId) {
            return null;
        }

        return static::getScopedQuery()
            ->with(['layanan', 'logs.user'])
            ->find($this->activeId);
    }

    public function quickUpdateStatus(int $id, string $newStatus): void
    {
        if (! $this->canEditStatus()) {
            Notification::make()->title('Anda tidak memiliki izin mengubah status permohonan.')->danger()->send();
            return;
        }

        $record = static::getScopedQuery()->with('layanan')->find($id);
        if (! $record) {
            return;
        }

        // Status Selesai (wajib upload hasil) & Perbaikan (wajib catatan & pilih berkas) -> buka Modal Detail
        if ($newStatus === Permohonan::STATUS_SELESAI || $newStatus === Permohonan::STATUS_PERBAIKAN) {
            $this->openDetail($record->id, $newStatus);
            Notification::make()
                ->title($newStatus === Permohonan::STATUS_SELESAI
                    ? 'Unggah dokumen tindak lanjut terlebih dahulu untuk menyelesaikan layanan.'
                    : 'Tandai berkas yang perlu diperbaiki & isi catatan alasan perbaikan.')
                ->warning()
                ->send();
            return;
        }

        $record->update([
            'status'           => $newStatus,
            'has_new_revision' => false,
        ]);

        PermohonanLog::create([
            'permohonan_id' => $record->id,
            'user_id'       => auth()->id(),
            'status'        => $record->fresh()->display_status,
            'keterangan'    => 'Status diperbarui oleh ' . (auth()->user()->name ?? 'Petugas PTSP') . '.',
        ]);

        Notification::make()
            ->title("Status {$record->no_tiket} diperbarui menjadi {$record->fresh()->display_status}.")
            ->success()
            ->send();
    }

    public function openDetail(int $id, ?string $presetStatus = null): void
    {
        $record = static::getScopedQuery()->with(['layanan', 'logs.user'])->find($id);
        if (! $record) {
            return;
        }

        $this->activeId           = $record->id;
        $this->detailStatus       = $presetStatus ?: $record->status;
        $this->detailCatatan      = (string) ($record->catatan_petugas ?? '');
        $this->detailResultPath   = $record->dokumen_hasil_path;
        $this->detailResultName   = $record->dokumen_hasil_nama ?: ($record->dokumen_hasil_path ? basename($record->dokumen_hasil_path) : null);
        $this->dokumenHasilUpload = null;
        $this->detailError        = '';

        $docs = is_array($record->dokumen_paths) ? $record->dokumen_paths : [];
        $this->detailDocs = array_values(array_map(fn ($d) => [
            'label'              => $d['label'] ?? 'Dokumen',
            'file_name'          => $d['file_name'] ?? '-',
            'path'               => $d['path'] ?? '',
            'status'             => $d['status'] ?? 'valid',
            'note'               => $d['note'] ?? '',
            'previous_file_name' => $d['previous_file_name'] ?? '',
        ], $docs));

        $this->showDetailModal = true;
    }

    public function closeDetail(): void
    {
        $this->showDetailModal    = false;
        $this->activeId           = null;
        $this->dokumenHasilUpload = null;
        $this->detailError        = '';
    }

    public function setDocStatus(int $idx, string $status): void
    {
        if (! $this->canEditStatus() || ! isset($this->detailDocs[$idx])) {
            return;
        }

        $this->detailDocs[$idx]['status'] = $status;
        if ($status !== 'revision') {
            $this->detailDocs[$idx]['note'] = '';
        } else {
            $this->detailStatus = Permohonan::STATUS_PERBAIKAN;
        }
    }

    public function appendQuickNote(string $text): void
    {
        $cur = trim($this->detailCatatan);
        $this->detailCatatan = $cur !== '' ? ($cur . ' ' . $text) : $text;
    }

    public function saveDetail(): void
    {
        if (! $this->canEditStatus()) {
            return;
        }

        $record = static::getScopedQuery()->with('layanan')->find($this->activeId);
        if (! $record) {
            return;
        }

        $this->detailError = '';
        $catatan = trim($this->detailCatatan);

        if ($this->detailStatus === Permohonan::STATUS_PERBAIKAN && $catatan === '') {
            $this->detailError = 'Wajib mengisi Catatan Alasan Perbaikan agar pemohon mengetahui kekurangan berkasnya.';
            return;
        }

        if ($this->detailStatus === Permohonan::STATUS_SELESAI && ! $this->dokumenHasilUpload && empty($this->detailResultPath)) {
            $this->detailError = 'Wajib mengunggah Dokumen Tindak Lanjut sebelum mengubah status ke Sudah Ditindaklanjuti.';
            return;
        }

        $resultPath = $this->detailResultPath;
        $resultName = $this->detailResultName;

        if ($this->dokumenHasilUpload) {
            $this->validate([
                'dokumenHasilUpload' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            ], [
                'dokumenHasilUpload.mimes' => 'Dokumen tindak lanjut harus berformat PDF, JPG, atau PNG.',
                'dokumenHasilUpload.max'   => 'Ukuran dokumen tindak lanjut maksimal 5 MB.',
            ]);

            $resultPath = $this->dokumenHasilUpload->store('dokumen-hasil-ptsp', 'public');
            $resultName = $this->dokumenHasilUpload->getClientOriginalName();
        }

        $record->update([
            'status'             => $this->detailStatus,
            'catatan_petugas'    => $catatan !== '' ? $catatan : null,
            'dokumen_paths'      => $this->detailDocs,
            'dokumen_hasil_path' => $resultPath,
            'dokumen_hasil_nama' => $resultName,
            'has_new_revision'   => false,
        ]);

        $fresh = $record->fresh(['layanan']);
        PermohonanLog::create([
            'permohonan_id' => $record->id,
            'user_id'       => auth()->id(),
            'status'        => $fresh->display_status,
            'keterangan'    => $catatan !== ''
                ? $catatan
                : ($this->detailStatus === Permohonan::STATUS_SELESAI
                    ? 'Dokumen tindak lanjut telah diterbitkan.'
                    : 'Status diperbarui oleh ' . (auth()->user()->name ?? 'Petugas PTSP') . '.'),
        ]);

        $ticket = $record->no_tiket;
        $this->closeDetail();

        Notification::make()
            ->title("Perubahan tiket {$ticket} berhasil disimpan.")
            ->success()
            ->send();
    }

    public function openDocPreview(int $idx): void
    {
        if (! isset($this->detailDocs[$idx])) {
            return;
        }

        $doc = $this->detailDocs[$idx];
        $this->openPreviewWindow(
            $doc['label'] ?? 'Berkas Unggahan',
            $doc['file_name'] ?? '-',
            $doc['path'] ?? ''
        );
    }

    public function openResultPreview(): void
    {
        if ($this->dokumenHasilUpload) {
            $name = $this->dokumenHasilUpload->getClientOriginalName();
            $isImg = str_starts_with((string) $this->dokumenHasilUpload->getMimeType(), 'image/');
            $this->previewTitle    = 'Dokumen Tindak Lanjut (Baru Diunggah)';
            $this->previewFilename = $name;
            $this->previewUrl      = $isImg ? $this->dokumenHasilUpload->temporaryUrl() : '';
            $this->previewMode     = $isImg ? 'image' : 'pending_pdf';
            $this->showPreviewModal = true;
            return;
        }

        if (! empty($this->detailResultPath)) {
            $this->openPreviewWindow(
                'Dokumen Tindak Lanjut Permohonan',
                $this->detailResultName ?: basename($this->detailResultPath),
                $this->detailResultPath
            );
        }
    }

    protected function openPreviewWindow(string $title, string $filename, string $path): void
    {
        $this->previewTitle    = $title;
        $this->previewFilename = $filename;
        $this->previewUrl      = '';
        $this->previewMode     = 'demo';

        if ($path !== '' && Storage::disk('public')->exists($path)) {
            $url = Storage::disk('public')->url($path);
            $ext = strtolower(pathinfo($filename ?: $path, PATHINFO_EXTENSION));
            $this->previewUrl = $url;
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
                $this->previewMode = 'image';
            } elseif ($ext === 'pdf') {
                $this->previewMode = 'pdf';
            } else {
                $this->previewMode = 'download';
            }
        }

        $this->showPreviewModal = true;
    }

    public function closePreview(): void
    {
        $this->showPreviewModal = false;
    }

    public function confirmDelete(int $id): void
    {
        if (! $this->canDeleteRecord()) {
            return;
        }

        $record = static::getScopedQuery()->find($id);
        if (! $record) {
            return;
        }

        $this->deleteTargetId     = $record->id;
        $this->deleteTargetTicket = $record->no_tiket;
        $this->showDeleteModal    = true;
    }

    public function cancelDelete(): void
    {
        $this->showDeleteModal    = false;
        $this->deleteTargetId     = null;
        $this->deleteTargetTicket = '';
    }

    public function executeDelete(): void
    {
        if (! $this->canDeleteRecord() || ! $this->deleteTargetId) {
            return;
        }

        $record = static::getScopedQuery()->find($this->deleteTargetId);
        if ($record) {
            $ticket = $record->no_tiket;
            $record->delete();
            Notification::make()->title("Permohonan {$ticket} berhasil dihapus.")->success()->send();
        }

        $this->cancelDelete();
    }

    public function getPerbaikanSignedUrl(Permohonan $record): string
    {
        return URL::temporarySignedRoute(
            'ptsp.perbaikan.show',
            now()->addDays(3),
            ['no_tiket' => $record->no_tiket]
        );
    }

    public function getTandaTerimaSignedUrl(Permohonan $record): string
    {
        return URL::temporarySignedRoute(
            'ptsp.tanda-terima',
            now()->addDays(1),
            ['no_tiket' => $record->no_tiket]
        );
    }

    public function buildWaPerbaikanMessage(Permohonan $record): string
    {
        $note = trim($this->detailCatatan) !== '' ? trim($this->detailCatatan) : 'Mohon melengkapi berkas persyaratan.';
        $flagged = array_values(array_filter($this->detailDocs, fn ($d) => ($d['status'] ?? '') === 'revision'));
        $filesText = '';
        if (count($flagged) > 0) {
            $lines = array_map(
                fn ($d) => '- ' . ($d['label'] ?? 'Berkas') . (! empty($d['note']) ? ' (' . $d['note'] . ')' : ''),
                $flagged
            );
            $filesText = "\nBerkas perlu diunggah ulang:\n" . implode("\n", $lines);
        }

        $link = $this->getPerbaikanSignedUrl($record);

        return "Yth. {$record->nama_lengkap},\n"
            . "Permohonan PTSP Kemenag Kab. Nganjuk Anda dengan No. Tiket *{$record->no_tiket}* (" . ($record->layanan->nama ?? '-') . ") berstatus *PERBAIKAN*.\n\n"
            . "Catatan Petugas: {$note}{$filesText}\n\n"
            . "Silakan unggah ulang berkas melalui tautan berikut:\n{$link}";
    }

    public function buildWaChatUrl(Permohonan $record): string
    {
        $digits = preg_replace('/\D+/', '', (string) $record->no_wa) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '62' . substr($digits, 1);
        }

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($this->buildWaPerbaikanMessage($record));
    }
}
FILE_CONTENT;

$files['resources/views/filament/pages/permohonan-masuk.blade.php'] = <<<'FILE_CONTENT'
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
        <div class="pm-kpi-grid">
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
FILE_CONTENT;

// MENU 4: LAPORAN & STATISTIK (FILAMENT v5 CUSTOM PAGE — SESUAI TEMPLATE)
$files['app/Filament/Pages/LaporanStatistik.php'] = <<<'FILE_CONTENT'
<?php

namespace App\Filament\Pages;

use App\Models\Layanan;
use App\Models\Permohonan;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class LaporanStatistik extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar';
    protected static string|UnitEnum|null $navigationGroup = 'PTSP Kemenag Nganjuk';
    protected static ?string $navigationLabel = 'Laporan & Statistik';
    protected static ?string $title = 'Laporan & Statistik';
    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.laporan-statistik';

    public string $timePreset = 'ALL';
    public string $seksiFilter = 'ALL';
    public string $statusFilter = 'ALL';
    public string $startDate = '';
    public string $endDate = '';
    public string $distTab = 'seksi';

    public static function canAccess(): bool
    {
        $user = auth()->user();
        return $user && ($user->isSuperAdmin() || $user->can('laporan.view'));
    }

    public function canExport(): bool
    {
        $user = auth()->user();
        return (bool) ($user && ($user->isSuperAdmin() || $user->can('laporan.export')));
    }

    public function isSeksiLocked(): bool
    {
        $user = auth()->user();
        return (bool) ($user && $user->isOperatorSeksiOnly());
    }

    public function resetFilters(): void
    {
        $this->timePreset   = 'ALL';
        $this->seksiFilter  = 'ALL';
        $this->statusFilter = 'ALL';
        $this->startDate    = '';
        $this->endDate      = '';
    }

    protected function getFilteredQuery(): Builder
    {
        $query = Permohonan::query()->with('layanan');
        $user  = auth()->user();

        if ($user && $user->isOperatorSeksiOnly() && ! empty($user->seksi)) {
            $query->whereHas('layanan', fn (Builder $q) => $q->where('kategori_seksi', $user->seksi));
        } elseif ($this->seksiFilter !== 'ALL') {
            $query->whereHas('layanan', fn (Builder $q) => $q->where('kategori_seksi', $this->seksiFilter));
        }

        if ($this->statusFilter !== 'ALL') {
            $query->where('status', $this->statusFilter);
        }

        if ($this->timePreset === 'TODAY') {
            $query->whereDate('created_at', today());
        } elseif ($this->timePreset === '7D') {
            $query->where('created_at', '>=', now()->subDays(7)->startOfDay());
        } elseif ($this->timePreset === '14D') {
            $query->where('created_at', '>=', now()->subDays(14)->startOfDay());
        } elseif ($this->timePreset === '30D') {
            $query->where('created_at', '>=', now()->subDays(30)->startOfDay());
        } elseif ($this->timePreset === 'CUSTOM') {
            if ($this->startDate !== '') {
                $query->whereDate('created_at', '>=', $this->startDate);
            }
            if ($this->endDate !== '') {
                $query->whereDate('created_at', '<=', $this->endDate);
            }
        }

        return $query;
    }

    public function getReportDataProperty(): array
    {
        $apps      = $this->getFilteredQuery()->orderBy('created_at')->get();
        $total     = $apps->count();
        $menunggu  = $apps->where('status', Permohonan::STATUS_MENUNGGU)->count();
        $diterima  = $apps->where('status', Permohonan::STATUS_DITERIMA)->count();
        $proses    = $apps->where('status', Permohonan::STATUS_PROSES)->count();
        $selesai   = $apps->where('status', Permohonan::STATUS_SELESAI)->count();
        $perbaikan = $apps->where('status', Permohonan::STATUS_PERBAIKAN)->count();
        $aktif     = $total - $selesai - $perbaikan;

        $statusBreakdown = [
            ['key' => Permohonan::STATUS_MENUNGGU,  'label' => 'Menunggu PTSP',  'color' => '#f59e0b', 'count' => $menunggu],
            ['key' => Permohonan::STATUS_DITERIMA,  'label' => 'Diterima PTSP',  'color' => '#0ea5e9', 'count' => $diterima],
            ['key' => Permohonan::STATUS_PROSES,    'label' => 'Dalam Proses',   'color' => '#6366f1', 'count' => $proses],
            ['key' => Permohonan::STATUS_SELESAI,   'label' => 'Ditindaklanjuti','color' => '#10b981', 'count' => $selesai],
            ['key' => Permohonan::STATUS_PERBAIKAN, 'label' => 'Perbaikan',      'color' => '#f43f5e', 'count' => $perbaikan],
        ];

        $byDate = $apps
            ->groupBy(fn ($a) => $a->created_at->format('Y-m-d'))
            ->map->count()
            ->sortKeys()
            ->toArray();

        $bySeksi = [];
        foreach (array_keys(Layanan::KATEGORI_OPTIONS) as $kode) {
            $subset    = $apps->filter(fn ($a) => ($a->layanan->kategori_seksi ?? '') === $kode);
            $bySeksi[] = [
                'kode'    => $kode,
                'label'   => str_replace('_', ' ', $kode),
                'total'   => $subset->count(),
                'selesai' => $subset->where('status', Permohonan::STATUS_SELESAI)->count(),
            ];
        }
        usort($bySeksi, fn ($a, $b) => $b['total'] <=> $a['total']);

        $byLayanan = $apps->groupBy(fn ($a) => $a->layanan->nama ?? 'Lainnya')
            ->map(function ($items, $nama) {
                $kode      = $items->first()->layanan->kategori_seksi ?? 'SEKJEN';
                $selesai   = $items->where('status', Permohonan::STATUS_SELESAI)->count();
                $perbaikan = $items->where('status', Permohonan::STATUS_PERBAIKAN)->count();
                $totalRow  = $items->count();

                return [
                    'nama'      => $nama,
                    'kode'      => $kode,
                    'seksi'     => str_replace('_', ' ', $kode),
                    'total'     => $totalRow,
                    'selesai'   => $selesai,
                    'proses'    => $totalRow - $selesai - $perbaikan,
                    'perbaikan' => $perbaikan,
                ];
            })
            ->sortByDesc('total')
            ->values()
            ->toArray();

        return compact(
            'total',
            'selesai',
            'aktif',
            'perbaikan',
            'statusBreakdown',
            'byDate',
            'bySeksi',
            'byLayanan'
        );
    }

    public function exportCsv(): StreamedResponse
    {
        abort_unless($this->canExport(), 403);

        $rows     = $this->getFilteredQuery()->latest()->get();
        $filename = 'Laporan_PTSP_Nganjuk_' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['No Tiket', 'Tanggal', 'Pemohon', 'No WA', 'Seksi', 'Jenis Layanan', 'Status']);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->no_tiket,
                    $r->created_at->format('d M Y, H:i') . ' WIB',
                    $r->nama_lengkap,
                    $r->no_wa,
                    $r->seksi_label,
                    $r->layanan->nama ?? '-',
                    $r->display_status,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
FILE_CONTENT;

$files['resources/views/filament/pages/laporan-statistik.blade.php'] = <<<'FILE_CONTENT'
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
FILE_CONTENT;

// MENU 6: ROLE & PERMISSION MANAGER (FILAMENT v5 CUSTOM PAGE)
$files['app/Filament/Pages/RolePermissionManager.php'] = <<<'FILE_CONTENT'
<?php

namespace App\Filament\Pages;

use BackedEnum;
use Database\Seeders\PtspSeeder;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use UnitEnum;

class RolePermissionManager extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';
    protected static string|UnitEnum|null $navigationGroup = 'Pengaturan & Akses';
    protected static ?string $navigationLabel = 'Role & Permission';
    protected static ?string $title = 'Matriks Role & Permission (Preset PTSP)';
    protected static ?int $navigationSort = 5;

    protected string $view = 'filament.pages.role-permission-manager';

    public string $selectedRole = 'PTSP';
    public array $selectedPermissions = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();
        return $user && ($user->isSuperAdmin() || $user->can('role.manage'));
    }

    public function mount(): void
    {
        $this->loadRolePermissions($this->selectedRole);
    }

    public function selectRole(string $roleName): void
    {
        $this->selectedRole = $roleName;
        $this->loadRolePermissions($roleName);
    }

    protected function loadRolePermissions(string $roleName): void
    {
        $role = Role::where('name', $roleName)->first();
        $this->selectedPermissions = $role ? $role->permissions->pluck('name')->toArray() : [];
    }

    public function savePermissions(): void
    {
        $role = Role::firstOrCreate(['name' => $this->selectedRole, 'guard_name' => 'web']);
        foreach ($this->selectedPermissions as $p) {
            Permission::firstOrCreate(['name' => $p, 'guard_name' => 'web']);
        }
        $role->syncPermissions($this->selectedPermissions);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Notification::make()
            ->title("Hak akses role {$this->selectedRole} berhasil disimpan.")
            ->success()
            ->send();
    }

    public function resetDefault(): void
    {
        $defaults = PtspSeeder::DEFAULT_ROLE_PRESETS[$this->selectedRole] ?? [];
        $this->selectedPermissions = $defaults;
        $this->savePermissions();
    }
}
FILE_CONTENT;

$files['resources/views/filament/pages/role-permission-manager.blade.php'] = <<<'FILE_CONTENT'
<x-filament-panels::page>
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
FILE_CONTENT;

// DASHBOARD WIDGETS (KPI + PERMOHONAN TERBARU)
$files['app/Filament/Widgets/PtspStatsOverview.php'] = <<<'FILE_CONTENT'
<?php

namespace App\Filament\Widgets;

use App\Models\Layanan;
use App\Models\Permohonan;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PtspStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $base = Permohonan::query();
        $layananQuery = Layanan::where('is_active', true);
        $user = auth()->user();
        if ($user && $user->isOperatorSeksiOnly() && ! empty($user->seksi)) {
            $base->whereHas('layanan', fn ($q) => $q->where('kategori_seksi', $user->seksi));
            $layananQuery->where('kategori_seksi', $user->seksi);
        }

        $total     = (clone $base)->count();
        $menunggu  = (clone $base)->where('status', Permohonan::STATUS_MENUNGGU)->count();
        $proses    = (clone $base)->where('status', Permohonan::STATUS_PROSES)->count();
        $selesai   = (clone $base)->where('status', Permohonan::STATUS_SELESAI)->count();
        $perbaikan = (clone $base)->where('status', Permohonan::STATUS_PERBAIKAN)->count();

        return [
            Stat::make('Total Permohonan', $total)
                ->description($layananQuery->count() . ' jenis layanan aktif')
                ->color('primary'),
            Stat::make('Menunggu PTSP', $menunggu)
                ->description($perbaikan . ' perlu perbaikan')
                ->color('warning'),
            Stat::make('Dalam Proses Seksi', $proses)
                ->description('Sedang ditelaah seksi')
                ->color('info'),
            Stat::make('Sudah Ditindaklanjuti', $selesai)
                ->description($total > 0 ? round(($selesai / $total) * 100) . '% selesai' : '0% selesai')
                ->color('success'),
        ];
    }
}
FILE_CONTENT;

$files['app/Filament/Widgets/PermohonanTerbaruWidget.php'] = <<<'FILE_CONTENT'
<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\PermohonanMasuk;
use App\Models\Permohonan;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class PermohonanTerbaruWidget extends TableWidget
{
    protected static ?int $sort = 2;
    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Permohonan Terbaru')
            ->query(PermohonanMasuk::getScopedQuery()->latest()->limit(5))
            ->paginated(false)
            ->columns([
                TextColumn::make('no_tiket')->label('No. Tiket')->weight('bold'),
                TextColumn::make('nama_lengkap')->label('Pemohon'),
                TextColumn::make('layanan.kategori_seksi')
                    ->label('Seksi')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => str_replace('_', ' ', $state ?? '-')),
                TextColumn::make('layanan.nama')->label('Jenis Layanan')->limit(40),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (Permohonan $r): string => $r->display_status)
                    ->color(fn (string $state): string => match ($state) {
                        Permohonan::STATUS_SELESAI   => 'success',
                        Permohonan::STATUS_PROSES    => 'info',
                        Permohonan::STATUS_DITERIMA  => 'primary',
                        Permohonan::STATUS_PERBAIKAN => 'danger',
                        default                      => 'warning',
                    }),
            ])
            ->recordActions([
                Action::make('proses')
                    ->label('Detail')
                    ->url(fn (Permohonan $record): string => PermohonanMasuk::getUrl(['ticket' => $record->no_tiket])),
            ]);
    }
}
FILE_CONTENT;

// ----------------------------------------------------------------------------
// 2.6 MODULAR BLADE LAYOUT & PARTIALS (PORTAL PUBLIK SESUAI TEMPLATE)
// ----------------------------------------------------------------------------
$files['resources/views/layouts/ptsp.blade.php'] = <<<'FILE_CONTENT'
<!DOCTYPE html>
<html lang="id">

@include('layouts.partials.head')

<body class="bg-slate-50 text-slate-800 antialiased selection:bg-emerald-200 selection:text-emerald-900 min-h-screen flex flex-col">

    @include('layouts.partials.header')

    @if (session('status_revisi'))
        <div class="max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 pt-4">
            <div class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs font-bold text-emerald-800 shadow-xs">
                ✓ {{ session('status_revisi') }}
            </div>
        </div>
    @endif

    <main id="mainContent" class="flex-1 flex flex-col">
        @yield('content')
    </main>

    @include('layouts.partials.footer')
    @include('layouts.partials.modal-lacak')
    @include('layouts.partials.a11y-widget')

    <div id="toastBox" role="status" aria-live="polite" class="hidden fixed bottom-5 left-1/2 -translate-x-1/2 z-[80] px-4 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold shadow-xl"></div>

    <script>
        function toggleMobileMenu() {
            const menu = document.getElementById('mobileMenu');
            const btn = document.getElementById('mobileMenuToggleBtn');
            if (!menu) return;
            const isHidden = menu.classList.toggle('hidden');
            if (btn) btn.setAttribute('aria-expanded', String(!isHidden));
        }

        function showToast(message) {
            const box = document.getElementById('toastBox');
            if (!box) return;
            box.textContent = message;
            box.classList.remove('hidden');
            clearTimeout(window.__ptspToastTimer);
            window.__ptspToastTimer = setTimeout(() => box.classList.add('hidden'), 3000);
        }
    </script>

    @stack('scripts')
</body>
</html>
FILE_CONTENT;

$files['resources/views/layouts/partials/head.blade.php'] = <<<'FILE_CONTENT'
@php
    $faviconUrl = file_exists(public_path('images/logo-kemenag.webp'))
        ? asset('images/logo-kemenag.webp')
        : (file_exists(public_path('images/logo-kemenag.png'))
            ? asset('images/logo-kemenag.png')
            : asset('images/logo-kemenag.svg'));
@endphp
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="description" content="@yield('meta_description', 'Portal Pelayanan Terpadu Satu Pintu (PTSP) Kantor Kementerian Agama Kabupaten Nganjuk.')" />
    <link rel="icon" href="{{ $faviconUrl }}" />
    <title>@yield('title', 'PTSP Kemenag Kabupaten Nganjuk — Pelayanan Terpadu Satu Pintu')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] },
                        colors: { emas: { 400: '#fbbf24', 500: '#f59e0b', 600: '#d97706' } }
                    }
                }
            };
        </script>
    @endif

    <style>
        html { font-family: 'Inter', system-ui, -apple-system, sans-serif; scroll-behavior: smooth; }
        html.font-lg { font-size: 17px; }
        html.font-xl { font-size: 19px; }
        html.mode-high-contrast body { background-color: #000000 !important; color: #facc15 !important; }
        html.mode-high-contrast header,
        html.mode-high-contrast main,
        html.mode-high-contrast footer,
        html.mode-high-contrast .bg-white,
        html.mode-high-contrast .bg-slate-50,
        html.mode-high-contrast .bg-emerald-50 {
            background-color: #0a0a0a !important;
            color: #facc15 !important;
            border-color: #facc15 !important;
        }
        html.mode-high-contrast input,
        html.mode-high-contrast select,
        html.mode-high-contrast textarea {
            background-color: #000000 !important;
            color: #facc15 !important;
            border-color: #facc15 !important;
        }
        ::-webkit-scrollbar { width: 7px; height: 7px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        @media print {
            body * { visibility: hidden !important; }
            #receiptPrintArea, #receiptPrintArea * { visibility: visible !important; }
            #receiptPrintArea {
                position: fixed !important; left: 0 !important; top: 0 !important;
                width: 100% !important; margin: 0 !important; padding: 12px !important;
                background: #ffffff !important; box-shadow: none !important;
            }
        }
    </style>
    @stack('styles')
</head>
FILE_CONTENT;

$files['resources/views/layouts/partials/header.blade.php'] = <<<'FILE_CONTENT'
@php
    $logoUrl = file_exists(public_path('images/logo-kemenag.webp'))
        ? asset('images/logo-kemenag.webp')
        : (file_exists(public_path('images/logo-kemenag.png'))
            ? asset('images/logo-kemenag.png')
            : asset('images/logo-kemenag.svg'));
@endphp
<header id="mainHeader" class="sticky top-0 z-30 bg-white/95 backdrop-blur-md border-b border-slate-200/90">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16 sm:h-20 gap-3">
            <a href="{{ route('ptsp.beranda') }}" class="flex items-center gap-3 text-left focus:outline-none group shrink-0">
                <img src="{{ $logoUrl }}" alt="Logo Kemenag Kabupaten Nganjuk" class="w-10 h-10 sm:w-11 sm:h-11 object-contain shrink-0 transition-transform group-hover:scale-105" />
                <div class="leading-tight">
                    <span class="block text-sm sm:text-base font-extrabold tracking-tight text-slate-900">PTSP KEMENAG</span>
                    <span class="block text-[11px] sm:text-xs font-medium text-emerald-700">Kabupaten Nganjuk</span>
                </div>
            </a>

            @include('layouts.partials.navbar', ['mobile' => false])

            <div class="hidden md:flex items-center gap-2.5 shrink-0">
                <a href="{{ url('/admin') }}" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold flex items-center gap-1.5 transition">
                    <svg class="w-4 h-4 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span>@auth Panel Admin @else Login Admin @endauth</span>
                </a>
                <a href="{{ route('ptsp.ajukan') }}" class="px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-sm transition flex items-center gap-1.5">
                    <span>Ajukan Sekarang</span>
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                    </svg>
                </a>
            </div>

            <button id="mobileMenuToggleBtn" type="button" onclick="toggleMobileMenu()" aria-expanded="false" aria-controls="mobileMenu" aria-label="Buka Menu Navigasi" class="md:hidden p-2.5 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-100 transition">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
        </div>
    </div>

    <div id="mobileMenu" class="hidden md:hidden border-t border-slate-200 bg-white px-4 py-3 space-y-1.5">
        @include('layouts.partials.navbar', ['mobile' => true])
        <div class="pt-2 border-t border-slate-100 grid grid-cols-2 gap-2">
            <a href="{{ url('/admin') }}" class="px-3 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 text-center hover:bg-slate-50 transition">
                @auth Panel Admin @else Login Admin @endauth
            </a>
            <a href="{{ route('ptsp.ajukan') }}" class="px-3 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold text-center transition">
                Ajukan Sekarang
            </a>
        </div>
    </div>
</header>
FILE_CONTENT;

$files['resources/views/layouts/partials/navbar.blade.php'] = <<<'FILE_CONTENT'
@php
    $isMobile  = $mobile ?? false;
    $isBeranda = request()->routeIs('ptsp.beranda');
    $isPanduan = request()->routeIs('ptsp.panduan');
@endphp

@if ($isMobile)
    <nav aria-label="Navigasi Mobile" class="space-y-1">
        <a href="{{ route('ptsp.beranda') }}" class="block w-full text-left px-3.5 py-2.5 rounded-xl text-sm font-semibold transition {{ $isBeranda ? 'text-emerald-800 bg-emerald-50' : 'text-slate-700 hover:bg-emerald-50 hover:text-emerald-800' }}">Beranda</a>
        <button type="button" onclick="openTrackModal(); toggleMobileMenu();" class="w-full text-left px-3.5 py-2.5 rounded-xl text-sm font-semibold text-slate-700 hover:bg-emerald-50 hover:text-emerald-800 transition">Lacak Layanan</button>
        <a href="{{ route('ptsp.panduan') }}" class="block w-full text-left px-3.5 py-2.5 rounded-xl text-sm font-semibold transition {{ $isPanduan ? 'text-emerald-800 bg-emerald-50' : 'text-slate-700 hover:bg-emerald-50 hover:text-emerald-800' }}">Panduan</a>
    </nav>
@else
    <nav aria-label="Navigasi Utama" class="hidden md:flex items-center gap-1 lg:gap-2">
        <a href="{{ route('ptsp.beranda') }}" class="px-3.5 py-2 rounded-xl text-sm font-semibold transition {{ $isBeranda ? 'text-emerald-800 bg-emerald-50' : 'text-slate-600 hover:text-emerald-800 hover:bg-slate-100' }}">Beranda</a>
        <button type="button" onclick="openTrackModal()" class="px-3.5 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:text-emerald-800 hover:bg-slate-100 transition">Lacak Layanan</button>
        <a href="{{ route('ptsp.panduan') }}" class="px-3.5 py-2 rounded-xl text-sm font-semibold transition {{ $isPanduan ? 'text-emerald-800 bg-emerald-50' : 'text-slate-600 hover:text-emerald-800 hover:bg-slate-100' }}">Panduan</a>
    </nav>
@endif
FILE_CONTENT;

$files['resources/views/layouts/partials/footer.blade.php'] = <<<'FILE_CONTENT'
@php
    $logoUrl = file_exists(public_path('images/logo-kemenag.webp'))
        ? asset('images/logo-kemenag.webp')
        : (file_exists(public_path('images/logo-kemenag.png'))
            ? asset('images/logo-kemenag.png')
            : asset('images/logo-kemenag.svg'));
@endphp
<footer id="mainFooter" class="bg-slate-900 text-slate-300 border-t border-slate-800 mt-auto">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs">
        <div class="flex items-center gap-3 text-center sm:text-left">
            <img src="{{ $logoUrl }}" alt="Logo Kemenag" class="w-9 h-9 object-contain shrink-0 hidden sm:block" />
            <div>
                <p class="font-bold text-white">PTSP Kantor Kementerian Agama Kabupaten Nganjuk</p>
                <p class="text-slate-400 mt-0.5">Jalan Dermojoyo 22, Payaman, Kec. Nganjuk, Kabupaten Nganjuk, Jawa Timur • WA: 0821-3233-9933</p>
                <p class="text-slate-500 mt-0.5">&copy; {{ date('Y') }} Kementerian Agama RI — Layanan Transparan, Akuntabel, &amp; Tanpa Biaya.</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center justify-center gap-4 font-semibold">
            <a href="{{ route('ptsp.beranda') }}" class="hover:text-white transition">Beranda</a>
            <button type="button" onclick="openTrackModal()" class="hover:text-white transition">Lacak Layanan</button>
            <a href="{{ route('ptsp.panduan') }}" class="hover:text-white transition">Panduan</a>
            <a href="{{ url('/admin') }}" class="text-amber-400 hover:text-amber-300 transition">Panel Admin</a>
        </div>
    </div>
</footer>
FILE_CONTENT;

$files['resources/views/layouts/partials/modal-lacak.blade.php'] = <<<'FILE_CONTENT'
<div id="trackModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="trackModalTitle">
    <div class="bg-white rounded-3xl max-w-lg w-full max-h-[90vh] overflow-y-auto shadow-2xl border border-slate-200 p-5 sm:p-6 my-auto">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
            <div>
                <h2 id="trackModalTitle" class="text-base font-extrabold text-slate-900">Lacak Status Layanan</h2>
                <p class="text-[11px] text-slate-500">Masukkan No. Tiket &amp; No. WhatsApp untuk cek progres.</p>
            </div>
            <button type="button" onclick="closeTrackModal()" aria-label="Tutup Modal Lacak" class="p-2 rounded-xl text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition">✕</button>
        </div>

        <form onsubmit="performTracking(event)" class="mt-4 space-y-2.5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <div>
                    <label for="trackTicketInput" class="block text-[11px] font-bold text-slate-700 mb-1">Nomor Tiket</label>
                    <input id="trackTicketInput" type="text" required placeholder="cth: PTSP-NGJ-2026-4821" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs font-semibold uppercase focus:ring-2 focus:ring-emerald-500 outline-none" />
                </div>
                <div>
                    <label for="trackWaInput" class="block text-[11px] font-bold text-slate-700 mb-1">No. WhatsApp</label>
                    <input id="trackWaInput" type="tel" required placeholder="cth: 081234567890" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-emerald-500 outline-none" />
                </div>
            </div>
            <button id="trackSubmitBtn" type="submit" class="w-full py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold shadow-sm transition disabled:opacity-60">
                Cek Status Layanan
            </button>
            <div class="flex flex-wrap items-center gap-1.5 pt-0.5 text-[11px]">
                <span class="text-slate-400 font-semibold">Demo cepat:</span>
                <button type="button" onclick="fillDemoTrack('PTSP-NGJ-2026-4821','081234567890')" class="px-2 py-0.5 rounded-md bg-indigo-50 hover:bg-indigo-100 text-indigo-700 font-bold transition">Proses</button>
                <button type="button" onclick="fillDemoTrack('PTSP-NGJ-2026-4780','081355667788')" class="px-2 py-0.5 rounded-md bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold transition">Perbaikan</button>
                <button type="button" onclick="fillDemoTrack('PTSP-NGJ-2026-4799','085611223344')" class="px-2 py-0.5 rounded-md bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold transition">Selesai</button>
            </div>
        </form>

        <div id="trackError" class="hidden mt-3 p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700"></div>

        <div id="trackResult" class="hidden mt-4 p-4 rounded-2xl bg-slate-50 border border-slate-200/90 space-y-3 text-xs">
            <div class="flex flex-wrap items-start justify-between gap-2 pb-2.5 border-b border-slate-200/80">
                <div class="min-w-0">
                    <strong id="trackResultTicket" class="block text-sm font-extrabold text-emerald-900">-</strong>
                    <span id="trackResultLayanan" class="block text-xs font-semibold text-slate-700 mt-0.5">-</span>
                    <span class="block text-[11px] text-slate-500 mt-0.5">
                        Pemohon: <strong id="trackResultPemohon" class="text-slate-700">-</strong> • Diperbarui: <span id="trackResultUpdated" class="font-semibold text-emerald-700">-</span>
                    </span>
                </div>
                <span id="trackResultStatus" class="px-2.5 py-0.5 rounded-full border text-[11px] font-bold shrink-0">-</span>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/80 p-3.5">
                <div id="trackSimpleStepper" class="grid grid-cols-4 gap-1"></div>
            </div>

            <div id="trackResultCatatanWrap" class="hidden px-3 py-2.5 rounded-xl bg-amber-50/80 border border-amber-200/80 text-[11px] text-amber-950">
                <span class="font-bold">Catatan:</span> <span id="trackResultCatatan"></span>
            </div>

            <div id="trackDokHasilBox" class="hidden p-3 rounded-xl bg-emerald-50 border border-emerald-200 flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <span class="block text-[10px] font-extrabold uppercase tracking-wider text-emerald-700">Dokumen Hasil Layanan</span>
                    <span id="trackDokHasilName" class="block font-bold text-emerald-950 truncate">-</span>
                </div>
                <a id="trackDokHasilLink" href="#" target="_blank" class="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white font-bold shrink-0 transition">Unduh</a>
            </div>

            <div id="trackPerbaikanBox" class="hidden p-3.5 rounded-xl bg-rose-50 border border-rose-200 space-y-2.5">
                <span class="block font-extrabold text-rose-800">Berkas Perlu Diunggah Ulang:</span>
                <ul id="trackPerbaikanList" class="space-y-1 text-[11px] text-rose-900"></ul>
                <div class="flex items-center gap-2 pt-0.5">
                    <a id="trackPerbaikanLink" href="#" class="flex-1 text-center py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold transition">Perbaiki Berkas →</a>
                    <button type="button" onclick="copyTrackPerbaikanLink()" class="px-3 py-2 rounded-xl bg-white hover:bg-rose-100 border border-rose-200 text-rose-800 font-bold transition shrink-0">Salin Link</button>
                </div>
            </div>

            <div class="flex items-center justify-between gap-2 pt-1 border-t border-slate-200/80">
                <span class="text-[11px] font-semibold text-slate-600">Butuh bukti pendaftaran resmi?</span>
                <a id="trackReceiptLink" href="#" target="_blank" class="px-3 py-1.5 rounded-lg bg-white hover:bg-emerald-50 border border-emerald-200 text-emerald-800 text-[11px] font-bold transition">Unduh Tanda Terima</a>
            </div>

            <details class="group pt-1 border-t border-slate-200/80">
                <summary class="flex items-center justify-between cursor-pointer list-none text-[11px] font-bold text-slate-600 hover:text-emerald-800 select-none">
                    <span id="trackHistorySummary">Lihat Riwayat &amp; Timestamp</span>
                    <span class="transition-transform group-open:rotate-180 text-slate-400">▾</span>
                </summary>
                <ul id="trackHistoryList" class="mt-2.5 space-y-2 border-l-2 border-emerald-200 ml-1.5 pl-3.5"></ul>
            </details>
        </div>

        <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
            <span>Belum punya tiket?</span>
            <a href="{{ route('ptsp.ajukan') }}" class="font-bold text-emerald-700 hover:underline">Ajukan Permohonan →</a>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function openTrackModal(prefillTicket = '', prefillWa = '') {
        document.getElementById('trackError')?.classList.add('hidden');
        document.getElementById('trackResult')?.classList.add('hidden');
        document.getElementById('trackModal')?.classList.remove('hidden');
        document.getElementById('trackTicketInput').value = prefillTicket || '';
        document.getElementById('trackWaInput').value = prefillWa || '';
        if (prefillTicket && prefillWa) performTracking();
    }
    function closeTrackModal() { document.getElementById('trackModal')?.classList.add('hidden'); }
    function fillDemoTrack(ticket, wa) {
        document.getElementById('trackTicketInput').value = ticket;
        document.getElementById('trackWaInput').value = wa;
        performTracking();
    }
    function copyTrackPerbaikanLink() {
        const href = document.getElementById('trackPerbaikanLink')?.href || '';
        if (!href || href === '#') return;
        try {
            const ta = document.createElement('textarea');
            ta.value = href; ta.style.position = 'fixed'; ta.style.opacity = '0';
            document.body.appendChild(ta); ta.select(); document.execCommand('copy'); document.body.removeChild(ta);
            showToast('Tautan Form Perbaikan berhasil disalin.');
        } catch (e) {}
    }
    function escTrack(str) {
        return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    async function performTracking(event) {
        if (event && event.preventDefault) event.preventDefault();
        const errBox = document.getElementById('trackError');
        const resBox = document.getElementById('trackResult');
        const btn = document.getElementById('trackSubmitBtn');
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        errBox.classList.add('hidden');
        resBox.classList.add('hidden');
        btn.disabled = true;
        btn.textContent = 'Memeriksa status...';

        try {
            const resp = await fetch(@json(route('ptsp.lacak')), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({
                    no_tiket: document.getElementById('trackTicketInput').value.trim().toUpperCase(),
                    no_wa: document.getElementById('trackWaInput').value.trim()
                })
            });
            const json = await resp.json();
            if (!resp.ok || !json.success) {
                errBox.textContent = json.message || 'Data permohonan tidak ditemukan.';
                errBox.classList.remove('hidden');
                return;
            }
            const d = json.data;
            document.getElementById('trackResultTicket').textContent = d.no_tiket;
            document.getElementById('trackResultLayanan').textContent = d.layanan;
            document.getElementById('trackResultPemohon').textContent = d.nama_lengkap;
            document.getElementById('trackResultUpdated').textContent = d.diperbarui;

            const badge = document.getElementById('trackResultStatus');
            badge.textContent = d.status;
            badge.className = 'px-2.5 py-0.5 rounded-full border text-[11px] font-bold shrink-0 ' + (
                d.status_raw === 'Sudah Ditindaklanjuti' ? 'bg-emerald-100 text-emerald-800 border-emerald-200' :
                d.status_raw === 'Perbaikan' ? 'bg-rose-100 text-rose-800 border-rose-200' :
                d.status_raw === 'Dalam Proses (Seksi)' ? 'bg-indigo-100 text-indigo-800 border-indigo-200' :
                d.status_raw === 'Diterima (PTSP)' ? 'bg-sky-100 text-sky-800 border-sky-200' :
                'bg-amber-100 text-amber-800 border-amber-200'
            );

            const isRev = d.status_raw === 'Perbaikan';
            const stepNum = d.status_raw === 'Sudah Ditindaklanjuti' ? 4 : d.status_raw === 'Dalam Proses (Seksi)' ? 3 : (d.status_raw === 'Diterima (PTSP)' || isRev) ? 2 : 1;
            const steps = [
                { n: 1, l: 'Diajukan' },
                { n: 2, l: isRev ? 'Perbaikan' : 'Diterima' },
                { n: 3, l: 'Proses Seksi' },
                { n: 4, l: 'Selesai' }
            ];
            document.getElementById('trackSimpleStepper').innerHTML = steps.map(s => {
                const done = (!isRev && s.n < stepNum) || (d.status_raw === 'Sudah Ditindaklanjuti' && s.n === 4);
                const cur = s.n === stepNum;
                const cls = (isRev && s.n === 2) ? 'bg-rose-600 text-white border-rose-600 ring-4 ring-rose-100' : done ? 'bg-emerald-600 text-white border-emerald-600' : cur ? 'bg-emerald-700 text-white border-emerald-700 ring-4 ring-emerald-100' : 'bg-slate-100 text-slate-400 border-slate-200';
                const lblCls = (isRev && s.n === 2) ? 'text-rose-700 font-extrabold' : done ? 'text-emerald-800 font-bold' : cur ? 'text-emerald-900 font-extrabold' : 'text-slate-400';
                return `<div class="flex flex-col items-center text-center px-1"><span class="w-7 h-7 rounded-full border text-[11px] font-extrabold flex items-center justify-center ${cls}">${done ? '✓' : (isRev && s.n === 2 ? '!' : s.n)}</span><span class="mt-1.5 text-[10px] leading-tight ${lblCls}">${s.l}</span></div>`;
            }).join('');

            const catWrap = document.getElementById('trackResultCatatanWrap');
            if (d.catatan_petugas) {
                document.getElementById('trackResultCatatan').textContent = d.catatan_petugas;
                catWrap.classList.remove('hidden');
            } else {
                catWrap.classList.add('hidden');
            }

            const hasilBox = document.getElementById('trackDokHasilBox');
            if (d.dokumen_hasil_url) {
                document.getElementById('trackDokHasilName').textContent = d.dokumen_hasil_nama || 'Dokumen Hasil';
                document.getElementById('trackDokHasilLink').href = d.dokumen_hasil_url;
                hasilBox.classList.remove('hidden');
            } else {
                hasilBox.classList.add('hidden');
            }

            const revBox = document.getElementById('trackPerbaikanBox');
            if (d.perbaikan_url) {
                document.getElementById('trackPerbaikanLink').href = d.perbaikan_url;
                document.getElementById('trackPerbaikanList').innerHTML = (d.berkas_perbaikan || []).map(b => `<li class="flex items-start gap-1.5"><span class="text-rose-600 font-bold">•</span><span><strong>${escTrack(b.label)}</strong>${b.note ? ' — ' + escTrack(b.note) : ''}</span></li>`).join('');
                revBox.classList.remove('hidden');
            } else {
                revBox.classList.add('hidden');
            }

            document.getElementById('trackReceiptLink').href = d.tanda_terima_url || '#';
            const logs = d.riwayat || [];
            document.getElementById('trackHistorySummary').textContent = `Lihat Riwayat & Timestamp (${logs.length} aktivitas)`;
            document.getElementById('trackHistoryList').innerHTML = logs.map(r => `
                <li class="relative">
                    <span class="w-2 h-2 rounded-full bg-emerald-600 absolute -left-[19px] top-1.5"></span>
                    <div class="flex flex-wrap justify-between gap-2"><strong class="text-slate-800 text-[11px]">${escTrack(r.status)}</strong><span class="text-[10px] font-semibold text-emerald-700">🕒 ${escTrack(r.waktu)}</span></div>
                    ${r.keterangan ? `<p class="text-[11px] text-slate-600 mt-0.5">${escTrack(r.keterangan)}</p>` : ''}
                </li>
            `).join('');

            resBox.classList.remove('hidden');
        } catch (e) {
            errBox.textContent = 'Terjadi gangguan koneksi saat melacak status.';
            errBox.classList.remove('hidden');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Cek Status Layanan';
        }
    }

    window.addEventListener('DOMContentLoaded', () => {
        const lacak = new URLSearchParams(window.location.search).get('lacak');
        if (lacak) openTrackModal(lacak, '');
    });
</script>
@endpush
FILE_CONTENT;

$files['resources/views/layouts/partials/a11y-widget.blade.php'] = <<<'FILE_CONTENT'
<div class="fixed bottom-4 right-4 z-40">
    <div id="a11yPanel" class="hidden mb-2 w-56 bg-white rounded-2xl shadow-xl border border-slate-200 p-3.5 space-y-2.5 text-xs">
        <span class="block font-extrabold text-slate-900">Aksesibilitas Tampilan</span>
        <div class="flex items-center justify-between gap-1">
            <span class="text-slate-600">Ukuran Teks</span>
            <div class="flex gap-1">
                <button type="button" onclick="setFontScale('normal')" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 font-bold">A</button>
                <button type="button" onclick="setFontScale('lg')" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 font-bold">A+</button>
                <button type="button" onclick="setFontScale('xl')" class="px-2 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 font-bold">A++</button>
            </div>
        </div>
        <button type="button" onclick="toggleHighContrast()" class="w-full py-2 rounded-xl border border-slate-300 font-bold text-slate-700 hover:bg-slate-50 transition">Toggle Kontras Tinggi</button>
    </div>
    <button type="button" onclick="document.getElementById('a11yPanel')?.classList.toggle('hidden')" aria-label="Pengaturan Aksesibilitas" title="Pengaturan Aksesibilitas" class="w-11 h-11 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white shadow-lg flex items-center justify-center ml-auto transition">
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5a2 2 0 110 4 2 2 0 010-4zM6 9.5h12m-6 0v9m0-5l-3.5 5m3.5-5l3.5 5" /></svg>
    </button>
</div>
@push('scripts')
<script>
    function setFontScale(scale) {
        const root = document.documentElement;
        root.classList.remove('font-lg', 'font-xl');
        if (scale === 'lg') root.classList.add('font-lg');
        if (scale === 'xl') root.classList.add('font-xl');
        try { localStorage.setItem('ptsp_font_scale', scale); } catch (e) {}
    }
    function toggleHighContrast() {
        const active = document.documentElement.classList.toggle('mode-high-contrast');
        try { localStorage.setItem('ptsp_high_contrast', active ? '1' : '0'); } catch (e) {}
    }
    window.addEventListener('DOMContentLoaded', () => {
        try {
            const savedScale = localStorage.getItem('ptsp_font_scale');
            if (savedScale) setFontScale(savedScale);
            if (localStorage.getItem('ptsp_high_contrast') === '1') {
                document.documentElement.classList.add('mode-high-contrast');
            }
        } catch (e) {}
    });
</script>
@endpush
FILE_CONTENT;

// ----------------------------------------------------------------------------
// 2.7 HALAMAN PUBLIK BLADE (BERANDA, AJUKAN, PERBAIKAN, TANDA TERIMA, PANDUAN)
// ----------------------------------------------------------------------------
$files['resources/views/ptsp/beranda.blade.php'] = <<<'FILE_CONTENT'
@extends('layouts.ptsp')
@section('title', 'Beranda — PTSP Kemenag Kabupaten Nganjuk')

@php
    $kategoriList = [
        'SEKJEN'          => ['label' => 'SEKJEN', 'subtitle' => 'Subbag Tata Usaha & Kepegawaian', 'badge' => 'bg-slate-100 text-slate-700 border-slate-200'],
        'BIMAS_ISLAM'     => ['label' => 'BIMAS ISLAM', 'subtitle' => 'Bimbingan Masyarakat Islam & KUA', 'badge' => 'bg-emerald-100 text-emerald-800 border-emerald-200'],
        'PENDMA'          => ['label' => 'PENDMA', 'subtitle' => 'Pendidikan Madrasah (MI/MTs/MA)', 'badge' => 'bg-sky-100 text-sky-800 border-sky-200'],
        'PAIS'            => ['label' => 'PAIS', 'subtitle' => 'Pendidikan Agama Islam Sekolah Umum', 'badge' => 'bg-amber-100 text-amber-800 border-amber-200'],
        'PD_PONTREN'      => ['label' => 'PD PONTREN', 'subtitle' => 'Pendidikan Diniyah & Pondok Pesantren', 'badge' => 'bg-violet-100 text-violet-800 border-violet-200'],
        'LAYANAN_KRISTEN' => ['label' => 'LAYANAN KRISTEN', 'subtitle' => 'Penyelenggara Bimas Kristen', 'badge' => 'bg-rose-100 text-rose-800 border-rose-200'],
        'LAYANAN_KATOLIK' => ['label' => 'LAYANAN KATOLIK', 'subtitle' => 'Penyelenggara Bimas Katolik', 'badge' => 'bg-pink-100 text-pink-800 border-pink-200'],
    ];
@endphp

@section('content')
    <section class="relative overflow-hidden bg-gradient-to-br from-emerald-900 via-emerald-800 to-teal-900 text-white">
        <div class="absolute inset-0 opacity-10 pointer-events-none" style="background-image: radial-gradient(#ffffff 1px, transparent 1px); background-size: 24px 24px;"></div>
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-14 sm:py-20 relative">
            <div class="grid lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-7 space-y-5">
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/10 border border-white/20 text-xs font-semibold text-emerald-100">
                        <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                        Kantor Kementerian Agama Kabupaten Nganjuk
                    </div>
                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-tight">
                        Pelayanan Terpadu Satu Pintu <span class="text-amber-400">Cepat, Transparan &amp; Digital</span>
                    </h1>
                    <p class="text-sm sm:text-base text-emerald-100/90 leading-relaxed max-w-2xl">
                        Ajukan berbagai layanan administrasi keagamaan dan pendidikan madrasah dari mana saja, unduh Tanda Terima Pendaftaran resmi, pantau progres posisi berkas beserta timestamp secara real-time, dan unduh dokumen tindak lanjut langsung secara daring.
                    </p>
                    <div class="flex flex-wrap items-center gap-3 pt-2">
                        <a href="{{ route('ptsp.ajukan') }}" class="px-6 py-3.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-extrabold text-sm shadow-lg shadow-black/20 transition flex items-center gap-2">
                            <span>Ajukan Permohonan</span>
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </a>
                        <button type="button" onclick="openTrackModal()" class="px-6 py-3.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/25 text-white font-bold text-sm transition flex items-center gap-2">
                            <svg class="w-4 h-4 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                            </svg>
                            <span>Lacak Status Layanan</span>
                        </button>
                    </div>
                </div>

                <div class="lg:col-span-5">
                    <div class="bg-white/10 backdrop-blur-md border border-white/20 rounded-3xl p-6 space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-sm font-bold text-emerald-100 uppercase tracking-wider">Ringkasan Layanan PTSP</h2>
                            <span class="px-2.5 py-1 rounded-full bg-emerald-500/30 border border-emerald-300/30 text-[11px] font-bold text-emerald-100">Aktif 24/7</span>
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            <div class="p-4 rounded-2xl bg-white/10 border border-white/15">
                                <span class="block text-2xl font-extrabold text-amber-400">{{ $totalKategori }}</span>
                                <span class="block text-xs text-emerald-100 mt-0.5">Seksi / Penyelenggara</span>
                            </div>
                            <div class="p-4 rounded-2xl bg-white/10 border border-white/15">
                                <span class="block text-2xl font-extrabold text-white">{{ $totalLayanan }}</span>
                                <span class="block text-xs text-emerald-100 mt-0.5">Jenis Layanan Aktif</span>
                            </div>
                            <div class="p-4 rounded-2xl bg-white/10 border border-white/15">
                                <span class="block text-2xl font-extrabold text-white">Rp 0</span>
                                <span class="block text-xs text-emerald-100 mt-0.5">Tanpa Biaya / Gratis</span>
                            </div>
                            <div class="p-4 rounded-2xl bg-white/10 border border-white/15">
                                <span class="block text-2xl font-extrabold text-amber-400">Real-Time</span>
                                <span class="block text-xs text-emerald-100 mt-0.5">Pelacakan &amp; Tanda Terima</span>
                            </div>
                        </div>
                        <div class="pt-1 text-xs text-emerald-100/85 flex items-center gap-2">
                            <span>Coba demo lacak tiket: <button type="button" onclick="openTrackModal('PTSP-NGJ-2026-4821','081234567890')" class="underline font-bold text-amber-300 hover:text-white">PTSP-NGJ-2026-4821</button></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-16 space-y-8">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <span class="text-xs font-extrabold uppercase tracking-wider text-emerald-700">Unit Kerja &amp; Seksi</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">7 Kategori Layanan Tersedia</h2>
                <p class="text-sm text-slate-500 mt-1">Pilih unit seksi di bawah ini untuk langsung menuju formulir pengajuan layanan.</p>
            </div>
            <a href="{{ route('ptsp.panduan') }}" class="text-sm font-bold text-emerald-700 hover:text-emerald-900 flex items-center gap-1 transition">Lihat Panduan &amp; Alur Status →</a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach ($kategoriList as $kode => $meta)
                <div class="bg-white rounded-2xl border border-slate-200/90 p-5 hover:border-emerald-400 hover:shadow-md transition flex flex-col justify-between gap-4">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-1 rounded-lg border text-[11px] font-extrabold {{ $meta['badge'] }}">{{ $meta['label'] }}</span>
                            <span class="text-xs font-bold text-slate-500">{{ $kategoriCounts[$kode] ?? 0 }} Layanan</span>
                        </div>
                        <h3 class="text-sm font-extrabold text-slate-900">{{ $meta['subtitle'] }}</h3>
                    </div>
                    <a href="{{ route('ptsp.ajukan', ['kategori' => $kode]) }}" class="block w-full text-center py-2.5 rounded-xl bg-emerald-50 hover:bg-emerald-700 text-emerald-800 hover:text-white text-xs font-bold transition">
                        Ajukan Layanan {{ $meta['label'] }} →
                    </a>
                </div>
            @endforeach
        </div>
    </section>
@endsection
FILE_CONTENT;

$files['resources/views/ptsp/ajukan.blade.php'] = <<<'FILE_CONTENT'
@extends('layouts.ptsp')
@section('title', 'Ajukan Permohonan Layanan — PTSP Kemenag Kabupaten Nganjuk')

@php
    $kategoriOptions  = \App\Models\Layanan::KATEGORI_OPTIONS;
    $selectedKategori = strtoupper((string) request('kategori', ''));
    if (! array_key_exists($selectedKategori, $kategoriOptions)) $selectedKategori = '';
@endphp

@section('content')
    <div class="max-w-5xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold mb-2">Formulir Online PTSP</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Ajukan Permohonan Layanan</h1>
                <p class="text-sm text-slate-500 mt-1">Pilih jenis layanan, lengkapi data surat, dan unggah dokumen persyaratan.</p>
            </div>
            <a href="{{ route('ptsp.beranda') }}" class="self-start px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-600 transition">← Kembali ke Beranda</a>
        </div>

        <form id="permohonanForm" onsubmit="submitPermohonanForm(event)" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-5 sm:p-7 space-y-5">
                <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                    <span class="w-8 h-8 rounded-xl bg-emerald-700 text-white font-extrabold text-sm flex items-center justify-center shrink-0">1</span>
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">Pilih Kategori Seksi &amp; Jenis Layanan</h2>
                        <p class="text-xs text-slate-500">Persyaratan dan daftar dokumen wajib akan tampil otomatis sesuai layanan terpilih.</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="kategoriSeksi" class="block text-xs font-bold text-slate-700 mb-1.5">Kategori Seksi / Penyelenggara <span class="text-rose-600">*</span></label>
                        <select id="kategoriSeksi" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                            <option value="">-- Pilih Kategori Seksi --</option>
                            @foreach ($kategoriOptions as $kode => $label)
                                <option value="{{ $kode }}" @selected($selectedKategori === $kode)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="jenisLayanan" class="block text-xs font-bold text-slate-700 mb-1.5">Jenis Layanan <span class="text-rose-600">*</span></label>
                        <select id="jenisLayanan" name="layanan_id" required disabled class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-slate-50 text-sm focus:ring-2 focus:ring-emerald-500 outline-none disabled:opacity-60">
                            <option value="">-- Pilih kategori terlebih dahulu --</option>
                        </select>
                    </div>
                </div>
                <div id="serviceInfoBox" class="hidden rounded-2xl bg-emerald-50/70 border border-emerald-200 p-4 sm:p-5 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-emerald-200/70">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Detail Layanan Terpilih</span>
                            <h3 id="serviceInfoTitle" class="text-base font-extrabold text-slate-900 mt-0.5">-</h3>
                        </div>
                        <div class="flex flex-wrap gap-2 text-xs">
                            <span id="serviceInfoSla" class="px-3 py-1 rounded-full bg-white border border-emerald-200 font-bold text-emerald-800">SLA: -</span>
                            <span id="serviceInfoBiaya" class="px-3 py-1 rounded-full bg-amber-50 border border-amber-200 font-bold text-amber-800">Gratis</span>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                        <div class="bg-white/90 rounded-xl p-4 border border-emerald-200/70"><h4 class="font-extrabold text-emerald-900 mb-2">Persyaratan Layanan</h4><ul id="serviceInfoSyarat" class="list-disc pl-4 space-y-1 text-slate-700"></ul></div>
                        <div class="bg-white/90 rounded-xl p-4 border border-emerald-200/70"><h4 class="font-extrabold text-emerald-900 mb-2">Alur Pelayanan (SOP)</h4><ol id="serviceInfoAlur" class="list-decimal pl-4 space-y-1 text-slate-700"></ol></div>
                    </div>
                </div>
            </section>

            <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-5 sm:p-7 space-y-5">
                <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                    <span class="w-8 h-8 rounded-xl bg-emerald-700 text-white font-extrabold text-sm flex items-center justify-center shrink-0">2</span>
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">Identitas Pemohon &amp; Data Surat</h2>
                        <p class="text-xs text-slate-500">Nomor WhatsApp digunakan untuk verifikasi pelacakan tiket dan komunikasi perbaikan berkas.</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div><label class="block text-xs font-bold text-slate-700 mb-1.5">Nama Lengkap Pemohon <span class="text-rose-600">*</span></label><input name="nama_lengkap" type="text" required placeholder="Contoh: Ahmad Fauzi, S.Pd" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 outline-none" /></div>
                    <div><label class="block text-xs font-bold text-slate-700 mb-1.5">No. WhatsApp Aktif <span class="text-rose-600">*</span></label><input name="no_wa" type="tel" required placeholder="Contoh: 081234567890" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 outline-none" /></div>
                    <div><label class="block text-xs font-bold text-slate-700 mb-1.5">Nomor Surat (Opsional)</label><input name="no_surat" type="text" placeholder="Contoh: 045/MTsN-1/XII/2026" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 outline-none" /></div>
                    <div><label class="block text-xs font-bold text-slate-700 mb-1.5">Tanggal Surat (Opsional)</label><input name="tanggal_surat" type="date" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 outline-none" /></div>
                    <div><label class="block text-xs font-bold text-slate-700 mb-1.5">Asal Instansi / Lembaga</label><input name="asal_instansi" type="text" placeholder="Contoh: MTsN 1 Nganjuk / Perorangan" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 outline-none" /></div>
                    <div><label class="block text-xs font-bold text-slate-700 mb-1.5">Tujuan / Atas Nama</label><input name="tujuan_atas_nama" type="text" placeholder="Contoh: Kepala Kantor Kemenag Kab. Nganjuk" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 outline-none" /></div>
                    <div class="sm:col-span-2"><label class="block text-xs font-bold text-slate-700 mb-1.5">Perihal / Uraian Permohonan <span class="text-rose-600">*</span></label><textarea name="perihal" rows="3" required placeholder="Tuliskan maksud dan keterangan singkat permohonan Anda..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:ring-2 focus:ring-emerald-500 outline-none"></textarea></div>
                </div>
            </section>

            <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-5 sm:p-7 space-y-5">
                <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                    <span class="w-8 h-8 rounded-xl bg-emerald-700 text-white font-extrabold text-sm flex items-center justify-center shrink-0">3</span>
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">Unggah Dokumen Persyaratan</h2>
                        <p class="text-xs text-slate-500">Format PDF, JPG, atau PNG (maksimal 5 MB per berkas). Anda dapat melakukan pratinjau berkas sebelum mengirim.</p>
                    </div>
                </div>
                <div id="dokumenUploadList" class="space-y-3">
                    <div class="p-4 rounded-xl bg-slate-50 border border-dashed border-slate-300 text-xs text-slate-500 text-center">Silakan pilih <strong>Kategori Seksi</strong> dan <strong>Jenis Layanan</strong> terlebih dahulu untuk menampilkan kolom unggah dokumen.</div>
                </div>
                <div id="formErrorBox" class="hidden p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700"></div>
                <div class="pt-2 flex flex-col sm:flex-row items-center justify-end gap-3">
                    <button type="button" onclick="resetPermohonanForm()" class="w-full sm:w-auto px-5 py-3 rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50 text-sm font-bold transition">Reset Formulir</button>
                    <button id="submitPermohonanBtn" type="submit" class="w-full sm:w-auto px-7 py-3 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-extrabold shadow-sm transition disabled:opacity-60">Kirim Permohonan Sekarang</button>
                </div>
            </section>
        </form>
    </div>

    <div id="successModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 text-center space-y-4 shadow-2xl border border-slate-200">
            <div class="w-14 h-14 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center mx-auto text-2xl font-extrabold">✓</div>
            <div>
                <h2 class="text-lg font-extrabold text-slate-900">Permohonan Berhasil Dikirim!</h2>
                <p class="text-xs text-slate-500 mt-1">Simpan nomor tiket atau unduh Tanda Terima Pendaftaran resmi di bawah ini.</p>
            </div>
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 space-y-1">
                <span class="block text-[11px] font-bold text-emerald-700">NOMOR TIKET / AGENDA</span>
                <strong id="successTicketCode" class="block text-xl font-extrabold text-emerald-950 tracking-wide">-</strong>
                <span id="successServiceMeta" class="block text-[11px] text-emerald-800"></span>
            </div>
            <a id="successTandaTerimaLink" href="#" target="_blank" class="w-full py-3 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold shadow-sm transition flex items-center justify-center gap-2">
                <span>Download Tanda Terima Pendaftaran (PDF)</span>
            </a>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" onclick="copySuccessTicket()" class="py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50 transition"><span id="copyTicketBtnText">Salin Tiket</span></button>
                <button type="button" onclick="trackFromSuccessModal()" class="py-2.5 rounded-xl border border-emerald-300 bg-white hover:bg-emerald-50 text-emerald-800 text-xs font-extrabold transition">Lacak Sekarang</button>
            </div>
            <button type="button" onclick="document.getElementById('successModal').classList.add('hidden')" class="text-xs font-semibold text-slate-500 hover:text-slate-800">Tutup</button>
        </div>
    </div>

    <div id="filePreviewModal" class="hidden fixed inset-0 z-[60] bg-slate-900/75 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-3xl w-full max-h-[90vh] flex flex-col overflow-hidden shadow-2xl border border-slate-200">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between gap-3">
                <div class="min-w-0">
                    <h3 id="previewModalTitle" class="text-sm font-extrabold text-slate-900 truncate">Pratinjau Berkas</h3>
                    <p id="previewModalFilename" class="text-[11px] text-slate-500 truncate">-</p>
                </div>
                <button type="button" onclick="document.getElementById('filePreviewModal').classList.add('hidden')" class="p-2 rounded-xl text-slate-500 hover:bg-slate-100">✕</button>
            </div>
            <div id="previewModalBody" class="p-5 bg-slate-100 flex-1 overflow-y-auto flex items-center justify-center min-h-[340px]"></div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    const LAYANAN_BY_KATEGORI = @json($layananByKategori);
    let uploadedPreviewFiles = {};
    let lastSubmittedTicket = null;
    let lastSubmittedWa = null;

    function escHtml(s){ return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }

    function populateJenisLayanan(katKey) {
        const sel = document.getElementById('jenisLayanan');
        const items = LAYANAN_BY_KATEGORI[katKey] || [];
        uploadedPreviewFiles = {};
        document.getElementById('serviceInfoBox').classList.add('hidden');
        if (!items.length) {
            sel.disabled = true;
            sel.innerHTML = '<option value="">-- Pilih kategori terlebih dahulu --</option>';
            document.getElementById('dokumenUploadList').innerHTML = '<div class="p-4 rounded-xl bg-slate-50 border border-dashed border-slate-300 text-xs text-slate-500 text-center">Silakan pilih <strong>Kategori Seksi</strong> dan <strong>Jenis Layanan</strong> terlebih dahulu.</div>';
            return;
        }
        sel.disabled = false;
        sel.classList.remove('bg-slate-50');
        sel.classList.add('bg-white');
        sel.innerHTML = '<option value="">-- Pilih Jenis Layanan --</option>' + items.map(s => `<option value="${s.id}">${escHtml(s.nama)}</option>`).join('');
    }

    function onJenisLayananSelected(id) {
        const kat = document.getElementById('kategoriSeksi').value;
        const svc = (LAYANAN_BY_KATEGORI[kat] || []).find(s => String(s.id) === String(id));
        uploadedPreviewFiles = {};
        if (!svc) { document.getElementById('serviceInfoBox').classList.add('hidden'); return; }
        document.getElementById('serviceInfoBox').classList.remove('hidden');
        document.getElementById('serviceInfoTitle').textContent = svc.nama;
        document.getElementById('serviceInfoSla').textContent = 'SLA: ' + (svc.estimasi_sla || '3 Hari Kerja');
        document.getElementById('serviceInfoBiaya').textContent = svc.biaya || 'Tanpa Biaya / Gratis';
        document.getElementById('serviceInfoSyarat').innerHTML = (svc.syarat || []).map(x => `<li>${escHtml(typeof x === 'string' ? x : x.uraian)}</li>`).join('');
        document.getElementById('serviceInfoAlur').innerHTML = (svc.alur_pelayanan || []).map(x => `<li>${escHtml(typeof x === 'string' ? x : x.tahap)}</li>`).join('');
        const docs = (svc.dokumen_wajib && svc.dokumen_wajib.length) ? svc.dokumen_wajib : [{ nama_dokumen: 'Berkas Persyaratan', format: 'PDF/JPG/PNG' }];
        document.getElementById('dokumenUploadList').innerHTML = docs.map((d, i) => {
            const nama = d.nama_dokumen || d.nama || ('Dokumen ' + (i + 1));
            const fmt = d.format || 'PDF/JPG/PNG';
            return `
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="text-xs font-bold text-slate-800">${i + 1}. ${escHtml(nama)} <span class="text-rose-600">*</span></label>
                        <span class="px-2 py-0.5 rounded-md bg-white border border-slate-200 text-[10px] font-bold text-slate-600">${escHtml(fmt)}</span>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                        <input type="file" name="dokumen[]" required accept="${fmt === 'PDF' ? '.pdf' : '.pdf,.jpg,.jpeg,.png'}" data-doc-label="${escHtml(nama)}" onchange="handleFormFileChange(${i}, this)" class="flex-1 text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-emerald-100 file:text-emerald-800 hover:file:bg-emerald-200 bg-white border border-slate-300 rounded-xl p-1.5" />
                        <button type="button" id="btnPreviewFormFile_${i}" onclick="previewFormFile(${i})" class="hidden px-3 py-2 rounded-xl bg-white border border-emerald-300 text-emerald-800 hover:bg-emerald-50 text-xs font-bold shrink-0 transition">Preview</button>
                    </div>
                </div>
            `;
        }).join('');
    }

    function handleFormFileChange(idx, input) {
        const btn = document.getElementById('btnPreviewFormFile_' + idx);
        const file = input.files && input.files[0];
        if (!file) { delete uploadedPreviewFiles[idx]; btn?.classList.add('hidden'); return; }
        if (file.size > 5 * 1024 * 1024) { showToast('Ukuran maksimal setiap berkas 5 MB.'); input.value = ''; delete uploadedPreviewFiles[idx]; btn?.classList.add('hidden'); return; }
        uploadedPreviewFiles[idx] = { label: input.dataset.docLabel || ('Dokumen ' + (idx + 1)), fileName: file.name, fileType: file.type || '', objectUrl: URL.createObjectURL(file) };
        btn?.classList.remove('hidden');
    }

    function previewFormFile(idx) {
        const doc = uploadedPreviewFiles[idx];
        if (!doc) return;
        document.getElementById('previewModalTitle').textContent = doc.label;
        document.getElementById('previewModalFilename').textContent = doc.fileName;
        const body = document.getElementById('previewModalBody');
        if (doc.fileType.startsWith('image/')) {
            body.innerHTML = `<img src="${doc.objectUrl}" alt="${escHtml(doc.fileName)}" class="max-h-[68vh] w-auto rounded-xl shadow border border-slate-200 bg-white" />`;
        } else if (doc.fileType === 'application/pdf' || /\.pdf$/i.test(doc.fileName)) {
            body.innerHTML = `<iframe src="${doc.objectUrl}" class="w-full h-[65vh] rounded-xl border border-slate-200 bg-white"></iframe>`;
        } else {
            body.innerHTML = `<div class="bg-white p-6 rounded-2xl border border-slate-200 text-xs font-bold">${escHtml(doc.fileName)}</div>`;
        }
        document.getElementById('filePreviewModal').classList.remove('hidden');
    }

    function resetPermohonanForm() {
        document.getElementById('permohonanForm')?.reset();
        document.getElementById('formErrorBox')?.classList.add('hidden');
        populateJenisLayanan('');
    }

    async function submitPermohonanForm(e) {
        e.preventDefault();
        const form = document.getElementById('permohonanForm');
        const err = document.getElementById('formErrorBox');
        const btn = document.getElementById('submitPermohonanBtn');
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        err.classList.add('hidden');
        btn.disabled = true;
        btn.textContent = 'Mengirim Permohonan...';
        try {
            const resp = await fetch(@json(route('ptsp.store')), {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: new FormData(form)
            });
            const json = await resp.json();
            if (!resp.ok || !json.success) {
                const firstErr = json.errors ? Object.values(json.errors).flat()[0] : null;
                err.textContent = firstErr || json.message || 'Gagal mengirim permohonan.';
                err.classList.remove('hidden');
                err.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }
            lastSubmittedTicket = json.data.no_tiket;
            lastSubmittedWa = json.data.no_wa;
            document.getElementById('successTicketCode').textContent = json.data.no_tiket;
            document.getElementById('successServiceMeta').textContent = `${json.data.layanan} • Estimasi SLA: ${json.data.estimasi_sla}`;
            document.getElementById('successTandaTerimaLink').href = json.data.tanda_terima_url;
            document.getElementById('copyTicketBtnText').textContent = 'Salin Tiket';
            document.getElementById('successModal').classList.remove('hidden');
            resetPermohonanForm();
        } catch (ex) {
            err.textContent = 'Gangguan koneksi saat mengirim formulir.';
            err.classList.remove('hidden');
        } finally {
            btn.disabled = false;
            btn.textContent = 'Kirim Permohonan Sekarang';
        }
    }

    function copySuccessTicket() {
        if (!lastSubmittedTicket) return;
        try {
            const ta = document.createElement('textarea');
            ta.value = lastSubmittedTicket; ta.style.position = 'fixed'; ta.style.opacity = '0';
            document.body.appendChild(ta); ta.select(); document.execCommand('copy'); document.body.removeChild(ta);
            document.getElementById('copyTicketBtnText').textContent = 'Tersalin ✓';
            showToast('Nomor tiket berhasil disalin.');
        } catch (e) {}
    }

    function trackFromSuccessModal() {
        document.getElementById('successModal').classList.add('hidden');
        if (lastSubmittedTicket && lastSubmittedWa && typeof openTrackModal === 'function') {
            openTrackModal(lastSubmittedTicket, lastSubmittedWa);
        }
    }

    window.addEventListener('DOMContentLoaded', () => {
        const kat = document.getElementById('kategoriSeksi');
        const lay = document.getElementById('jenisLayanan');
        kat.addEventListener('change', e => populateJenisLayanan(e.target.value));
        lay.addEventListener('change', e => onJenisLayananSelected(e.target.value));
        if (kat.value) populateJenisLayanan(kat.value);
    });
</script>
@endpush
FILE_CONTENT;

$files['resources/views/ptsp/perbaikan.blade.php'] = <<<'FILE_CONTENT'
@extends('layouts.ptsp')
@section('title', 'Form Perbaikan Berkas — ' . $permohonan->no_tiket)

@section('content')
    @php
        $docs = is_array($permohonan->dokumen_paths) ? $permohonan->dokumen_paths : [];
        $hasSpecificFlag = collect($docs)->contains(fn ($d) => ($d['status'] ?? '') === 'revision');
    @endphp
    <div class="max-w-3xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-rose-100 text-rose-800 text-xs font-bold mb-2">Form Perbaikan Permohonan</span>
                <h1 class="text-2xl font-extrabold text-slate-900">Lengkapi / Perbaiki Berkas</h1>
                <p class="text-xs text-slate-500 mt-1">Unggah berkas revisi pada tiket yang sama tanpa perlu mengajukan tiket baru.</p>
            </div>
            <a href="{{ route('ptsp.beranda') }}" class="self-start px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-bold text-slate-600 transition">← Beranda</a>
        </div>

        <form method="POST" action="{{ $submitUrl }}" enctype="multipart/form-data" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 sm:p-7 space-y-5">
            @csrf
            <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 space-y-2 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <strong class="text-sm font-extrabold text-rose-900">{{ $permohonan->no_tiket }}</strong>
                    <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-800 border border-rose-200 font-bold">Status: Perbaikan</span>
                </div>
                <p class="text-slate-700"><span class="text-slate-500">Layanan:</span> <strong>{{ $permohonan->seksi_label }} — {{ $permohonan->layanan->nama ?? '-' }}</strong></p>
                <p class="text-slate-700"><span class="text-slate-500">Pemohon:</span> <strong>{{ $permohonan->nama_lengkap }} ({{ $permohonan->no_wa }})</strong></p>
                <div class="pt-2 border-t border-rose-200/80">
                    <span class="block font-bold text-rose-800">Catatan Petugas:</span>
                    <p class="text-rose-900 mt-0.5 font-medium">{{ $permohonan->catatan_petugas ?: 'Mohon lengkapi berkas yang ditandai merah.' }}</p>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Perihal Permohonan (Dapat Disesuaikan)</label>
                <textarea name="perihal" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none">{{ old('perihal', $permohonan->perihal) }}</textarea>
            </div>

            <div class="space-y-2.5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="block text-xs font-bold text-slate-700">Status &amp; Unggah Ulang Berkas Persyaratan <span class="text-rose-600">*</span></label>
                    <span class="text-[11px] font-semibold text-slate-500">Hanya unggah ulang berkas yang bertanda merah</span>
                </div>
                <div class="space-y-3">
                    @foreach ($docs as $idx => $doc)
                        @php $mustReupload = $hasSpecificFlag ? (($doc['status'] ?? '') === 'revision') : true; @endphp
                        @if (! $mustReupload)
                            <div class="p-3.5 rounded-xl bg-emerald-50/70 border border-emerald-200 text-xs space-y-1">
                                <span class="inline-block px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">✓ Berkas Sesuai (Tidak Perlu Diunggah Ulang)</span>
                                <strong class="block text-slate-900">{{ $doc['label'] ?? 'Dokumen' }}</strong>
                                <span class="block text-[11px] text-slate-500">{{ $doc['file_name'] ?? '-' }}</span>
                            </div>
                        @else
                            <div class="p-4 rounded-xl bg-rose-50/70 border border-rose-200 space-y-2 text-xs">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <strong class="text-rose-950">{{ $doc['label'] ?? 'Dokumen' }} <span class="text-rose-600">*</span></strong>
                                    <span class="px-2 py-0.5 rounded-md bg-rose-100 text-rose-800 text-[10px] font-extrabold">⚠ Wajib Unggah Ulang</span>
                                </div>
                                @if (! empty($doc['file_name']))
                                    <p class="text-[11px] text-slate-600">File sebelumnya: <span class="line-through">{{ $doc['file_name'] }}</span></p>
                                @endif
                                @if (! empty($doc['note']))
                                    <p class="text-[11px] font-semibold text-rose-800 bg-white/80 px-2.5 py-1.5 rounded-lg border border-rose-200">Catatan berkas: {{ $doc['note'] }}</p>
                                @endif
                                <input type="file" name="revisi_files[{{ $idx }}]" required accept=".pdf,.jpg,.jpeg,.png" class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-rose-100 file:text-rose-800 hover:file:bg-rose-200 bg-white border border-rose-300 rounded-xl p-1.5" />
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Keterangan Tambahan Pemohon (Opsional)</label>
                <input type="text" name="catatan_rev" placeholder="Contoh: Sudah diunggah ulang hasil scan terbaru yang jelas" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 text-sm focus:ring-2 focus:ring-emerald-500 outline-none" />
            </div>

            @if ($errors->any())
                <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700">{{ $errors->first() }}</div>
            @endif

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('ptsp.beranda') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-xs font-bold text-slate-700 hover:bg-slate-50">Batal</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-extrabold shadow-sm">Kirim Berkas Perbaikan</button>
            </div>
        </form>
    </div>
@endsection
FILE_CONTENT;

$files['resources/views/ptsp/tanda-terima.blade.php'] = <<<'FILE_CONTENT'
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Tanda Terima Pendaftaran — {{ $permohonan->no_tiket }}</title>
    <style>
        /* Layout presisi 1 halaman saja (A5 Landscape) — kompatibel DomPDF & Cetak Browser */
        @page { size: A5 landscape; margin: 7mm; }
        * { box-sizing: border-box; }
        html, body {
            font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
            background: #ffffff;
            color: #0f172a;
            margin: 0;
            padding: 0;
            font-size: 10px;
            line-height: 1.32;
        }
        .sheet {
            width: 100%;
            background: #ffffff;
            border: 1.8px solid #111827;
            page-break-inside: avoid;
        }
        table { width: 100%; border-collapse: collapse; page-break-inside: avoid; }
        tr { page-break-inside: avoid; }
        .kop-table td { vertical-align: middle; padding: 7px 10px; }
        .kop-title { font-size: 12.5px; font-weight: 800; letter-spacing: 0.25px; text-transform: uppercase; margin: 0; line-height: 1.22; }
        .kop-sub { font-size: 8.8px; color: #334155; margin: 2px 0 0 0; line-height: 1.25; }
        .banner {
            background: #f1f5f9;
            border-top: 1.8px solid #111827;
            border-bottom: 1.8px solid #111827;
            text-align: center;
            padding: 5px 10px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 2.5px;
            text-transform: uppercase;
        }
        .info-table td {
            padding: 4.5px 10px;
            border-bottom: 1px solid #cbd5e1;
            vertical-align: top;
            font-size: 9.8px;
        }
        .info-label { width: 135px; font-weight: 700; color: #111827; }
        .info-colon { width: 14px; text-align: center; font-weight: 700; }
        .info-value-bold { font-weight: 800; color: #0f172a; }
        .docs-box { border-top: 1.8px solid #111827; padding: 6px 10px; page-break-inside: avoid; }
        .docs-title { font-size: 9.2px; font-weight: 800; color: #7f1d1d; text-transform: uppercase; margin: 0 0 3px 0; }
        .docs-list { margin: 0; padding-left: 16px; font-size: 9.2px; color: #1e293b; }
        .docs-list li { margin-bottom: 1.5px; }
        .footer-note {
            border-top: 1px solid #94a3b8;
            background: #f8fafc;
            text-align: center;
            padding: 5.5px 10px;
            font-size: 9px;
            font-style: italic;
            color: #334155;
            page-break-inside: avoid;
        }
    </style>
</head>
<body>
    @php
        $dokumenList = is_array($permohonan->dokumen_paths) ? $permohonan->dokumen_paths : [];

        // Muat logo resmi Kemenag ke Data URI agar 100% tampil baik di DomPDF maupun browser
        $logoDataUri = null;
        $pngPath  = public_path('images/logo-kemenag.png');
        $webpPath = public_path('images/logo-kemenag.webp');
        $svgPath  = public_path('images/logo-kemenag.svg');

        if (file_exists($pngPath)) {
            $logoDataUri = 'data:image/png;base64,' . base64_encode(file_get_contents($pngPath));
        } elseif (file_exists($webpPath)) {
            if (function_exists('imagecreatefromwebp') && function_exists('imagepng')) {
                $img = @imagecreatefromwebp($webpPath);
                if ($img) {
                    imagesavealpha($img, true);
                    ob_start();
                    imagepng($img);
                    $pngBytes = ob_get_clean();
                    imagedestroy($img);
                    if ($pngBytes) {
                        $logoDataUri = 'data:image/png;base64,' . base64_encode($pngBytes);
                    }
                }
            }
            if (! $logoDataUri) {
                $logoDataUri = 'data:image/webp;base64,' . base64_encode(file_get_contents($webpPath));
            }
        } elseif (file_exists($svgPath)) {
            $logoDataUri = 'data:image/svg+xml;base64,' . base64_encode(file_get_contents($svgPath));
        }
    @endphp

    <div id="receiptPrintArea" class="sheet">
        <table class="kop-table">
            <tr>
                <td style="width: 78px; text-align: center;">
                    @if ($logoDataUri)
                        <img src="{{ $logoDataUri }}" alt="Logo Kemenag" style="width: 60px; height: 60px; object-fit: contain;" />
                    @endif
                </td>
                <td style="text-align: center;">
                    <p class="kop-title">KEMENTERIAN AGAMA REPUBLIK INDONESIA</p>
                    <p class="kop-title">KANTOR KEMENTERIAN AGAMA KABUPATEN NGANJUK</p>
                    <p class="kop-sub">Jalan Dermojoyo 22, Payaman, Kec. Nganjuk, Kabupaten Nganjuk, Jawa Timur</p>
                    <p class="kop-sub">PTSP WA Center: 0821-3233-9933 &bull; Website: ptsp.kemenagnganjuk.go.id &bull; E-mail: kabnganjuk@kemenag.go.id</p>
                </td>
                <td style="width: 78px;"></td>
            </tr>
        </table>

        <div class="banner">TANDA TERIMA PENDAFTARAN</div>

        <table class="info-table">
            <tr><td class="info-label">Nomor Agenda</td><td class="info-colon">:</td><td class="info-value-bold">{{ $permohonan->no_tiket }}</td></tr>
            <tr><td class="info-label">Tanggal Daftar</td><td class="info-colon">:</td><td>{{ $tanggalDaftar }}</td></tr>
            <tr><td class="info-label">Pemohon</td><td class="info-colon">:</td><td>{{ $permohonan->nama_lengkap }} ({{ $permohonan->no_wa }})</td></tr>
            <tr><td class="info-label">Asal Instansi</td><td class="info-colon">:</td><td style="text-transform: uppercase;">{{ $permohonan->asal_instansi ?: 'PERORANGAN' }}</td></tr>
            <tr><td class="info-label">Nomor Surat</td><td class="info-colon">:</td><td>{{ $permohonan->no_surat ?: '-' }}</td></tr>
            <tr><td class="info-label">Jenis Layanan</td><td class="info-colon">:</td><td><strong>{{ $permohonan->seksi_label }}</strong> — {{ $permohonan->layanan->nama ?? '-' }}</td></tr>
            <tr><td class="info-label">Perihal</td><td class="info-colon">:</td><td class="info-value-bold">{{ $permohonan->perihal }}</td></tr>
            <tr><td class="info-label" style="border-bottom: none;">Keterangan</td><td class="info-colon" style="border-bottom: none;">:</td><td style="border-bottom: none;">{{ $permohonan->tujuan_atas_nama ? 'Tujuan: ' . $permohonan->tujuan_atas_nama : '-' }}</td></tr>
        </table>

        <div class="docs-box">
            <p class="docs-title">DOKUMEN PENDUKUNG:</p>
            <ol class="docs-list">
                @forelse ($dokumenList as $dok)
                    <li>{{ $dok['label'] ?? 'Dokumen Pendukung' }}@if (! empty($dok['file_name'])) <span style="color: #64748b;">({{ $dok['file_name'] }})</span>@endif</li>
                @empty
                    <li>-</li>
                @endforelse
            </ol>
        </div>

        <div class="footer-note">Gunakan nomor agenda di atas untuk melacak progres permohonan Anda melalui website PTSP Kemenag Kabupaten Nganjuk.</div>
    </div>
</body>
</html>
FILE_CONTENT;

$files['resources/views/ptsp/panduan.blade.php'] = <<<'FILE_CONTENT'
@extends('layouts.ptsp')
@section('title', 'Panduan & Alur Layanan — PTSP Kemenag Kabupaten Nganjuk')

@section('content')
    <div class="max-w-5xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12 space-y-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <span class="text-xs font-extrabold uppercase tracking-wider text-emerald-700">Informasi Publik</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">Panduan &amp; Alur Status Layanan PTSP</h1>
                <p class="text-sm text-slate-500 mt-1">Pahami alur pengajuan, arti 5 status layanan, dan tata cara perbaikan berkas.</p>
            </div>
            <a href="{{ route('ptsp.ajukan') }}" class="self-start px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition">Mulai Ajukan Permohonan →</a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-5 gap-3">
            <div class="bg-white rounded-2xl border border-amber-200 p-4 space-y-1.5">
                <span class="inline-flex w-7 h-7 rounded-lg bg-amber-100 text-amber-800 font-extrabold text-xs items-center justify-center">1</span>
                <h2 class="text-xs font-extrabold text-slate-900">Menunggu persetujuan (Tim PTSP)</h2>
                <p class="text-[11px] text-slate-600 leading-relaxed">Permohonan masuk dan menunggu verifikasi awal Tim Pelayanan Terpadu Satu Pintu.</p>
            </div>
            <div class="bg-white rounded-2xl border border-sky-200 p-4 space-y-1.5">
                <span class="inline-flex w-7 h-7 rounded-lg bg-sky-100 text-sky-800 font-extrabold text-xs items-center justify-center">2</span>
                <h2 class="text-xs font-extrabold text-slate-900">Diterima (PTSP)</h2>
                <p class="text-[11px] text-slate-600 leading-relaxed">Berkas dinyatakan lengkap oleh PTSP dan diteruskan ke seksi/penyelenggara tujuan.</p>
            </div>
            <div class="bg-white rounded-2xl border border-indigo-200 p-4 space-y-1.5">
                <span class="inline-flex w-7 h-7 rounded-lg bg-indigo-100 text-indigo-800 font-extrabold text-xs items-center justify-center">3</span>
                <h2 class="text-xs font-extrabold text-slate-900">Dalam Proses (Seksi ....)</h2>
                <p class="text-[11px] text-slate-600 leading-relaxed">Permohonan sedang ditelaah dan diproses secara teknis oleh masing-masing seksi terkait.</p>
            </div>
            <div class="bg-white rounded-2xl border border-emerald-200 p-4 space-y-1.5">
                <span class="inline-flex w-7 h-7 rounded-lg bg-emerald-100 text-emerald-800 font-extrabold text-xs items-center justify-center">4</span>
                <h2 class="text-xs font-extrabold text-slate-900">Sudah Ditindaklanjuti</h2>
                <p class="text-[11px] text-slate-600 leading-relaxed">Layanan selesai diproses dan dokumen tindak lanjut dapat dilihat/diunduh di menu Lacak.</p>
            </div>
            <div class="bg-white rounded-2xl border border-rose-200 p-4 space-y-1.5">
                <span class="inline-flex w-7 h-7 rounded-lg bg-rose-100 text-rose-800 font-extrabold text-xs items-center justify-center">5</span>
                <h2 class="text-xs font-extrabold text-slate-900">Perbaikan</h2>
                <p class="text-[11px] text-slate-600 leading-relaxed">Berkas perlu dilengkapi. Buka tautan Form Perbaikan dari menu Lacak untuk unggah revisi.</p>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <h2 class="text-base font-extrabold text-slate-900">Kontak &amp; Jam Operasional PTSP Kemenag Kab. Nganjuk</h2>
            <div class="grid sm:grid-cols-3 gap-4 text-xs text-slate-600">
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70">
                    <span class="block font-bold text-slate-900 mb-1">Alamat Kantor</span>
                    Jalan Dermojoyo 22, Payaman, Kec. Nganjuk<br />Kabupaten Nganjuk, Jawa Timur
                </div>
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70">
                    <span class="block font-bold text-slate-900 mb-1">Jam Pelayanan</span>
                    Senin – Kamis: 07.30 – 16.00 WIB<br />Jumat: 07.30 – 16.30 WIB
                </div>
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70">
                    <span class="block font-bold text-slate-900 mb-1">Layanan Informasi &amp; WA</span>
                    WA Center: 0821-3233-9933<br />Email: kabnganjuk@kemenag.go.id
                </div>
            </div>
        </div>
    </div>
@endsection
FILE_CONTENT;

// ----------------------------------------------------------------------------
// 2.8 ASET LOGO KEMENAG BERWARNA (FALLBACK VEKTOR SVG TAJAM)
// ----------------------------------------------------------------------------
$files['public/images/logo-kemenag.svg'] = <<<'FILE_CONTENT'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200">
  <!-- Perisai Segilima Bingkai Emas & Dasar Hijau Kemenag -->
  <polygon points="100,6 194,74 158,194 42,194 6,74" fill="#FFD400" stroke="#111827" stroke-width="4" stroke-linejoin="round"/>
  <polygon points="100,17 183,78 151,184 49,184 17,78" fill="#006A28" stroke="#111827" stroke-width="2.5" stroke-linejoin="round"/>

  <!-- Bintang Segilima Emas -->
  <polygon points="100,34 105.5,50 122.5,50 109,60 114,76 100,66.5 86,76 91,60 77.5,50 94.5,50" fill="#FACC15" stroke="#92400E" stroke-width="1.2"/>

  <!-- Tangkai Kapas (Kiri) -->
  <path d="M62,145 C40,122 40,86 74,56" fill="none" stroke="#84CC16" stroke-width="3.2" stroke-linecap="round"/>
  <g fill="#FFFFFF" stroke="#4D7C0F" stroke-width="1.2">
    <circle cx="52" cy="126" r="6"/><circle cx="46" cy="112" r="6"/><circle cx="45" cy="96" r="6"/>
    <circle cx="50" cy="81" r="6"/><circle cx="59" cy="68" r="5.5"/><circle cx="71" cy="57" r="5"/>
  </g>

  <!-- Tangkai Padi (Kanan) -->
  <path d="M138,145 C160,122 160,86 126,56" fill="none" stroke="#F59E0B" stroke-width="3.2" stroke-linecap="round"/>
  <g fill="#FACC15" stroke="#92400E" stroke-width="1.1">
    <ellipse cx="147" cy="126" rx="4.5" ry="7.5" transform="rotate(25 147 126)"/>
    <ellipse cx="154" cy="112" rx="4.5" ry="7.5" transform="rotate(10 154 112)"/>
    <ellipse cx="155" cy="96" rx="4.5" ry="7.5" transform="rotate(-10 155 96)"/>
    <ellipse cx="150" cy="81" rx="4.5" ry="7.5" transform="rotate(-28 150 81)"/>
    <ellipse cx="141" cy="68" rx="4.2" ry="7" transform="rotate(-42 141 68)"/>
    <ellipse cx="129" cy="57" rx="4" ry="6.5" transform="rotate(-55 129 57)"/>
  </g>

  <!-- Rehal (Penyangga Kitab) -->
  <polygon points="73,115 127,142 121,148 67,121" fill="#FFFFFF" stroke="#111827" stroke-width="2"/>
  <polygon points="127,115 73,142 79,148 133,121" fill="#FFFFFF" stroke="#111827" stroke-width="2"/>
  <polygon points="86,129 114,129 124,142 76,142" fill="#111827"/>

  <!-- Kitab Suci Terbuka -->
  <path d="M74,88 Q87,84 100,92 Q113,84 126,88 L128,117 Q114,113 100,121 Q86,113 72,117 Z" fill="#FACC15" stroke="#111827" stroke-width="2.2" stroke-linejoin="round"/>
  <line x1="100" y1="92" x2="100" y2="121" stroke="#111827" stroke-width="2"/>
  <g stroke="#78350F" stroke-width="1.3" stroke-linecap="round">
    <line x1="80" y1="97" x2="94" y2="99"/><line x1="80" y1="104" x2="94" y2="106"/><line x1="80" y1="111" x2="94" y2="113"/>
    <line x1="106" y1="99" x2="120" y2="97"/><line x1="106" y1="106" x2="120" y2="104"/><line x1="106" y1="113" x2="120" y2="111"/>
  </g>

  <!-- Pita IKHLAS BERAMAL -->
  <path d="M36,149 L56,147 L63,163 L43,167 L48,158 Z" fill="#FFFFFF" stroke="#111827" stroke-width="2.2" stroke-linejoin="round"/>
  <path d="M164,149 L144,147 L137,163 L157,167 L152,158 Z" fill="#FFFFFF" stroke="#111827" stroke-width="2.2" stroke-linejoin="round"/>
  <path d="M55,146 Q100,164 145,146 L140,166 Q100,183 60,166 Z" fill="#FFFFFF" stroke="#111827" stroke-width="2.4" stroke-linejoin="round"/>
  <text x="100" y="164" text-anchor="middle" font-family="Arial, Helvetica, sans-serif" font-size="10.2" font-weight="900" fill="#111827" letter-spacing="0.4">IKHLAS BERAMAL</text>
</svg>
FILE_CONTENT;

foreach ($files as $relativePath => $content) {
    writeProjectFile($basePath, $relativePath, $content);
}

// ============================================================================
// TAHAP 3: STORAGE LINK, MIGRATE + SEED & CLEAR CACHE
// ============================================================================
if (! $filesOnly) {
    echo "\n[3/4] Menjalankan storage:link, migrate --seed, dan optimize:clear...\n";
    runCmd('php artisan storage:link', false);
    runCmd('php artisan migrate --seed');
    runCmd('php artisan optimize:clear', false);
}

echo "\n==================================================================\n";
echo "  INSTALASI SELESAI! PROYEK PTSP SIAP DIJALANKAN / DI-DEPLOY\n";
echo "==================================================================\n";
echo "Jalankan lokal : php artisan serve\n";
echo "Portal Publik  : http://127.0.0.1:8000\n";
echo "Panel Admin    : http://127.0.0.1:8000/admin\n\n";
echo "AKUN DEMO PANEL ADMIN (Password semua akun: password123):\n";
echo "  - Super Admin    : admin@kemenagnganjuk.go.id\n";
echo "  - PTSP           : ptsp@kemenagnganjuk.go.id\n";
echo "  - Operator Seksi : pendma@kemenagnganjuk.go.id (khusus Seksi PENDMA)\n";
echo "  - Pimpinan       : pimpinan@kemenagnganjuk.go.id\n\n";
echo "DEMO LACAK LAYANAN:\n";
echo "  - Proses    : PTSP-NGJ-2026-4821 | WA: 081234567890\n";
echo "  - Perbaikan : PTSP-NGJ-2026-4780 | WA: 081355667788\n";
echo "  - Selesai   : PTSP-NGJ-2026-4799 | WA: 085611223344\n\n";
echo "LOGO KEMENAG KUSTOM (OPSIONAL):\n";
echo "  Salin file 'logo-kemenag.webp' Anda ke folder: public/images/logo-kemenag.webp\n";
echo "  (Bila belum disalin, sistem otomatis memakai public/images/logo-kemenag.svg).\n\n";
echo "PENTING: Hapus install_ptsp_laravel.php sebelum upload ke server produksi!\n";
echo "==================================================================\n\n";