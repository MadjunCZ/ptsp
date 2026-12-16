<?php

namespace App\Http\Controllers;

use App\Models\Permohonan;
use App\Services\GoWhatsappService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GoWhatsappWebhookController extends Controller
{
    public function handle(Request $request, GoWhatsappService $gowa): JsonResponse
    {
        // Verifikasi HMAC SHA256 jika GOWA_WEBHOOK_SECRET diisi
        $secret = (string) config('gowa.webhook_secret', '');
        if ($secret !== '') {
            $signature = (string) $request->header('X-Hub-Signature-256', '');
            $expected  = 'sha256=' . hash_hmac('sha256', $request->getContent(), $secret);
            if (! hash_equals($expected, $signature)) {
                return response()->json(['status' => 'invalid signature'], 401);
            }
        }

        $payload = $request->all();
        $from    = (string) ($payload['from'] ?? $payload['sender_id'] ?? $payload['payload']['from'] ?? '');
        $text    = trim((string) (
            $payload['message']['text']
            ?? $payload['message']['conversation']
            ?? $payload['payload']['body']
            ?? $payload['text']
            ?? ''
        ));

        // Abaikan pesan grup atau pesan kosong
        if ($from === '' || str_ends_with($from, '@g.us') || $text === '') {
            return response()->json(['status' => 'ignored']);
        }

        // Tangkap pola nomor tiket PTSP-NGJ-YYYY-XXXX (misal: "CEK PTSP-NGJ-2026-4821")
        if (preg_match('/(PTSP-NGJ-\d{4}-\d{4})/i', $text, $matches)) {
            $ticket = strtoupper($matches[1]);
            $permohonan = Permohonan::with('layanan')->where('no_tiket', $ticket)->first();

            if (! $permohonan) {
                $gowa->sendMessage(
                    $from,
                    "Nomor tiket *{$ticket}* tidak ditemukan pada sistem PTSP Kemenag Kab. Nganjuk. Pastikan format tiket benar (contoh: *CEK PTSP-NGJ-2026-4821*)."
                );
                return response()->json(['status' => 'ticket_not_found']);
            }

            $seksi  = str_replace('_', ' ', $permohonan->layanan->kategori_seksi ?? 'PTSP');
            $status = $permohonan->status === 'Dalam Proses (Seksi)'
                ? "Dalam Proses (Seksi {$seksi})"
                : $permohonan->status;

            $reply = "*INFO STATUS LAYANAN PTSP KEMENAG NGANJUK*\n\n"
                . "• *No. Tiket:* `{$permohonan->no_tiket}`\n"
                . "• *Pemohon:* {$permohonan->nama_lengkap}\n"
                . "• *Layanan:* " . ($permohonan->layanan->nama ?? '-') . "\n"
                . "• *Status:* *{$status}*\n"
                . "• *Diperbarui:* " . $permohonan->updated_at->format('d-m-Y H:i') . " WIB\n"
                . (! empty($permohonan->catatan_petugas) ? "• *Catatan:* {$permohonan->catatan_petugas}\n" : '')
                . "\nDetail lengkap: " . route('ptsp.beranda') . '?lacak=' . urlencode($permohonan->no_tiket);

            $gowa->sendMessage($from, $reply);
            return response()->json(['status' => 'replied']);
        }

        return response()->json(['status' => 'ok']);
    }
}
