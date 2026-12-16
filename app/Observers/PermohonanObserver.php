<?php

namespace App\Observers;

use App\Models\Permohonan;
use App\Services\GoWhatsappService;

class PermohonanObserver
{
    public function __construct(protected GoWhatsappService $gowa)
    {
    }

    /**
     * Dipicu otomatis saat permohonan baru berhasil disimpan.
     */
    public function created(Permohonan $permohonan): void
    {
        $this->gowa->notifyNewSubmission($permohonan);
    }

    /**
     * Dipicu otomatis saat kolom status permohonan berubah.
     */
    public function updated(Permohonan $permohonan): void
    {
        if ($permohonan->wasChanged('status')) {
            $this->gowa->notifyStatusUpdated($permohonan);
        }
    }
}
