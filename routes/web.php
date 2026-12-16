<?php

use App\Http\Controllers\PtspController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PtspController::class, 'beranda'])->name('ptsp.beranda');
Route::get('/ajukan', [PtspController::class, 'ajukan'])->name('ptsp.ajukan');
Route::post('/ajukan', [PtspController::class, 'storePermohonan'])->name('ptsp.store');
Route::post('/lacak', [PtspController::class, 'lacak'])->name('ptsp.lacak');
Route::get('/panduan', [PtspController::class, 'panduan'])->name('ptsp.panduan');

Route::get('/tanda-terima/{no_tiket}', [PtspController::class, 'tandaTerima'])
    ->name('ptsp.tanda-terima')
    ->middleware('signed');

Route::get('/perbaikan/{no_tiket}', [PtspController::class, 'showPerbaikan'])
    ->name('ptsp.perbaikan.show')
    ->middleware('signed');

Route::post('/perbaikan/{no_tiket}', [PtspController::class, 'submitPerbaikan'])
    ->name('ptsp.perbaikan.submit')
    ->middleware('signed');

Route::get('/unduh-hasil/{no_tiket}', [PtspController::class, 'downloadHasil'])
    ->name('ptsp.hasil.download')
    ->middleware('signed');
// Halaman & Submit Perbaikan Berkas (Tautan Bertanda Tangan Sekali Pakai)
Route::get('/perbaikan/{no_tiket}', [\App\Http\Controllers\PtspController::class, 'perbaikan'])
    ->name('ptsp.perbaikan')
    ->middleware('signed');
Route::post('/perbaikan/{no_tiket}', [\App\Http\Controllers\PtspController::class, 'storePerbaikan'])
    ->name('ptsp.perbaikan.store')
    ->middleware('signed');

// Webhook Go WhatsApp (go-whatsapp-web-multidevice)
Route::match(['get', 'post'], '/api/webhook/gowa', [\App\Http\Controllers\GoWhatsappWebhookController::class, 'handle'])
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
    ])
    ->name('gowa.webhook');

// Akses File Berdurasi (Temporary Signed URL) — PTSP Kemenag Nganjuk
Route::get('/berkas-aman', function (\Illuminate\Http\Request $request) {
    // Validasi tanda tangan (mendukung URL absolut maupun relatif di balik reverse proxy/subfolder)
    abort_unless(
        $request->hasValidSignature() || $request->hasValidSignature(false),
        403,
        'Tautan berkas memerlukan akses resmi melalui portal web PTSP.'
    );

    $encoded = (string) $request->query('p', '');
    $decoded = base64_decode($encoded, true);
    $cleanPath = is_string($decoded) ? ltrim(str_replace('\\', '/', trim($decoded)), '/') : '';

    abort_if(
        $cleanPath === ''
        || str_contains($cleanPath, '..')
        || ! preg_match('#^(dokumen-ptsp|hasil-ptsp)/#', $cleanPath),
        403,
        'Tautan berkas memerlukan akses resmi melalui portal web PTSP.'
    );

    $disk = \Illuminate\Support\Facades\Storage::disk('public');
    abort_unless($disk->exists($cleanPath), 404);

    $fullPath = $disk->path($cleanPath);
    $ext      = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
    $rawParam = (string) $request->query('fn', '');
    $fileName = $rawParam !== '' ? basename(str_replace('\\', '/', $rawParam)) : basename($cleanPath);

    $rawLabel  = (string) $request->query('lbl', '');
    $docTitle  = trim(preg_replace('/\s+/', ' ', strip_tags($rawLabel)) ?? '');
    if ($docTitle === '') {
        $docTitle = \App\Support\SecureFileUrl::lookupLabelFromDatabase($cleanPath);
    }
    if ($docTitle === '') {
        $docTitle = pathinfo($fileName, PATHINFO_FILENAME) ?: 'Dokumen PTSP';
    }

    // Mode unduh langsung (attachment)
    if ($request->query('dl') === '1') {
        return response()->download($fullPath, $fileName, [
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }

    // Mode raw stream untuk <iframe> / <img> di dalam viewer
    if ($request->query('raw') === '1') {
        $inlineName = preg_replace('/[^\w\s.\-()]/u', '_', $docTitle) ?: 'Dokumen';
        if ($ext !== '' && ! str_ends_with(strtolower($inlineName), '.' . $ext)) {
            $inlineName .= '.' . $ext;
        }

        return response()->file($fullPath, [
            'Content-Disposition' => 'inline; filename="' . str_replace('"', '', $inlineName) . '"',
            'Cache-Control'       => 'private, no-store, no-cache, must-revalidate, max-age=0',
            'Pragma'              => 'no-cache',
            'X-Robots-Tag'        => 'noindex, nofollow, noarchive',
        ]);
    }

    // Mode pratinjau halaman viewer agar <title> browser sesuai dengan label dokumen
    $rawParams = $request->query();
    unset($rawParams['signature'], $rawParams['expires']);
    $rawParams['raw'] = '1';

    $expiresAt = \Illuminate\Support\Carbon::createFromTimestamp(
        max(time() + 60, (int) $request->query('expires', time() + 1800))
    );

    $rawSignedUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
        'ptsp.file.akses',
        $expiresAt,
        $rawParams
    );

    $dlParams = $request->query();
    unset($dlParams['signature'], $dlParams['expires'], $dlParams['raw']);
    $dlParams['dl'] = '1';

    $downloadSignedUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
        'ptsp.file.akses',
        $expiresAt,
        $dlParams
    );

    return response()->view('ptsp.file-viewer', [
        'title'       => $docTitle,
        'fileName'    => $fileName,
        'isImage'     => in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true),
        'rawUrl'      => $rawSignedUrl,
        'downloadUrl' => $downloadSignedUrl,
    ])->header('X-Robots-Tag', 'noindex, nofollow, noarchive');
})->name('ptsp.file.akses');

// Blokir akses langsung tanpa tanda tangan URL ke dokumen-ptsp & hasil-ptsp
Route::get('/storage/{path}', function (string $path) {
    $clean = ltrim(str_replace('\\', '/', $path), '/');
    abort_if(
        str_contains($clean, '..') || preg_match('#^(dokumen-ptsp|hasil-ptsp)/#', $clean),
        403,
        'Tautan berkas memerlukan akses resmi melalui portal web PTSP.'
    );

    $disk = \Illuminate\Support\Facades\Storage::disk('public');
    abort_unless($disk->exists($clean), 404);

    return response()->file($disk->path($clean), [
        'X-Robots-Tag' => 'noindex, nofollow, noarchive',
    ]);
})->where('path', '.*')->name('ptsp.file.storage-guard');
