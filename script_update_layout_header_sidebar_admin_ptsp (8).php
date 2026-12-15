<?php

declare(strict_types=1);

/**
 * ============================================================================
 * SCRIPT PATCH RINGKAS — LAYOUT, HEADER, SIDEBAR & PADDING PTSP NGANJUK
 * ============================================================================
 * Cara pakai:
 *   1. Simpan file ini di root proyek Laravel:
 *      C:\laragon\www\ptsp-nganjuk\update_padding_ptsp.php
 *   2. Jalankan perintah:
 *      php update_padding_ptsp.php
 *   3. Hard refresh browser (Ctrl + Shift + R).
 * ============================================================================
 */

$basePath = getcwd();
if (! $basePath || ! file_exists($basePath . DIRECTORY_SEPARATOR . 'artisan')) {
    fwrite(STDERR, "[ERROR] Jalankan script ini dari folder root proyek Laravel (yang memiliki file artisan).\n");
    exit(1);
}

echo "\n==============================================================\n";
echo "  PATCH HEADER, SIDEBAR & PADDING — PTSP KEMENAG NGANJUK\n";
echo "==============================================================\n\n";

$updatedFiles = [];

/**
 * Helper: Memastikan direktori tersedia lalu menulis file dengan aman.
 */
function safeWriteFile(string $path, string $content): void
{
    $dir = dirname($path);
    if (! is_dir($dir)) {
        if (! mkdir($dir, 0755, true) && ! is_dir($dir)) {
            throw new RuntimeException("Gagal membuat direktori: {$dir}");
        }
    }
    if (file_put_contents($path, $content) === false) {
        throw new RuntimeException("Gagal menulis file: {$path}");
    }
}

/**
 * Helper: Menulis file PHP dengan verifikasi sintaks otomatis (php -l)
 * dan rollback jika terdeteksi kesalahan sintaks.
 */
function safeWritePhpWithLint(string $path, string $newContent): bool
{
    $backup = file_exists($path) ? file_get_contents($path) : null;
    safeWriteFile($path, $newContent);

    if (function_exists('exec')) {
        $output = [];
        $exitCode = 0;
        exec('php -l ' . escapeshellarg($path) . ' 2>&1', $output, $exitCode);
        if ($exitCode !== 0) {
            if ($backup !== null) {
                file_put_contents($path, $backup);
            }
            throw new RuntimeException("Gagal validasi sintaks pada {$path}: " . implode(' ', $output));
        }
    }

    return true;
}

try {
    // ------------------------------------------------------------------------
    // 1. BUAT PARTIAL BLADE HEADER & SIDEBAR ADMIN SESUAI TEMPLATE
    // ------------------------------------------------------------------------
    $partials = [
        // 1a. Brand Logo di pojok kiri atas Sidebar (Logo Kemenag + Admin PTSP)
        'resources/views/filament/partials/brand-logo.blade.php' => <<<'BLADE'
@php
    $logoUrl = file_exists(public_path('images/logo-kemenag.webp'))
        ? asset('images/logo-kemenag.webp')
        : (file_exists(public_path('images/logo-kemenag.png'))
            ? asset('images/logo-kemenag.png')
            : (file_exists(public_path('images/logo-kemenag.svg'))
                ? asset('images/logo-kemenag.svg')
                : null));
@endphp
<div class="ptsp-brand-wrap" style="display:flex;align-items:center;gap:10px;line-height:1.15;">
    @if ($logoUrl)
        <img
            src="{{ $logoUrl }}"
            alt="Logo Kemenag"
            style="width:34px;height:34px;object-fit:contain;flex-shrink:0;"
        />
    @else
        <div style="width:34px;height:34px;border-radius:10px;background:#047857;color:#fbbf24;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:14px;flex-shrink:0;">
            P
        </div>
    @endif
    <div
        class="ptsp-brand-text"
        x-data="{ isDesktop: window.innerWidth >= 1024 }"
        x-on:resize.window="isDesktop = window.innerWidth >= 1024"
        x-show="!isDesktop || !$store.sidebar || $store.sidebar.isOpen"
        style="min-width:0;"
    >
        <span style="display:block;font-size:14px;font-weight:800;color:#0f172a;letter-spacing:-0.01em;white-space:nowrap;">Admin PTSP</span>
        <span style="display:block;font-size:11px;font-weight:600;color:#047857;white-space:nowrap;">Kemenag Nganjuk</span>
    </div>
</div>
BLADE,

        // 1b. Judul & Subjudul Halaman Dinamis di sisi kiri Topbar Header
        'resources/views/filament/partials/topbar-title.blade.php' => <<<'BLADE'
@php
    $path = trim(request()->path(), '/');
    $meta = match (true) {
        str_contains($path, 'permohonan-masuk') => [
            'title' => 'Permohonan Masuk',
            'sub'   => 'Verifikasi berkas, kelola perbaikan, perbarui 5 status layanan, dan unggah dokumen tindak lanjut.',
        ],
        str_contains($path, 'master-layanan') => [
            'title' => 'Master Layanan',
            'sub'   => 'Tambah, ubah, atur syarat/SOP, dan aktifkan/nonaktifkan jenis layanan portal publik.',
        ],
        str_contains($path, 'laporan-statistik') => [
            'title' => 'Laporan & Statistik',
            'sub'   => 'Analisis grafik tren harian, status, seksi tujuan, serta jenis layanan dengan ekspor CSV.',
        ],
        str_contains($path, 'role-permission') => [
            'title' => 'Role & Permission',
            'sub'   => 'Atur preset hak akses untuk Super Admin, PTSP, Operator Seksi, dan Pimpinan.',
        ],
        str_contains($path, 'users') => [
            'title' => 'Manajemen User',
            'sub'   => 'Kelola akun petugas, unit seksi, serta penetapan role akses.',
        ],
        default => [
            'title' => 'Dashboard',
            'sub'   => 'Ringkasan performa layanan, distribusi per seksi, dan aktivitas permohonan terbaru.',
        ],
    };
@endphp
<div class="ptsp-topbar-title-box" style="display:flex;flex-direction:column;min-width:0;margin-left:6px;padding-left:12px;border-left:1px solid #e2e8f0;">
    <span class="ptsp-topbar-heading" style="font-size:15px;font-weight:800;color:#0f172a;line-height:1.2;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
        {{ $meta['title'] }}
    </span>
    <span class="ptsp-topbar-sub" style="font-size:11px;font-weight:500;color:#64748b;line-height:1.25;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:460px;">
        {{ $meta['sub'] }}
    </span>
</div>
BLADE,

        // 1c. Lencana Nama Petugas + Role aktif di sisi kanan Topbar Header
        'resources/views/filament/partials/topbar-user-pill.blade.php' => <<<'BLADE'
@auth
@php
    $user = auth()->user();
    $roleName = method_exists($user, 'getRoleNames') ? ($user->getRoleNames()->first() ?? 'Petugas') : 'Petugas';
    $seksiInfo = ! empty($user->seksi) ? str_replace('_', ' ', $user->seksi) : null;
@endphp
<div class="ptsp-topbar-user-pill" style="display:inline-flex;align-items:center;gap:7px;padding:5px 12px;border-radius:9999px;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;font-size:11.5px;font-weight:700;margin-left:auto;white-space:nowrap;">
    <span style="width:7px;height:7px;border-radius:9999px;background:#10b981;flex-shrink:0;"></span>
    <span>{{ $user->name }}</span>
    <span style="color:#059669;font-weight:800;font-size:10.5px;padding-left:6px;border-left:1px solid #a7f3d0;">
        {{ $roleName }}@if ($roleName === 'Operator Seksi' && $seksiInfo) &bull; {{ $seksiInfo }} @endif
    </span>
</div>
@endauth
BLADE,

        // 1d. Footer Sidebar: Kembali ke Portal Publik & Tombol Keluar (Logout)
        'resources/views/filament/partials/sidebar-footer.blade.php' => <<<'BLADE'
<div class="ptsp-sidebar-footer-box" style="padding:10px 12px;border-top:1px solid #e2e8f0;display:flex;flex-direction:column;gap:6px;background:#ffffff;">
    <a
        href="{{ url('/') }}"
        class="ptsp-sf-link"
        style="display:flex;align-items:center;gap:8px;width:100%;padding:8px 12px;border-radius:10px;font-size:12px;font-weight:700;color:#475569;text-decoration:none;transition:background .15s,color .15s;"
    >
        <span style="font-size:13px;line-height:1;">&larr;</span>
        <span class="ptsp-sf-label">Kembali ke Portal Publik</span>
    </a>
    <form method="POST" action="{{ filament()->getLogoutUrl() }}" style="margin:0;width:100%;">
        @csrf
        <button
            type="submit"
            class="ptsp-sf-logout"
            style="display:flex;align-items:center;gap:8px;width:100%;padding:8px 12px;border-radius:10px;border:none;font-size:12px;font-weight:700;color:#be123c;background:#fff1f2;cursor:pointer;text-align:left;transition:background .15s;"
        >
            <svg style="width:14px;height:14px;flex-shrink:0;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
            </svg>
            <span class="ptsp-sf-label">Keluar (Logout)</span>
        </button>
    </form>
</div>
BLADE,
    ];

    foreach ($partials as $relPath => $content) {
        safeWriteFile($basePath . DIRECTORY_SEPARATOR . $relPath, $content . "\n");
        $updatedFiles[] = $relPath;
        echo "[OK] {$relPath} ditulis.\n";
    }

    // ------------------------------------------------------------------------
    // 2. TULIS ULANG app/Providers/Filament/AdminPanelProvider.php SECARA BERSIH
    //    (Menghindari bug regex pada closure ->brandLogo(fn (): ...))
    // ------------------------------------------------------------------------
    $providerPath = $basePath . DIRECTORY_SEPARATOR . 'app/Providers/Filament/AdminPanelProvider.php';
    $existingProvider = file_exists($providerPath) ? (file_get_contents($providerPath) ?: '') : '';

    // Deteksi halaman Login kustom yang ada di proyek
    $loginCall = '->login()';
    if (file_exists($basePath . DIRECTORY_SEPARATOR . 'app/Filament/Pages/Auth/AdminLogin.php')) {
        $loginCall = '->login(\App\Filament\Pages\Auth\AdminLogin::class)';
    } elseif (file_exists($basePath . DIRECTORY_SEPARATOR . 'app/Filament/Pages/Auth/Login.php')) {
        $loginCall = '->login(\App\Filament\Pages\Auth\Login::class)';
    }

    // Deteksi halaman Dashboard kustom jika ada
    $dashboardClass = file_exists($basePath . DIRECTORY_SEPARATOR . 'app/Filament/Pages/Dashboard.php')
        ? '\App\Filament\Pages\Dashboard::class'
        : 'Dashboard::class';

    // Deteksi logo favicon yang tersedia di public/images
    $faviconLine = '';
    foreach (['images/logo-kemenag.webp', 'images/logo-kemenag.png', 'images/logo-kemenag.svg'] as $imgRel) {
        if (file_exists($basePath . DIRECTORY_SEPARATOR . 'public/' . $imgRel)) {
            $faviconLine = "\n            ->favicon(asset('{$imgRel}'))";
            break;
        }
    }

    // Deteksi middleware AuthenticateSession bawaan Filament
    $hasAuthSession = file_exists($basePath . DIRECTORY_SEPARATOR . 'vendor/filament/filament/src/Http/Middleware/AuthenticateSession.php');
    $authSessionUse = $hasAuthSession ? "use Filament\\Http\\Middleware\\AuthenticateSession;\n" : '';
    $authSessionItem = $hasAuthSession ? "                AuthenticateSession::class,\n" : '';

    // Pertahankan plugin FilamentShield jika sebelumnya memang terdaftar
    $pluginsBlock = str_contains($existingProvider, 'FilamentShieldPlugin')
        ? "\n            ->plugins([\n                \\BezhanSalleh\\FilamentShield\\FilamentShieldPlugin::make(),\n            ])"
        : '';

    $providerTemplate = <<<'PHP'
<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
__AUTH_SESSION_USE__use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            __LOGIN_CALL__
            ->brandName('PTSP Kemenag Nganjuk')
            ->brandLogo(fn () => view('filament.partials.brand-logo'))
            ->brandLogoHeight('2.25rem')__FAVICON_LINE__
            ->colors([
                'primary' => Color::Emerald,
                'warning' => Color::Amber,
            ])
            ->font('Inter')
            ->maxContentWidth(Width::Full)
            ->sidebarWidth('16rem')
            ->sidebarCollapsibleOnDesktop()
            ->userMenu(false)
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn () => view('filament.custom-theme'),
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_LOGO_AFTER,
                fn () => view('filament.partials.topbar-title'),
            )
            ->renderHook(
                PanelsRenderHook::TOPBAR_END,
                fn () => view('filament.partials.topbar-user-pill'),
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_FOOTER,
                fn () => view('filament.partials.sidebar-footer'),
            )__PLUGINS_BLOCK__
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([
                __DASHBOARD_CLASS__,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
__AUTH_SESSION_ITEM__                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
PHP;

    $cleanProviderCode = str_replace(
        [
            '__AUTH_SESSION_USE__',
            '__LOGIN_CALL__',
            '__FAVICON_LINE__',
            '__PLUGINS_BLOCK__',
            '__DASHBOARD_CLASS__',
            '__AUTH_SESSION_ITEM__',
        ],
        [
            $authSessionUse,
            $loginCall,
            $faviconLine,
            $pluginsBlock,
            $dashboardClass,
            $authSessionItem,
        ],
        $providerTemplate
    );

    safeWriteFile($providerPath, $cleanProviderCode . "\n");
    $updatedFiles[] = 'app/Providers/Filament/AdminPanelProvider.php';
    echo "[OK] AdminPanelProvider.php ditulis ulang dengan bersih.\n";

    if (function_exists('passthru')) {
        passthru('php -l ' . escapeshellarg($providerPath));
    }

    // ------------------------------------------------------------------------
    // 3. UPDATE resources/views/filament/custom-theme.blade.php
    //    Selaraskan Styling Header (Topbar), Sidebar & Konten Padat Filament v5
    // ------------------------------------------------------------------------
    $themePath = $basePath . DIRECTORY_SEPARATOR . 'resources/views/filament/custom-theme.blade.php';
    $markerStart = '<!-- PTSP_COMPACT_LAYOUT_START -->';
    $markerEnd   = '<!-- PTSP_COMPACT_LAYOUT_END -->';

    $compactAdminCss = <<<'HTML'
<!-- PTSP_COMPACT_LAYOUT_START -->
<style id="ptsp-compact-layout-css">
    /* =====================================================================
     * 1. HEADER (TOPBAR) & SIDEBAR ADMIN — IDENTIK TEMPLATE PTSP NGANJUK
     * ===================================================================== */
    html:not(.dark) body.fi-body {
        background-color: #f1f5f9 !important;
        font-family: 'Inter', system-ui, -apple-system, sans-serif !important;
    }

    /* Topbar Header (h-14 / 56px, putih bersih, border bawah slate-200) */
    html body.fi-body .fi-topbar,
    html body.fi-body .fi-topbar > nav {
        height: 3.5rem !important;
        min-height: 3.5rem !important;
        padding-inline: 0.85rem !important;
        box-shadow: none !important;
    }
    html body.fi-body .fi-topbar-start {
        display: flex !important;
        align-items: center !important;
        gap: 0.5rem !important;
    }
    /* Urutan Topbar Kiri: 1. Logo -> 2. Tombol Collapse Sidebar -> 3. Topbar Heading */
    html body.fi-body .fi-topbar-start > a,
    html body.fi-body .fi-topbar-start > .fi-logo,
    html body.fi-body .fi-topbar-start > .ptsp-brand-wrap,
    html body.fi-body .fi-topbar > nav > a:has(.ptsp-brand-wrap) {
        order: 1 !important;
        flex-shrink: 0 !important;
    }
    html body.fi-body .fi-topbar-start > .fi-topbar-collapse-sidebar-btn-ctn,
    html body.fi-body .fi-topbar-start > .fi-topbar-open-sidebar-btn,
    html body.fi-body .fi-topbar-start > .fi-topbar-close-sidebar-btn,
    html body.fi-body .fi-topbar-start > button,
    html body.fi-body .fi-topbar-start > .fi-icon-btn,
    html body.fi-body .fi-topbar > nav > button.fi-icon-btn {
        order: 2 !important;
        margin-left: 0.45rem !important;
        flex-shrink: 0 !important;
    }
    html body.fi-body .fi-topbar-start > .ptsp-topbar-title-box,
    html body.fi-body .fi-topbar-title-box {
        order: 3 !important;
        margin-left: 0.25rem !important;
    }
    html:not(.dark) body.fi-body .fi-topbar,
    html:not(.dark) body.fi-body .fi-topbar > nav {
        background-color: #ffffff !important;
        border-bottom: 1px solid #e2e8f0 !important;
    }

    /* Hapus/sembunyikan tombol avatar User Menu bawaan Filament */
    html body.fi-body .fi-user-menu,
    html body.fi-body .fi-user-menu-trigger {
        display: none !important;
    }

    /* Sidebar Container (w-64 / 256px, putih bersih, border kanan slate-200) */
    html:not(.dark) body.fi-body .fi-sidebar {
        background-color: #ffffff !important;
        border-right: 1px solid #e2e8f0 !important;
        box-shadow: none !important;
    }

    /* Header Brand di atas Sidebar (sejajar persis 3.5rem dengan Topbar) */
    html body.fi-body .fi-sidebar-header {
        height: 3.5rem !important;
        min-height: 3.5rem !important;
        padding-inline: 1rem !important;
        box-shadow: none !important;
    }
    html:not(.dark) body.fi-body .fi-sidebar-header {
        background-color: #ffffff !important;
        border-bottom: 1px solid #e2e8f0 !important;
    }

    /* Area Navigasi Sidebar */
    html body.fi-body .fi-sidebar-nav {
        padding: 0.75rem !important;
        gap: 0.35rem !important;
        row-gap: 0.35rem !important;
    }
    html body.fi-body .fi-sidebar-nav-groups {
        gap: 0.65rem !important;
        row-gap: 0.65rem !important;
    }
    html body.fi-body .fi-sidebar-group-items {
        gap: 0.25rem !important;
        row-gap: 0.25rem !important;
    }
    html body.fi-body .fi-sidebar-group-btn,
    html body.fi-body .fi-sidebar-group-label {
        font-size: 10.5px !important;
        font-weight: 800 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.06em !important;
        color: #94a3b8 !important;
        padding-block: 0.25rem !important;
    }

    /* Item Menu Sidebar (Rounded-XL, Emerald aktif seperti template) */
    html body.fi-body .fi-sidebar-item-btn,
    html body.fi-body .fi-sidebar-item-button {
        border-radius: 0.75rem !important;
        padding: 0.55rem 0.75rem !important;
        font-size: 0.8125rem !important;
        transition: background-color 0.15s ease, color 0.15s ease !important;
    }
    html:not(.dark) body.fi-body .fi-sidebar-item:not(.fi-active) .fi-sidebar-item-btn,
    html:not(.dark) body.fi-body .fi-sidebar-item:not(.fi-active) .fi-sidebar-item-button {
        color: #475569 !important;
        font-weight: 500 !important;
    }
    html:not(.dark) body.fi-body .fi-sidebar-item:not(.fi-active) .fi-sidebar-item-btn:hover,
    html:not(.dark) body.fi-body .fi-sidebar-item:not(.fi-active) .fi-sidebar-item-button:hover {
        background-color: #f1f5f9 !important;
        color: #0f172a !important;
    }
    html:not(.dark) body.fi-body .fi-sidebar-item.fi-active .fi-sidebar-item-btn,
    html:not(.dark) body.fi-body .fi-sidebar-item.fi-active .fi-sidebar-item-button,
    html:not(.dark) body.fi-body .fi-sidebar-item-active .fi-sidebar-item-btn,
    html:not(.dark) body.fi-body .fi-sidebar-item-active .fi-sidebar-item-button {
        background-color: #ecfdf5 !important;
        color: #065f46 !important;
        font-weight: 700 !important;
        box-shadow: inset 0 0 0 1px #d1fae5 !important;
    }
    html:not(.dark) body.fi-body .fi-sidebar-item.fi-active .fi-sidebar-item-label,
    html:not(.dark) body.fi-body .fi-sidebar-item-active .fi-sidebar-item-label {
        color: #065f46 !important;
        font-weight: 700 !important;
    }
    html:not(.dark) body.fi-body .fi-sidebar-item.fi-active .fi-sidebar-item-icon,
    html:not(.dark) body.fi-body .fi-sidebar-item-active .fi-sidebar-item-icon {
        color: #047857 !important;
    }

    /* Badge angka pada Sidebar */
    html body.fi-body .fi-sidebar-item .fi-badge {
        border-radius: 9999px !important;
        font-size: 10px !important;
        font-weight: 800 !important;
        padding: 1px 7px !important;
    }

    /* Hover tombol Footer Sidebar */
    .ptsp-sf-link:hover {
        background: #f1f5f9 !important;
        color: #0f172a !important;
    }
    .ptsp-sf-logout:hover {
        background: #ffe4e6 !important;
    }

    /* Responsif Topbar Title & User Pill pada layar kecil */
    @media (max-width: 1023px) {
        .ptsp-topbar-sub {
            display: none !important;
        }
    }
    @media (max-width: 767px) {
        .ptsp-topbar-title-box,
        .ptsp-topbar-user-pill {
            display: none !important;
        }
    }
    /* Sembunyikan teks brand & label footer saat sidebar dalam mode collapsed (desktop) */
    @media (min-width: 1024px) {
        html body.fi-body:has(.fi-sidebar:not(.fi-sidebar-open)) .ptsp-brand-text,
        .fi-sidebar:not(.fi-sidebar-open) ~ * .ptsp-brand-text,
        .fi-sidebar:not(.fi-sidebar-open) .ptsp-brand-text {
            display: none !important;
        }
        html body.fi-body:has(.fi-sidebar:not(.fi-sidebar-open)) .ptsp-brand-wrap {
            gap: 0 !important;
        }
    }
    .fi-sidebar:not(.fi-sidebar-open) .ptsp-sf-label {
        display: none !important;
    }
    .fi-sidebar:not(.fi-sidebar-open) .ptsp-sidebar-footer-box {
        padding: 8px 6px !important;
        align-items: center !important;
    }
    .fi-sidebar:not(.fi-sidebar-open) .ptsp-sf-link,
    .fi-sidebar:not(.fi-sidebar-open) .ptsp-sf-logout {
        justify-content: center !important;
        padding-inline: 0 !important;
        width: 36px !important;
        height: 36px !important;
    }

    /* =====================================================================
     * 2. OVERRIDE MARGIN, MAX-WIDTH & PADDING KONTEN — FILAMENT v5 / v4 / v3
     * ===================================================================== */
    html body.fi-body .fi-main-ctn {
        padding-inline: 0 !important;
        margin-inline: 0 !important;
    }

    html body.fi-body main.fi-main:not(.fi-simple-main),
    html body.fi-body .fi-main:not(.fi-simple-main),
    html body.fi-body .fi-main.fi-width-7xl,
    html body.fi-body .fi-main[class*="fi-width-"],
    html body.fi-body .fi-main.max-w-7xl {
        max-width: 100% !important;
        width: 100% !important;
        margin-left: 0 !important;
        margin-right: 0 !important;
        margin-inline: 0 !important;
        padding-top: 0.4rem !important;
        padding-bottom: 0.65rem !important;
        padding-left: 0.6rem !important;
        padding-right: 0.6rem !important;
        padding-inline: 0.6rem !important;
        padding-block: 0.4rem 0.65rem !important;
    }

    @media (min-width: 1024px) {
        html body.fi-body main.fi-main:not(.fi-simple-main),
        html body.fi-body .fi-main:not(.fi-simple-main),
        html body.fi-body .fi-main.fi-width-7xl,
        html body.fi-body .fi-main[class*="fi-width-"],
        html body.fi-body .fi-main.max-w-7xl {
            padding-left: 0.75rem !important;
            padding-right: 0.75rem !important;
            padding-inline: 0.75rem !important;
        }
    }

    /* Rapatkan header halaman & wrapper konten Filament v5 */
    html body.fi-body .fi-page,
    html body.fi-body .fi-page-main,
    html body.fi-body .fi-page-header-main-ctn,
    html body.fi-body .fi-page > section {
        max-width: 100% !important;
        margin: 0 !important;
        padding-top: 0.15rem !important;
        padding-bottom: 0.4rem !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
        padding-inline: 0 !important;
        padding-block: 0.15rem 0.4rem !important;
        gap: 0.55rem !important;
        row-gap: 0.55rem !important;
    }

    html body.fi-body .fi-page-content {
        margin: 0 !important;
        padding: 0 !important;
        gap: 0.55rem !important;
        row-gap: 0.55rem !important;
    }

    html body.fi-body .fi-header {
        margin: 0 !important;
        padding: 0.1rem 0 0.25rem 0 !important;
        gap: 0.35rem !important;
    }

    html body.fi-body .fi-header-heading {
        font-size: 1.05rem !important;
        line-height: 1.4rem !important;
        font-weight: 800 !important;
    }

    /* Rapatkan Widget Dashboard, Section & Tabel Filament */
    html body.fi-body .fi-wi-stats-overview-stats-ctn {
        gap: 0.5rem !important;
    }

    html body.fi-body .fi-wi-stats-overview-stat {
        padding: 0.55rem 0.75rem !important;
    }

    html body.fi-body .fi-section-header,
    html body.fi-body .fi-section-content {
        padding: 0.55rem 0.75rem !important;
    }

    html body.fi-body .fi-ta-header,
    html body.fi-body .fi-ta-header-toolbar {
        padding: 0.45rem 0.65rem !important;
    }

    html body.fi-body .fi-ta-cell,
    html body.fi-body .fi-ta-header-cell {
        padding: 0.35rem 0.55rem !important;
    }

    /* Rapatkan halaman kustom PTSP (Permohonan Masuk, Master Layanan, Laporan) */
    .pm-wrap, .ml-wrap, .lp-wrap {
        gap: 8px !important;
    }
    .pm-kpi-grid, .lp-kpi-grid, .lp-filter-grid {
        gap: 6px !important;
    }
    .pm-kpi-card, .lp-kpi {
        padding: 6px 9px !important;
    }
    .pm-toolbar, .ml-toolbar, .pm-footer, .ml-footer {
        padding: 6px 8px !important;
    }
    .pm-table th, .pm-table td,
    .ml-table th, .ml-table td {
        padding: 6px 8px !important;
    }
    .lp-card {
        padding: 8px 10px !important;
    }
    .pm-modal, .ml-modal {
        padding: 12px 14px !important;
    }
</style>
<!-- PTSP_COMPACT_LAYOUT_END -->
HTML;

    if (file_exists($themePath)) {
        $existingTheme = file_get_contents($themePath) ?: '';
        if (str_contains($existingTheme, $markerStart) && str_contains($existingTheme, $markerEnd)) {
            $newTheme = preg_replace(
                '/' . preg_quote($markerStart, '/') . '.*?' . preg_quote($markerEnd, '/') . '/s',
                $compactAdminCss,
                $existingTheme
            ) ?? $existingTheme;
        } else {
            $newTheme = rtrim($existingTheme) . "\n\n" . $compactAdminCss . "\n";
        }
        safeWriteFile($themePath, $newTheme);
    } else {
        safeWriteFile($themePath, $compactAdminCss . "\n");
    }
    $updatedFiles[] = 'resources/views/filament/custom-theme.blade.php';
    echo "[OK] resources/views/filament/custom-theme.blade.php diperbarui.\n";

    // ------------------------------------------------------------------------
    // 4. UPDATE PORTAL PUBLIK: resources/views/layouts/partials/head.blade.php
    //    Inject CSS padding lebih rapat tanpa perlu rebuild Vite
    // ------------------------------------------------------------------------
    $publicHeadPath = $basePath . DIRECTORY_SEPARATOR . 'resources/views/layouts/partials/head.blade.php';
    if (file_exists($publicHeadPath)) {
        $headHtml = file_get_contents($publicHeadPath) ?: '';
        $pubStart = '<!-- PTSP_PUBLIC_COMPACT_START -->';
        $pubEnd   = '<!-- PTSP_PUBLIC_COMPACT_END -->';

        $compactPublicCss = <<<'HTML'
<!-- PTSP_PUBLIC_COMPACT_START -->
<style id="ptsp-public-compact-css">
    /* Perkecil padding & pastikan seluruh container Portal Publik tetap centered */
    #mainHeader > div,
    #mainFooter > div,
    #mainContent > section[class*="bg-"] > div,
    #mainContent > section:not([class*="bg-"]),
    #mainContent > div {
        width: 100% !important;
        max-width: 80rem !important;
        margin-left: auto !important;
        margin-right: auto !important;
        padding-left: 0.875rem !important;
        padding-right: 0.875rem !important;
    }
    #mainContent > section[class*="bg-"] {
        width: 100% !important;
        max-width: 100% !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }
    #mainContent > section[class*="bg-"] > div {
        padding-top: 2rem !important;
        padding-bottom: 2.25rem !important;
    }
    #mainContent > section:not([class*="bg-"]) {
        padding-top: 1.75rem !important;
        padding-bottom: 2rem !important;
    }
    #mainContent > div {
        padding-top: 1.25rem !important;
        padding-bottom: 1.5rem !important;
    }
    #mainFooter > div {
        padding-top: 1.15rem !important;
        padding-bottom: 1.15rem !important;
    }
</style>
<!-- PTSP_PUBLIC_COMPACT_END -->
HTML;

        if (str_contains($headHtml, $pubStart) && str_contains($headHtml, $pubEnd)) {
            $newHead = preg_replace(
                '/' . preg_quote($pubStart, '/') . '.*?' . preg_quote($pubEnd, '/') . '/s',
                $compactPublicCss,
                $headHtml
            ) ?? $headHtml;
        } elseif (stripos($headHtml, '</head>') !== false) {
            $newHead = str_ireplace('</head>', $compactPublicCss . "\n</head>", $headHtml);
        } else {
            $newHead = rtrim($headHtml) . "\n" . $compactPublicCss . "\n";
        }

        safeWriteFile($publicHeadPath, $newHead);
        $updatedFiles[] = 'resources/views/layouts/partials/head.blade.php';
        echo "[OK] resources/views/layouts/partials/head.blade.php diperbarui.\n";
    } else {
        echo "[SKIP] resources/views/layouts/partials/head.blade.php tidak ditemukan.\n";
    }

    // ------------------------------------------------------------------------
    // 5. SESUAIKAN VISIBILITAS DATA PERMOHONAN BERDASARKAN STATUS & ROLE
    //    - Operator Seksi TIDAK melihat Status 1 ("Menunggu persetujuan (Tim
    //      Pelayanan Terpadu Satu Pintu)") karena belum disetujui/diteruskan PTSP.
    //    - Operator Seksi hanya melihat Status 2 s/d 5 untuk seksinya.
    // ------------------------------------------------------------------------
    $statusMenungguPtsp = 'Menunggu persetujuan (Tim Pelayanan Terpadu Satu Pintu)';

    // 5a. Tambahkan scopeVisibleForUser() pada App\Models\Permohonan
    $permohonanModelPath = $basePath . DIRECTORY_SEPARATOR . 'app/Models/Permohonan.php';
    if (file_exists($permohonanModelPath)) {
        $modelCode = file_get_contents($permohonanModelPath) ?: '';
        if (! str_contains($modelCode, 'function scopeVisibleForUser')) {
            $scopeSnippet = <<<'PHP'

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
PHP;
            $patchedModel = preg_replace('/\}\s*$/', $scopeSnippet . "\n", $modelCode, 1);
            if ($patchedModel && $patchedModel !== $modelCode) {
                safeWritePhpWithLint($permohonanModelPath, $patchedModel);
                $updatedFiles[] = 'app/Models/Permohonan.php';
                echo "[OK] Scope visibleForUser() ditambahkan ke app/Models/Permohonan.php.\n";
            }
        }
    }

    // 5b. Terapkan filter status != Status 1 untuk Operator Seksi pada Pages & Widgets
    $phpTargets = [
        'app/Filament/Pages/PermohonanMasuk.php',
        'app/Filament/Pages/LaporanStatistik.php',
        'app/Filament/Pages/Dashboard.php',
        'app/Filament/Widgets/PtspStatsOverview.php',
        'app/Filament/Widgets/LatestPermohonansWidget.php',
        'app/Filament/Widgets/SeksiDistributionChart.php',
    ];

    foreach ($phpTargets as $relPhp) {
        $fullPhp = $basePath . DIRECTORY_SEPARATOR . $relPhp;
        if (! file_exists($fullPhp)) {
            continue;
        }

        $code = file_get_contents($fullPhp) ?: '';
        $origCode = $code;

        // Sisipkan pengecualian Status 1 tepat setelah filter kategori_seksi milik Operator Seksi
        $code = preg_replace(
            '/(\$query->whereHas\(\s*[\'"]layanan[\'"]\s*,\s*fn\s*\([^)]*\)\s*=>\s*\$[a-zA-Z0-9_]+->where\(\s*[\'"]kategori_seksi[\'"]\s*,\s*\$user->seksi\s*\)\s*\)\s*;)(?!\s*\$query->where\(\s*[\'"]status[\'"])/s',
            "$1\n            \$query->where('status', '!=', '{$statusMenungguPtsp}');",
            $code
        ) ?? $code;

        // Pastikan badge sidebar PermohonanMasuk menghitung antrean yang relevan per role
        if ($relPhp === 'app/Filament/Pages/PermohonanMasuk.php') {
            $badgePattern = '/public static function getNavigationBadge\(\):\s*\?string\s*\{.*?\n    \}/s';
            $newBadgeMethod = <<<'PHP'
public static function getNavigationBadge(): ?string
    {
        $user = auth()->user();
        if (
            $user
            && method_exists($user, 'hasRole')
            && $user->hasRole('Operator Seksi')
            && ! $user->hasAnyRole(['Super Admin', 'PTSP', 'Pimpinan'])
        ) {
            $count = static::getScopedQuery()
                ->whereIn('status', ['Diterima (PTSP)', 'Dalam Proses (Seksi)'])
                ->count();

            return $count > 0 ? (string) $count : null;
        }

        $count = static::getScopedQuery()
            ->where('status', 'Menunggu persetujuan (Tim Pelayanan Terpadu Satu Pintu)')
            ->count();

        return $count > 0 ? (string) $count : null;
    }
PHP;
            if (preg_match($badgePattern, $code)) {
                $code = preg_replace($badgePattern, $newBadgeMethod, $code, 1) ?? $code;
            }
        }

        // Pada Dashboard / Widgets yang memanggil Permohonan::query(), arahkan ke Permohonan::visibleForUser()
        if (str_contains($relPhp, 'Widgets/') || $relPhp === 'app/Filament/Pages/Dashboard.php') {
            $code = str_replace('Permohonan::query()', 'Permohonan::visibleForUser()', $code);
        }

        if ($code !== $origCode) {
            safeWritePhpWithLint($fullPhp, $code);
            $updatedFiles[] = $relPhp;
            echo "[OK] Scoping status Operator Seksi diterapkan pada {$relPhp}.\n";
        }
    }

    // 5c. Sembunyikan KPI & opsi Status 1 pada Blade Permohonan Masuk khusus Operator Seksi
    $pmBladePath = $basePath . DIRECTORY_SEPARATOR . 'resources/views/filament/pages/permohonan-masuk.blade.php';
    if (file_exists($pmBladePath)) {
        $pmBlade = file_get_contents($pmBladePath) ?: '';
        $origPmBlade = $pmBlade;

        // Tambahkan flag helper di bagian atas Blade jika belum ada
        if (! str_contains($pmBlade, '$pmHideStatus1ForOperator')) {
            $flagInit = <<<'BLADE'
@php
    $pmHideStatus1ForOperator = auth()->check()
        && method_exists(auth()->user(), 'hasRole')
        && auth()->user()->hasRole('Operator Seksi')
        && ! auth()->user()->hasAnyRole(['Super Admin', 'PTSP', 'Pimpinan']);
@endphp
BLADE;
            $pmBlade = $flagInit . "\n" . $pmBlade;
        }

        // Ubah grid KPI 5 kolom menjadi 4 kolom saat Operator Seksi login
        $pmBlade = str_replace(
            'class="pm-kpi-grid"',
            'class="pm-kpi-grid" @if(!empty($pmHideStatus1ForOperator)) style="grid-template-columns:repeat(4,minmax(0,1fr));" @endif',
            $pmBlade
        );

        // Bungkus seluruh <option value="Menunggu persetujuan (Tim Pelayanan Terpadu Satu Pintu)">...</option>
        $pmBlade = preg_replace(
            '/(?<!@if\(empty\(\$pmHideStatus1ForOperator\)\)\s)(<option\s+value="Menunggu persetujuan \(Tim Pelayanan Terpadu Satu Pintu\)"[^>]*>.*?<\/option>)/s',
            '@if(empty($pmHideStatus1ForOperator)) $1 @endif',
            $pmBlade
        ) ?? $pmBlade;

        // Bungkus kartu KPI Status 1 agar tidak tampil untuk Operator Seksi
        $pmBlade = preg_replace(
            '/(?<!@if\(empty\(\$pmHideStatus1ForOperator\)\)\s)(<button[^>]*wire:click="[^"]*Menunggu persetujuan \(Tim Pelayanan Terpadu Satu Pintu\)[^"]*"[^>]*>.*?<\/button>)/s',
            "@if(empty(\$pmHideStatus1ForOperator))\n$1\n@endif",
            $pmBlade
        ) ?? $pmBlade;

        if ($pmBlade !== $origPmBlade) {
            safeWriteFile($pmBladePath, $pmBlade);
            $updatedFiles[] = 'resources/views/filament/pages/permohonan-masuk.blade.php';
            echo "[OK] Tampilan KPI & opsi Status 1 disesuaikan untuk Operator Seksi di permohonan-masuk.blade.php.\n";
        }
    }

    // ------------------------------------------------------------------------
    // 6. BERSIHKAN CACHE VIEW & OPTIMIZE LARAVEL
    // ------------------------------------------------------------------------
    echo "\nMembersihkan cache Laravel...\n";
    if (function_exists('passthru')) {
        passthru('php artisan view:clear');
        passthru('php artisan optimize:clear');
    } else {
        echo "[INFO] Jalankan manual: php artisan view:clear && php artisan optimize:clear\n";
    }

    echo "\n==============================================================\n";
    echo "  SELESAI! Total file diperbarui: " . count($updatedFiles) . "\n";
    foreach ($updatedFiles as $file) {
        echo "   - {$file}\n";
    }
    echo "  Silakan Hard Refresh browser Anda (Ctrl + Shift + R).\n";
    echo "==============================================================\n\n";
} catch (Throwable $e) {
    fwrite(STDERR, "\n[ERROR] " . $e->getMessage() . "\n");
    exit(1);
}