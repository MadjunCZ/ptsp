<?php

namespace App\Support;

use Illuminate\Support\Facades\URL;

class SecureFileUrl
{
    /**
     * Durasi masa berlaku tautan file (menit) saat dibuka melalui web.
     */
    public const TTL_MINUTES = 30;

    /**
     * Membuat tautan pratinjau (inline) bertanda tangan dengan masa berlaku terbatas
     * dan judul tampilan sesuai label dokumen.
     */
    public static function preview(?string $path, ?string $label = null, int $minutes = self::TTL_MINUTES): string
    {
        return self::make($path, false, $minutes, null, $label);
    }

    /**
     * Membuat tautan unduh (attachment) bertanda tangan dengan masa berlaku terbatas.
     */
    public static function download(?string $path, ?string $filename = null, int $minutes = self::TTL_MINUTES, ?string $label = null): string
    {
        return self::make($path, true, $minutes, $filename, $label);
    }

    /**
     * Menghasilkan Temporary Signed URL menuju route `ptsp.file.akses`.
     */
    public static function make(
        ?string $path,
        bool $download = false,
        int $minutes = self::TTL_MINUTES,
        ?string $filename = null,
        ?string $label = null
    ): string {
        $cleanPath = ltrim(str_replace('\\', '/', trim((string) $path)), '/');
        if ($cleanPath === '' || str_contains($cleanPath, '..')) {
            return '#';
        }

        $resolvedLabel = $label !== null ? trim(preg_replace('/\s+/', ' ', $label) ?? '') : '';
        if ($resolvedLabel === '') {
            $resolvedLabel = self::lookupLabelFromDatabase($cleanPath);
        }

        $params = [
            'p' => base64_encode($cleanPath),
        ];

        if ($download) {
            $params['dl'] = '1';
        }

        if ($filename !== null && trim($filename) !== '') {
            $params['fn'] = basename(str_replace('\\', '/', trim($filename)));
        }

        if ($resolvedLabel !== '') {
            $params['lbl'] = $resolvedLabel;
        }

        return URL::temporarySignedRoute(
            'ptsp.file.akses',
            now()->addMinutes(max(1, $minutes)),
            $params
        );
    }

    /**
     * Mencari label dokumen dari tabel permohonans berdasarkan path file
     * apabila pemanggil belum mengirimkan parameter $label secara eksplisit.
     */
    public static function lookupLabelFromDatabase(string $cleanPath): string
    {
        static $pathToLabelMap = null;

        try {
            if ($pathToLabelMap === null) {
                $pathToLabelMap = [];
                if (\Illuminate\Support\Facades\Schema::hasTable('permohonans')) {
                    $rows = \Illuminate\Support\Facades\DB::table('permohonans')
                        ->select(['dokumen_paths', 'dokumen_hasil_path', 'dokumen_hasil_name'])
                        ->get();

                    foreach ($rows as $row) {
                        $hasilPath = ltrim(str_replace('\\', '/', trim((string) ($row->dokumen_hasil_path ?? ''))), '/');
                        if ($hasilPath !== '') {
                            $hasilName = trim((string) ($row->dokumen_hasil_name ?? ''));
                            $pathToLabelMap[$hasilPath] = $hasilName !== '' ? $hasilName : 'Dokumen Hasil Layanan';
                        }

                        $docs = json_decode((string) ($row->dokumen_paths ?? '[]'), true);
                        if (is_array($docs)) {
                            foreach ($docs as $doc) {
                                if (! is_array($doc)) {
                                    continue;
                                }
                                $docPath = ltrim(str_replace('\\', '/', trim((string) ($doc['path'] ?? ''))), '/');
                                $docLabel = trim((string) ($doc['label'] ?? ''));
                                if ($docPath !== '' && $docLabel !== '') {
                                    $pathToLabelMap[$docPath] = $docLabel;
                                }
                            }
                        }
                    }
                }
            }

            return $pathToLabelMap[$cleanPath] ?? '';
        } catch (\Throwable) {
            return '';
        }
    }
}
