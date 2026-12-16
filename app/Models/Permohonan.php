<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Permohonan extends Model
{
    public const STATUS_MENUNGGU              = 1;
    public const STATUS_MENUNGGU_PTSP         = 1;
    public const STATUS_DITERIMA              = 2;
    public const STATUS_DITERIMA_PTSP         = 2;
    public const STATUS_PROSES                = 3;
    public const STATUS_DALAM_PROSES_SEKSI    = 3;
    public const STATUS_SELESAI               = 4;
    public const STATUS_SUDAH_DITINDAKLANJUTI = 4;
    public const STATUS_PERBAIKAN             = 5;

    public const STATUS_OPTIONS = [
        1 => 'Menunggu persetujuan (Tim Pelayanan Terpadu Satu Pintu)',
        2 => 'Diterima (PTSP)',
        3 => 'Dalam Proses (Seksi)',
        4 => 'Sudah Ditindaklanjuti',
        5 => 'Perbaikan',
    ];

    public const STATUS_LABELS = self::STATUS_OPTIONS;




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
        'riwayat_status',
        'dokumen_hasil_name',
        'dokumen_hasil_path',
        'dokumen_hasil_nama',
        'status',
        'status_sebelum_perbaikan',
        'catatan_petugas',
        'has_new_revision',
    ];

    protected $casts = [
        'riwayat_status' => 'array',
        'status' => 'integer',
        'status_sebelum_perbaikan' => 'integer',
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



    /**
     * Mutator kompatibilitas: menerima integer (1-5) maupun string status lama
     * dan menyimpannya secara konsisten sebagai integer di database.
     */
    public function setStatusAttribute(int|string|null $value): void
    {
        $this->attributes['status'] = \App\Enums\PermohonanStatus::normalizeToInt($value);
    }

    /**
     * Accessor label teks Indonesia dari kode status integer ($permohonan->status_label).
     */
    public function getStatusLabelAttribute(): string
    {
        $enum = \App\Enums\PermohonanStatus::tryFrom((int) ($this->attributes['status'] ?? 1))
            ?? \App\Enums\PermohonanStatus::MENUNGGU_PTSP;

        $seksi = null;
        if ($enum === \App\Enums\PermohonanStatus::DALAM_PROSES_SEKSI && $this->relationLoaded('layanan') && $this->layanan) {
            $seksi = str_replace('_', ' ', (string) $this->layanan->kategori_seksi);
        }

        return $enum->label($seksi);
    }

    /**
     * Helper statis untuk menerjemahkan kode integer (1-5) menjadi teks status.
     */
    public static function statusLabel(int|string|null $status, ?string $seksiLabel = null): string
    {
        $code = \App\Enums\PermohonanStatus::normalizeToInt($status);
        $enum = \App\Enums\PermohonanStatus::tryFrom($code) ?? \App\Enums\PermohonanStatus::MENUNGGU_PTSP;

        return $enum->label($seksiLabel);
    }

    /**
     * Otomatis mencatat kode status integer sebelum diubah menjadi 5 (Perbaikan).
     */
    protected static function booted(): void
    {
        static::updating(function (Permohonan $permohonan): void {
            if ($permohonan->isDirty('status')) {
                $oldStatus = \App\Enums\PermohonanStatus::normalizeToInt($permohonan->getOriginal('status'));
                $newStatus = (int) $permohonan->status;

                if ($newStatus === self::STATUS_PERBAIKAN && $oldStatus !== self::STATUS_PERBAIKAN) {
                    $permohonan->status_sebelum_perbaikan = $oldStatus;
                } elseif ($newStatus !== self::STATUS_PERBAIKAN) {
                    $permohonan->status_sebelum_perbaikan = null;
                }
            }
        });
    }

    /**
     * Mengembalikan kode status integer (1-4) sebelum permohonan berstatus 5 (Perbaikan).
     */
    public function resolveStatusSebelumPerbaikan(): int
    {
        if ($this->status_sebelum_perbaikan !== null) {
            $prev = (int) $this->status_sebelum_perbaikan;
            if ($prev >= 1 && $prev <= 4) {
                return $prev;
            }
        }

        return self::STATUS_MENUNGGU_PTSP;
    }

    /**
     * Membatasi visibilitas permohonan sesuai role petugas:
     * Operator Seksi hanya melihat status != 1 (sudah disetujui Tim PTSP).
     */
    public function scopeVisibleForUser(\Illuminate\Database\Eloquent\Builder $query, $user = null): \Illuminate\Database\Eloquent\Builder
    {
        $user = $user ?: auth()->user();
        if (! $user) {
            return $query;
        }

        if (
            method_exists($user, 'hasRole')
            && $user->hasRole('Operator Seksi')
            && ! $user->hasAnyRole(['Super Admin', 'PTSP', 'Pimpinan'])
        ) {
            if (! empty($user->seksi)) {
                $query->whereHas('layanan', fn ($q) => $q->where('kategori_seksi', $user->seksi));
            }
            $query->where('status', '!=', self::STATUS_MENUNGGU_PTSP);
        }

        return $query;
    }

    /**
     * Accessor inline CSS warna status ($permohonan->status_badge_style).
     */
    public function getStatusBadgeStyleAttribute(): string
    {
        return self::statusBadgeStyle($this->attributes['status'] ?? 1);
    }

    /**
     * Helper statis mengembalikan inline CSS warna status untuk kode 1..5 maupun teks status.
     */
    public static function statusBadgeStyle(int|string|null $status): string
    {
        $code = class_exists(\App\Enums\PermohonanStatus::class)
            ? \App\Enums\PermohonanStatus::normalizeToInt($status)
            : (int) $status;

        if (class_exists(\App\Enums\PermohonanStatus::class)) {
            $enum = \App\Enums\PermohonanStatus::tryFrom($code)
                ?? \App\Enums\PermohonanStatus::MENUNGGU_PTSP;
            return $enum->badgeStyle();
        }

        return match ($code) {
            2       => 'background-color:#e0f2fe;color:#075985;border-color:#7dd3fc;',
            3       => 'background-color:#e0e7ff;color:#3730a3;border-color:#a5b4fc;',
            4       => 'background-color:#d1fae5;color:#065f46;border-color:#6ee7b7;',
            5       => 'background-color:#ffe4e6;color:#9f1239;border-color:#fda4af;',
            default => 'background-color:#fef3c7;color:#92400e;border-color:#fcd34d;',
        };
    }
}
