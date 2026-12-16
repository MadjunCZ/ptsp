<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kategori_seksis')) {
            Schema::create('kategori_seksis', function (Blueprint $table): void {
                $table->id();
                $table->string('kode', 60)->unique();
                $table->string('nama', 120);
                $table->string('subjudul', 200)->nullable();
                $table->string('warna', 30)->default('emerald');
                $table->unsignedInteger('urutan')->default(1);
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (DB::table('kategori_seksis')->count() === 0) {
            $now = now();
            DB::table('kategori_seksis')->insert([
                [
                    'kode'       => 'SEKJEN',
                    'nama'       => 'SEKJEN',
                    'subjudul'   => 'Subbag Tata Usaha & Kepegawaian',
                    'warna'      => 'slate',
                    'urutan'     => 1,
                    'is_active'  => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'kode'       => 'BIMAS_ISLAM',
                    'nama'       => 'BIMAS ISLAM',
                    'subjudul'   => 'Bimbingan Masyarakat Islam & KUA',
                    'warna'      => 'emerald',
                    'urutan'     => 2,
                    'is_active'  => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'kode'       => 'PENDMA',
                    'nama'       => 'PENDMA',
                    'subjudul'   => 'Pendidikan Madrasah (MI/MTs/MA)',
                    'warna'      => 'sky',
                    'urutan'     => 3,
                    'is_active'  => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'kode'       => 'PAIS',
                    'nama'       => 'PAIS',
                    'subjudul'   => 'Pendidikan Agama Islam Sekolah Umum',
                    'warna'      => 'amber',
                    'urutan'     => 4,
                    'is_active'  => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'kode'       => 'PD_PONTREN',
                    'nama'       => 'PD PONTREN',
                    'subjudul'   => 'Pendidikan Diniyah & Pondok Pesantren',
                    'warna'      => 'violet',
                    'urutan'     => 5,
                    'is_active'  => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'kode'       => 'LAYANAN_KRISTEN',
                    'nama'       => 'LAYANAN KRISTEN',
                    'subjudul'   => 'Penyelenggara Bimas Kristen',
                    'warna'      => 'rose',
                    'urutan'     => 6,
                    'is_active'  => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'kode'       => 'LAYANAN_KATOLIK',
                    'nama'       => 'LAYANAN KATOLIK',
                    'subjudul'   => 'Penyelenggara Bimas Katolik',
                    'warna'      => 'pink',
                    'urutan'     => 7,
                    'is_active'  => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori_seksis');
    }
};
