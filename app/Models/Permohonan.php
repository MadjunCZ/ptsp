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

    /**
     * Membatasi visibilitas permohonan sesuai role petugas yang login.
     * Operator Seksi hanya melihat permohonan milik seksinya yang sudah
     * disetujui/diteruskan oleh Tim PTSP (bukan Status 1).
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
            $query->where('status', '!=', 'Menunggu persetujuan (Tim Pelayanan Terpadu Satu Pintu)');
        }

        return $query;
    }
}
