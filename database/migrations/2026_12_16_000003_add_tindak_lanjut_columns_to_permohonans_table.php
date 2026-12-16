<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permohonans')) {
            return;
        }

        Schema::table('permohonans', function (Blueprint $table): void {
            if (! Schema::hasColumn('permohonans', 'dokumen_hasil_path')) {
                $table->string('dokumen_hasil_path')->nullable()->after('dokumen_paths');
            }
            if (! Schema::hasColumn('permohonans', 'dokumen_hasil_name')) {
                $table->string('dokumen_hasil_name')->nullable()->after('dokumen_hasil_path');
            }
            if (! Schema::hasColumn('permohonans', 'riwayat_status')) {
                $table->json('riwayat_status')->nullable()->after('catatan_petugas');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('permohonans')) {
            return;
        }

        Schema::table('permohonans', function (Blueprint $table): void {
            $cols = array_filter(
                ['dokumen_hasil_path', 'dokumen_hasil_name', 'riwayat_status'],
                static fn (string $col): bool => Schema::hasColumn('permohonans', $col)
            );
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
