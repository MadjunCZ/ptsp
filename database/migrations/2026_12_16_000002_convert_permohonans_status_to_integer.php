<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permohonans')) {
            return;
        }

        // 1. Tambah kolom sementara bertipe unsignedTinyInteger
        Schema::table('permohonans', function (Blueprint $table) {
            if (! Schema::hasColumn('permohonans', 'status_int')) {
                $table->unsignedTinyInteger('status_int')->default(1)->after('dokumen_paths');
            }
            if (! Schema::hasColumn('permohonans', 'status_sebelum_perbaikan_int')) {
                $table->unsignedTinyInteger('status_sebelum_perbaikan_int')->nullable()->after('status_int');
            }
        });

        // 2. Konversi seluruh nilai lama (string/ENUM maupun angka) ke integer 1..5
        DB::table('permohonans')->orderBy('id')->chunkById(200, function ($rows): void {
            foreach ($rows as $row) {
                $mappedStatus = $this->mapStatusToInt($row->status ?? null) ?? 1;
                $mappedPrev   = property_exists($row, 'status_sebelum_perbaikan')
                    ? $this->mapStatusToInt($row->status_sebelum_perbaikan)
                    : null;

                DB::table('permohonans')
                    ->where('id', $row->id)
                    ->update([
                        'status_int'                   => $mappedStatus,
                        'status_sebelum_perbaikan_int' => $mappedPrev,
                    ]);
            }
        });

        // 3. Hapus kolom lama dan ganti nama kolom sementara menjadi kolom utama
        Schema::table('permohonans', function (Blueprint $table) {
            $toDrop = [];
            if (Schema::hasColumn('permohonans', 'status')) {
                $toDrop[] = 'status';
            }
            if (Schema::hasColumn('permohonans', 'status_sebelum_perbaikan')) {
                $toDrop[] = 'status_sebelum_perbaikan';
            }
            if (! empty($toDrop)) {
                $table->dropColumn($toDrop);
            }
        });

        Schema::table('permohonans', function (Blueprint $table) {
            $table->renameColumn('status_int', 'status');
            $table->renameColumn('status_sebelum_perbaikan_int', 'status_sebelum_perbaikan');
        });

        Schema::table('permohonans', function (Blueprint $table) {
            $table->index('status', 'permohonans_status_int_idx');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('permohonans')) {
            return;
        }

        Schema::table('permohonans', function (Blueprint $table) {
            $table->string('status_str', 120)
                ->default('Menunggu persetujuan (Tim Pelayanan Terpadu Satu Pintu)')
                ->after('dokumen_paths');
            $table->string('status_prev_str', 120)->nullable()->after('status_str');
        });

        $labels = [
            1 => 'Menunggu persetujuan (Tim Pelayanan Terpadu Satu Pintu)',
            2 => 'Diterima (PTSP)',
            3 => 'Dalam Proses (Seksi)',
            4 => 'Sudah Ditindaklanjuti',
            5 => 'Perbaikan',
        ];

        DB::table('permohonans')->orderBy('id')->chunkById(200, function ($rows) use ($labels): void {
            foreach ($rows as $row) {
                $s = (int) ($row->status ?? 1);
                $p = $row->status_sebelum_perbaikan !== null ? (int) $row->status_sebelum_perbaikan : null;
                DB::table('permohonans')->where('id', $row->id)->update([
                    'status_str'      => $labels[$s] ?? $labels[1],
                    'status_prev_str' => $p !== null ? ($labels[$p] ?? null) : null,
                ]);
            }
        });

        Schema::table('permohonans', function (Blueprint $table) {
            $table->dropIndex('permohonans_status_int_idx');
            $table->dropColumn(['status', 'status_sebelum_perbaikan']);
        });

        Schema::table('permohonans', function (Blueprint $table) {
            $table->renameColumn('status_str', 'status');
            $table->renameColumn('status_prev_str', 'status_sebelum_perbaikan');
        });
    }

    private function mapStatusToInt(mixed $raw): ?int
    {
        if ($raw === null || $raw === '') {
            return null;
        }

        $str = trim((string) $raw);
        if (is_numeric($str)) {
            $num = (int) $str;
            return ($num >= 1 && $num <= 5) ? $num : 1;
        }

        return match (true) {
            $str === 'Diterima (PTSP)'          => 2,
            str_starts_with($str, 'Dalam Proses') => 3,
            $str === 'Sudah Ditindaklanjuti'    => 4,
            $str === 'Perbaikan'                => 5,
            default                             => 1,
        };
    }
};
