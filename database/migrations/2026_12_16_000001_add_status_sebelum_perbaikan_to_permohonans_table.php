<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('permohonans') && ! Schema::hasColumn('permohonans', 'status_sebelum_perbaikan')) {
            Schema::table('permohonans', function (Blueprint $table) {
                $table->string('status_sebelum_perbaikan', 120)
                    ->nullable()
                    ->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('permohonans') && Schema::hasColumn('permohonans', 'status_sebelum_perbaikan')) {
            Schema::table('permohonans', function (Blueprint $table) {
                $table->dropColumn('status_sebelum_perbaikan');
            });
        }
    }
};
