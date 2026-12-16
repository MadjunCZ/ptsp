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

// Webhook Go WhatsApp (go-whatsapp-web-multidevice)
Route::match(['get', 'post'], '/api/webhook/gowa', [\App\Http\Controllers\GoWhatsappWebhookController::class, 'handle'])
    ->withoutMiddleware([
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
        \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
    ])
    ->name('gowa.webhook');

// Halaman & Submit Perbaikan Berkas (Tautan Bertanda Tangan Sekali Pakai)
Route::get('/perbaikan/{no_tiket}', [\App\Http\Controllers\PtspController::class, 'perbaikan'])
    ->name('ptsp.perbaikan')
    ->middleware('signed');
Route::post('/perbaikan/{no_tiket}', [\App\Http\Controllers\PtspController::class, 'storePerbaikan'])
    ->name('ptsp.perbaikan.store')
    ->middleware('signed');
