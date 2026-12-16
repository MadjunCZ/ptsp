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
        'status_sebelum_perbaikan',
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

    /**
     * Otomatis mencatat status sebelum diubah ke 'Perbaikan' agar setelah
     * pemohon mengunggah berkas revisi, status dapat dikembalikan tepat ke
     * tahap sebelumnya (misal: Diterima PTSP atau Dalam Proses Seksi).
     */
    protected static function booted(): void
    {
        static::updating(function (Permohonan $permohonan): void {
            if ($permohonan->isDirty('status')) {
                $oldStatus = (string) $permohonan->getOriginal('status');
                $newStatus = (string) $permohonan->status;

                if ($newStatus === 'Perbaikan' && $oldStatus !== '' && $oldStatus !== 'Perbaikan') {
                    $permohonan->status_sebelum_perbaikan = $oldStatus;
                } elseif ($newStatus !== 'Perbaikan') {
                    $permohonan->status_sebelum_perbaikan = null;
                }
            }
        });
    }

    /**
     * Mengembalikan status valid sebelum permohonan berstatus 'Perbaikan'.
     */
    public function resolveStatusSebelumPerbaikan(): string
    {
        $validStatuses = [
            'Menunggu persetujuan (Tim Pelayanan Terpadu Satu Pintu)',
            'Diterima (PTSP)',
            'Dalam Proses (Seksi)',
            'Sudah Ditindaklanjuti',
        ];

        $normalize = static function (?string $status) use ($validStatuses): ?string {
            $val = trim((string) $status);
            if ($val === '' || $val === 'Perbaikan') {
                return null;
            }
            if (str_starts_with($val, 'Dalam Proses (Seksi')) {
                return 'Dalam Proses (Seksi)';
            }
            return in_array($val, $validStatuses, true) ? $val : null;
        };

        // 1. Prioritas utama: kolom status_sebelum_perbaikan
        $fromColumn = $normalize($this->status_sebelum_perbaikan ?? null);
        if ($fromColumn !== null) {
            return $fromColumn;
        }

        // 2. Fallback: telusuri riwayat_status dari terbaru ke terlama
        $riwayat = is_array($this->riwayat_status) ? array_reverse($this->riwayat_status) : [];
        foreach ($riwayat as $item) {
            $candidate = $normalize($item['status'] ?? null);
            if ($candidate !== null) {
                return $candidate;
            }
        }

        // 3. Default aman jika tidak ditemukan riwayat sebelumnya
        return 'Menunggu persetujuan (Tim Pelayanan Terpadu Satu Pintu)';
    }
}
