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