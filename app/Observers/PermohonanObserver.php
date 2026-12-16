<?php

namespace App\Observers;

use App\Models\Permohonan;
use App\Services\GoWhatsappService;

class PermohonanObserver
{
    public function __construct(protected GoWhatsappService $gowa)
    {
    }

    public function created(Permohonan $permohonan): void
    {
        $this->gowa->notifyNewSubmission($permohonan);
    }

    public function updated(Permohonan $permohonan): void
    {
        if ($permohonan->wasChanged('status')) {
            $this->gowa->notifyStatusUpdated($permohonan);
        }
    }
}
