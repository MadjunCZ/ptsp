<?php

namespace App\Http\Controllers;

use App\Models\Permohonan;
use App\Services\GoWhatsappService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class GoWhatsappWebhookController extends Controller
{
    public function handle(Request $request, GoWhatsappService $gowa): JsonResponse
    {
        if ($request->isMethod('get')) {
            return response()->json([
                'status'  => 'ready',
                'service' => 'PTSP Kemenag Nganjuk GoWA Webhook',
            ]);
        }

        $secret = trim((string) config('gowa.webhook_secret', ''));
        if ($secret !== '') {
            $signature = (string) $request->header('X-Hub-Signature-256', '');
            $expected  = 'sha256=' . hash_hmac('sha256', $request->getContent(), $secret);
            if (! hash_equals($expected, $signature)) {
                Log::warning('GoWA Webhook: Signature tidak cocok');
                return response()->json(['status' => 'invalid signature'], 401);
            }
        }

        $payload  = $request->all();
        $event    = strtolower((string) ($payload['event'] ?? 'message'));
        $deviceId = trim((string) ($payload['device_id'] ?? ''));

        if ($event !== 'message') {
            return response()->json(['status' => 'ignored_event', 'event' => $event]);
        }

        $msgData   = is_array($payload['payload'] ?? null) ? $payload['payload'] : $payload;
        $isFromMe  = (bool) ($msgData['is_from_me'] ?? false);
        $isGroup   = (bool) ($msgData['is_group'] ?? false);
        $chatId    = trim((string) ($msgData['chat_id'] ?? ''));
        $from      = trim((string) ($msgData['from'] ?? $payload['from'] ?? $payload['sender_id'] ?? ''));

        if (
            $isFromMe
            || $isGroup
            || str_ends_with($chatId, '@g.us')
            || str_ends_with($from, '@g.us')
            || $chatId === 'status@broadcast'
        ) {
            return response()->json(['status' => 'ignored_sender']);
        }

        $replyTarget = '';
        foreach ([$chatId, $from] as $candidate) {
            if ($candidate !== '' && str_ends_with($candidate, '@s.whatsapp.net')) {
                $replyTarget = $candidate;
                break;
            }
        }
        if ($replyTarget === '') {
            $replyTarget = $chatId !== '' ? $chatId : $from;
        }

        $text = trim((string) (
            $msgData['body']
            ?? $payload['message']['text']
            ?? $payload['message']['conversation']
            ?? $payload['text']
            ?? ''
        ));

        Log::info('GoWA Webhook masuk', [
            'device_id'    => $deviceId,
            'reply_target' => $replyTarget,
            'text'         => $text,
        ]);

        if ($replyTarget === '' || $text === '') {
            return response()->json(['status' => 'empty_message']);
        }

        if (preg_match('/(PTSP-NGJ-\d{4}-[A-Z0-9]+)/i', $text, $matches)) {
            $ticket = strtoupper($matches[1]);
            $permohonan = Permohonan::with('layanan')->where('no_tiket', $ticket)->first();

            if (! $permohonan) {
                $sent = $gowa->sendMessage(
                    $replyTarget,
                    "Nomor tiket *{$ticket}* tidak ditemukan pada sistem PTSP Kemenag Kab. Nganjuk.\nPastikan format kode tiket benar (contoh: *CEK PTSP-NGJ-2026-4832*).",
                    null,
                    $deviceId ?: null
                );
                return response()->json(['status' => 'ticket_not_found', 'replied' => $sent]);
            }

            // Verifikasi nomor WhatsApp pengirim harus sesuai dengan no_wa permohonan
            $senderCandidates = [];
            foreach ([$from, $chatId, (string) ($msgData['sender'] ?? ''), (string) ($payload['sender_id'] ?? '')] as $rawSender) {
                $rawSender = trim($rawSender);
                if ($rawSender === '' || str_ends_with($rawSender, '@lid')) {
                    continue;
                }
                $jidUser = explode('@', $rawSender)[0];
                $jidUser = explode(':', $jidUser)[0];
                $norm = $gowa->formatPhone($jidUser);
                if ($norm !== '') {
                    $senderCandidates[] = $norm;
                }
            }

            $registeredPhone = $gowa->formatPhone((string) $permohonan->no_wa);
            $isPhoneMatched = ! empty($senderCandidates)
                && $registeredPhone !== ''
                && in_array($registeredPhone, $senderCandidates, true);

            if (! $isPhoneMatched) {
                Log::warning('GoWA Webhook: Nomor WA pengirim tidak cocok dengan tiket', [
                    'ticket'     => $ticket,
                    'candidates' => $senderCandidates,
                    'registered' => $registeredPhone,
                ]);

                $sent = $gowa->sendMessage(
                    $replyTarget,
                    "Maaf, nomor WhatsApp Anda tidak sesuai dengan nomor yang terdaftar pada tiket *{$ticket}*.\nDemi keamanan data, pengecekan status hanya dapat dilakukan melalui nomor WhatsApp pemohon yang terdaftar saat pengajuan.",
                    null,
                    $deviceId ?: null
                );
                return response()->json(['status' => 'phone_mismatch', 'replied' => $sent]);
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
                . "\nDetail lengkap: " . $gowa->buildLacakUrl($permohonan);

            $sent = $gowa->sendMessage($replyTarget, $reply, null, $deviceId ?: null);
            return response()->json(['status' => 'replied', 'sent' => $sent]);
        }

        return response()->json(['status' => 'no_keyword']);
    }
}
