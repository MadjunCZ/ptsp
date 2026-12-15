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