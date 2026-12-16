<?php

namespace App\Services;

use App\Models\Permohonan;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Throwable;

class GoWhatsappService
{
    /**
     * Memeriksa apakah integrasi GoWA diaktifkan di konfigurasi.
     */
    public function isEnabled(): bool
    {
        return (bool) config('gowa.enabled', true) && ! empty(config('gowa.base_url'));
    }

    /**
     * Menormalisasi nomor WhatsApp ke format internasional Indonesia (628xxxxxxxxxx)
     * atau mempertahankan JID (@s.whatsapp.net / @lid) jika sudah berbentuk JID.
     */
    public function formatPhone(string $phone): string
    {
        $trimmed = trim($phone);
        if (str_contains($trimmed, '@')) {
            return $trimmed;
        }

        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62' . substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62' . $digits;
        }

        return $digits;
    }

    /**
     * Membuat HTTP Client dengan Basic Auth & X-Device-Id (GoWA v8+).
     */
    protected function client(?string $overrideDeviceId = null): PendingRequest
    {
        $req = Http::timeout((int) config('gowa.timeout', 15))
            ->acceptJson();

        $user = (string) config('gowa.basic_user', '');
        $pass = (string) config('gowa.basic_pass', '');
        if ($user !== '' || $pass !== '') {
            $req = $req->withBasicAuth($user, $pass);
        }

        $deviceId = trim((string) ($overrideDeviceId ?: config('gowa.device_id', '')));
        if ($deviceId !== '') {
            $req = $req->withHeaders(['X-Device-Id' => $deviceId]);
        }

        return $req;
    }

    /**
     * Mengirim pesan teks via endpoint POST /send/message GoWA.
     */
    public function sendMessage(
        string $phone,
        string $message,
        ?string $idempotencyKey = null,
        ?string $deviceId = null
    ): bool {
        if (! $this->isEnabled()) {
            return false;
        }

        $target = $this->formatPhone($phone);
        if ($target === '') {
            return false;
        }

        try {
            $req = $this->client($deviceId);
            if ($idempotencyKey) {
                $req = $req->withHeaders(['Idempotency-Key' => substr($idempotencyKey, 0, 250)]);
            }

            $response = $req->post(config('gowa.base_url') . '/send/message', [
                'phone'   => $target,
                'message' => $message,
            ]);

            if (! $response->successful()) {
                Log::warning('GoWA sendMessage gagal', [
                    'phone'     => $target,
                    'device_id' => $deviceId,
                    'status'    => $response->status(),
                    'body'      => $response->body(),
                ]);
                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('GoWA sendMessage exception: ' . $e->getMessage(), ['phone' => $target]);
            return false;
        }
    }

    /**
     * Mengirim file dokumen (PDF/Gambar) beserta caption via endpoint POST /send/file GoWA.
     */
    public function sendFile(
        string $phone,
        string $filePath,
        string $fileName,
        string $caption = '',
        ?string $deviceId = null
    ): bool {
        if (! $this->isEnabled() || ! is_file($filePath)) {
            return false;
        }

        $target = $this->formatPhone($phone);
        if ($target === '') {
            return false;
        }

        try {
            $stream = fopen($filePath, 'r');
            if ($stream === false) {
                return false;
            }

            $response = $this->client($deviceId)
                ->attach('file', $stream, $fileName)
                ->post(config('gowa.base_url') . '/send/file', [
                    'phone'   => $target,
                    'caption' => $caption,
                ]);

            if (is_resource($stream)) {
                fclose($stream);
            }

            if (! $response->successful()) {
                Log::warning('GoWA sendFile gagal', [
                    'phone'  => $target,
                    'file'   => $fileName,
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);
                return false;
            }

            return true;
        } catch (Throwable $e) {
            Log::warning('GoWA sendFile exception: ' . $e->getMessage(), ['phone' => $target]);
            return false;
        }
    }

    /**
     * Mengirim notifikasi pengajuan baru + file PDF Tanda Terima Pendaftaran (jika DomPDF tersedia).
     */
    public function notifyNewSubmission(Permohonan $permohonan): void
    {
        $permohonan->loadMissing('layanan');
        $layananNama = $permohonan->layanan->nama ?? '-';
        $seksiLabel  = str_replace('_', ' ', $permohonan->layanan->kategori_seksi ?? 'PTSP');
        $estimasiSla = $permohonan->layanan->estimasi_sla ?? '3 Hari Kerja';
        $lacakUrl    = $this->buildLacakUrl($permohonan);

        $tandaTerimaUrl = URL::temporarySignedRoute(
            'ptsp.tanda-terima',
            now()->addDays(7),
            ['no_tiket' => $permohonan->no_tiket]
        );

        $pesan = "Assalamu'alaikum Wr. Wb.\n"
            . "Yth. *{$permohonan->nama_lengkap}*,\n\n"
            . "Permohonan layanan Anda di *PTSP Kantor Kementerian Agama Kabupaten Nganjuk* telah berhasil terdaftar:\n\n"
            . "• *No. Tiket:* `{$permohonan->no_tiket}`\n"
            . "• *Seksi:* {$seksiLabel}\n"
            . "• *Layanan:* {$layananNama}\n"
            . "• *Estimasi SLA:* {$estimasiSla}\n"
            . "• *Status:* {$permohonan->status_label}\n\n"
            . "Lacak progres kapan saja melalui:\n{$lacakUrl}\n\n"
            . "Unduh Tanda Terima Pendaftaran:\n{$tandaTerimaUrl}\n\n"
            . "_Pesan otomatis PTSP Kemenag Kab. Nganjuk._";

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $tmpPdf = sys_get_temp_dir() . DIRECTORY_SEPARATOR . "Tanda_Terima_{$permohonan->no_tiket}.pdf";
            try {
                $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('ptsp.tanda-terima', [
                    'permohonan'    => $permohonan,
                    'tanggalDaftar' => $permohonan->created_at->format('d-m-Y') . ' (' . $permohonan->created_at->format('H:i') . ' WIB)',
                    'lacakUrl'      => $lacakUrl,
                ])->setPaper('a5', 'landscape');

                file_put_contents($tmpPdf, $pdf->output());

                $sentWithPdf = $this->sendFile(
                    $permohonan->no_wa,
                    $tmpPdf,
                    "Tanda_Terima_{$permohonan->no_tiket}.pdf",
                    $pesan
                );

                @unlink($tmpPdf);

                if ($sentWithPdf) {
                    return;
                }
            } catch (Throwable $e) {
                @unlink($tmpPdf);
                Log::warning('Gagal render PDF Tanda Terima untuk GoWA: ' . $e->getMessage());
            }
        }

        $this->sendMessage($permohonan->no_wa, $pesan);
    }

    /**
     * Mengirim notifikasi WhatsApp otomatis setiap kali petugas memperbarui status permohonan.
     */
    public function notifyStatusUpdated(Permohonan $permohonan): void
    {
        $permohonan->loadMissing('layanan');
        $layananNama = $permohonan->layanan->nama ?? '-';
        $seksiLabel  = str_replace('_', ' ', $permohonan->layanan->kategori_seksi ?? 'PTSP');
        $lacakUrl    = $this->buildLacakUrl($permohonan);

        $statusLabel = $permohonan->status_label;

        $pesan = "Assalamu'alaikum Wr. Wb.\n"
            . "Yth. *{$permohonan->nama_lengkap}*,\n\n"
            . "Terdapat pembaruan status pada permohonan layanan Anda di *PTSP Kemenag Kabupaten Nganjuk*:\n\n"
            . "• *No. Tiket:* `{$permohonan->no_tiket}`\n"
            . "• *Seksi:* {$seksiLabel}\n"
            . "• *Layanan:* {$layananNama}\n"
            . "• *Status Terbaru:* *{$statusLabel}*\n";

        if (! empty($permohonan->catatan_petugas)) {
            $pesan .= "• *Catatan Petugas:* {$permohonan->catatan_petugas}\n";
        }

        if ($permohonan->status === 5) {
            $perbaikanUrl = $this->buildPerbaikanUrl($permohonan->no_tiket);

            $pesan .= "\nSilakan unggah ulang berkas perbaikan melalui tautan berikut:\n{$perbaikanUrl}\n";
        } else {
            $pesan .= "\nPantau progres lengkap di:\n{$lacakUrl}\n";
        }

        $pesan .= "\n_Pesan otomatis PTSP Kemenag Kab. Nganjuk._";

        $hasilPath = $permohonan->dokumen_hasil_path ?? null;
        if (
            $permohonan->status === 4
            && ! empty($hasilPath)
            && Storage::disk('public')->exists($hasilPath)
        ) {
            $fullPath = Storage::disk('public')->path($hasilPath);
            $fileName = $permohonan->dokumen_hasil_name ?: basename($fullPath);
            if ($this->sendFile($permohonan->no_wa, $fullPath, $fileName, $pesan)) {
                return;
            }
        }

        $this->sendMessage($permohonan->no_wa, $pesan);
    }

    /**
     * Membuat tautan pelacakan langsung berisi parameter ?lacak=NO_TIKET&no_wa=NO_HP
     * agar modal lacak langsung terbuka dan memproses hasil saat diklik dari WhatsApp.
     */
    public function buildLacakUrl(Permohonan $permohonan): string
    {
        $query = http_build_query([
            'lacak' => $permohonan->no_tiket,
            'no_wa' => $permohonan->no_wa,
        ]);

        return route('ptsp.beranda') . '?' . $query;
    }

    /**
     * Membuat tautan Form Perbaikan bertanda tangan digital (temporary signed URL)
     * lengkap dengan versi timestamp (?v=...) agar tautan langsung terkunci
     * setelah pemohon mengirim berkas perbaikan.
     */
    public function buildPerbaikanUrl(string $noTiket): string
    {
        $ticket     = trim($noTiket);
        $permohonan = Permohonan::where('no_tiket', $ticket)->first();
        $version    = $permohonan?->updated_at?->timestamp;

        $params = ['no_tiket' => $ticket];
        if ($version !== null) {
            $params['v'] = $version;
        }

        if (Route::has('ptsp.perbaikan')) {
            return URL::temporarySignedRoute(
                'ptsp.perbaikan',
                now()->addDays(7),
                $params
            );
        }

        foreach (Route::getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true)) {
                continue;
            }
            $uri = ltrim($route->uri(), '/');
            if (preg_match('#^perbaikan/\{([^}]+)\}$#', $uri, $m)) {
                $routeName = $route->getName();
                $paramName = trim($m[1], '?');
                if (! empty($routeName)) {
                    $routeParams = [$paramName => $ticket];
                    if ($version !== null) {
                        $routeParams['v'] = $version;
                    }
                    return URL::temporarySignedRoute(
                        $routeName,
                        now()->addDays(7),
                        $routeParams
                    );
                }
            }
        }

        $baseUrl   = url('/perbaikan/' . urlencode($ticket));
        $query     = ['expires' => now()->addDays(7)->getTimestamp()];
        if ($version !== null) {
            $query['v'] = $version;
        }
        $toSign    = $baseUrl . '?' . http_build_query($query);
        $signature = hash_hmac('sha256', $toSign, (string) config('app.key'));

        return $toSign . '&signature=' . $signature;
    }
}
