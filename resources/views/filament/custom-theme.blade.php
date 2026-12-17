<style>
    /* Penyelarasan Tampilan Login & Sidebar Filament v5 dengan Template PTSP Kemenag Nganjuk */
    body.fi-body {
        background-color: #f1f5f9 !important;
        font-family: 'Inter', system-ui, -apple-system, sans-serif !important;
    }
    .fi-simple-layout {
        background: linear-gradient(135deg, #064e3b 0%, #065f46 50%, #115e59 100%) !important;
        min-height: 100vh !important;
    }
    .fi-simple-main {
        border-radius: 1.5rem !important;
        border: 1px solid #e2e8f0 !important;
        box-shadow: 0 20px 45px rgba(15, 23, 42, 0.25) !important;
        padding: 2rem !important;
        background: #ffffff !important;
    }
    .fi-sidebar {
        background-color: #ffffff !important;
        border-right: 1px solid #e2e8f0 !important;
    }
    .fi-sidebar-item-active > a,
    .fi-sidebar-item-active > button {
        background-color: #ecfdf5 !important;
        color: #065f46 !important;
        font-weight: 700 !important;
        border-radius: 0.75rem !important;
    }
    .fi-topbar {
        border-bottom: 1px solid #e2e8f0 !important;
    }
</style>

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

<style id="ptsp-status-select-color-fix">
    /* Warna pill pada <select> status & daftar <option> putih bersih sesuai template */
    html body.fi-body select.pm-status-select {
        appearance: auto !important;
        -webkit-appearance: menulist !important;
        background-image: none !important;
        font-weight: 700 !important;
    }
    html body.fi-body select.pm-select option,
    html body.fi-body select.pm-status-select option {
        background-color: #ffffff !important;
        color: #0f172a !important;
        font-weight: 600 !important;
    }
    html body.fi-body select.pm-status-select[data-status-code="1"] {
        background-color: #fef3c7 !important;
        color: #92400e !important;
        border-color: #fde68a !important;
    }
    html body.fi-body select.pm-status-select[data-status-code="2"] {
        background-color: #e0f2fe !important;
        color: #075985 !important;
        border-color: #bae6fd !important;
    }
    html body.fi-body select.pm-status-select[data-status-code="3"] {
        background-color: #e0e7ff !important;
        color: #3730a3 !important;
        border-color: #c7d2fe !important;
    }
    html body.fi-body select.pm-status-select[data-status-code="4"] {
        background-color: #d1fae5 !important;
        color: #065f46 !important;
        border-color: #a7f3d0 !important;
    }
    html body.fi-body select.pm-status-select[data-status-code="5"] {
        background-color: #ffe4e6 !important;
        color: #9f1239 !important;
        border-color: #fecdd3 !important;
    }
</style>

<style id="ptsp-dashboard-template-css">
    html body.fi-body .fi-page:has(.db-wrap) > .fi-header,
    html body.fi-body .fi-page:has(.db-wrap) .fi-page-header-main-ctn > .fi-header {
        display: none !important;
    }
    .db-wrap { display: flex; flex-direction: column; gap: 16px; font-family: 'Inter', system-ui, -apple-system, sans-serif; color: #1e293b; }
    .db-kpi-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
    @media (max-width: 1180px) { .db-kpi-4 { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 600px) { .db-kpi-4 { grid-template-columns: 1fr; } }
    .db-kpi-card { background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; padding: 18px 20px; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03); }
    .db-kpi-top { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; margin-top: 8px; }
    .db-kpi-val { font-size: 30px; font-weight: 800; line-height: 1.1; letter-spacing: -0.02em; }
    .db-kpi-pill { display: inline-block; padding: 2px 9px; border-radius: 9999px; font-size: 11px; font-weight: 700; white-space: nowrap; }
    .db-kpi-1 { display: grid; grid-template-columns: 1fr; gap: 12px; }
    .db-sub-card { background: #ffffff; border-radius: 12px; border: 1px solid #e2e8f0; padding: 12px 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .db-main-grid { display: grid; grid-template-columns: 5fr 7fr; gap: 20px; align-items: start; }
    @media (max-width: 1080px) { .db-main-grid { grid-template-columns: 1fr; } }
    .db-panel { background: #ffffff; border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 1px 2px rgba(15, 23, 42, 0.03); overflow: hidden; }
    .db-panel-head { padding: 16px 20px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; gap: 10px; }
    .db-link { font-size: 12px; font-weight: 700; color: #047857; text-decoration: none; white-space: nowrap; }
    .db-link:hover { text-decoration: underline; }
    .db-seksi-body { padding: 18px 20px; display: flex; flex-direction: column; gap: 13px; }
    .db-bar-track { width: 100%; height: 10px; background: #f1f5f9; border-radius: 9999px; overflow: hidden; margin-top: 5px; }
    .db-bar-fill { height: 100%; background: #059669; border-radius: 9999px; transition: width 0.3s ease; }
    .db-table-wrap { width: 100%; overflow-x: auto; }
    .db-table { width: 100%; border-collapse: collapse; text-align: left; font-size: 12px; }
    .db-table thead { background: #f8fafc; border-bottom: 1px solid #f1f5f9; }
    .db-table th { padding: 11px 16px; font-size: 10px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.04em; white-space: nowrap; }
    .db-table td { padding: 12px 16px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
    .db-table tbody tr:last-child td { border-bottom: none; }
    .db-table tbody tr:hover td { background: rgba(248, 250, 252, 0.85); }
    .db-seksi-badge { display: inline-block; padding: 2px 8px; border-radius: 6px; border: 1px solid transparent; font-size: 10px; font-weight: 700; line-height: 1.4; margin-bottom: 3px; }
    .db-status-pill { display: inline-block; padding: 2px 9px; border-radius: 9999px; border: 1px solid transparent; font-size: 10px; font-weight: 700; line-height: 1.4; white-space: nowrap; }
    .db-detail-btn { display: inline-flex; align-items: center; justify-content: center; padding: 5px 11px; border-radius: 8px; background: #ecfdf5; color: #065f46; font-size: 11px; font-weight: 700; text-decoration: none; transition: background-color 0.15s ease; }
    .db-detail-btn:hover { background: #d1fae5; }
</style>

<style id="ptsp-hide-role-permission-heading">
    /* Sembunyikan <h1 class="fi-header-heading"> di seluruh menu Panel Admin */
    html body.fi-body .fi-header-heading,
    html body.fi-body .fi-page > .fi-header:not(:has(.fi-header-actions-ctn > *)),
    html body.fi-body .fi-page-header-main-ctn > .fi-header:not(:has(.fi-header-actions-ctn > *)) {
        display: none !important;
    }
    html body.fi-body .fi-page > .fi-header:has(.fi-header-actions-ctn > *),
    html body.fi-body .fi-page-header-main-ctn > .fi-header:has(.fi-header-actions-ctn > *) {
        justify-content: flex-end !important;
        padding-top: 0 !important;
    }

    /* Sembunyikan <nav class="fi-breadcrumbs"> khusus pada menu User */
    html body.fi-body[data-ptsp-user-page="1"] nav.fi-breadcrumbs,
    html body.fi-body[data-ptsp-user-page="1"] .fi-breadcrumbs {
        display: none !important;
    }

    /* Gaya tombol buat user pada halaman User selaras dengan .ml-btn.ml-btn-emerald */
    html body.fi-body[data-ptsp-user-page="1"] a[href*="/admin/users/create"],
    html body.fi-body[data-ptsp-user-page="1"] button[data-action="create"],
    html body.fi-body[data-ptsp-user-page="1"] .fi-header-actions-ctn a,
    html body.fi-body[data-ptsp-user-page="1"] .fi-header-actions-ctn button {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        padding: 9px 16px !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        line-height: 1.25 !important;
        border-radius: 10px !important;
        background-color: #047857 !important;
        color: #ffffff !important;
        border: 1px solid #047857 !important;
        text-decoration: none !important;
        box-shadow: 0 1px 2px rgba(4, 120, 87, 0.25) !important;
        transition: background-color 0.15s ease, border-color 0.15s ease !important;
    }
    html body.fi-body[data-ptsp-user-page="1"] a[href*="/admin/users/create"]:hover,
    html body.fi-body[data-ptsp-user-page="1"] button[data-action="create"]:hover,
    html body.fi-body[data-ptsp-user-page="1"] .fi-header-actions-ctn a:hover,
    html body.fi-body[data-ptsp-user-page="1"] .fi-header-actions-ctn button:hover {
        background-color: #065f46 !important;
        border-color: #065f46 !important;
        color: #ffffff !important;
    }
</style>
<script id="ptsp-user-breadcrumb-guard">
    (function syncPtspUserBreadcrumbGuard() {
        const styleCreateBtn = () => {
            const path = (window.location.pathname || '').replace(/\/+$/, '');
            if (!/(?:^|\/)admin\/users(?:\/|$)/i.test(path)) return;

            const targets = document.querySelectorAll(
                'a[href*="/admin/users/create"], button[data-action="create"], .fi-header-actions-ctn a, .fi-header-actions-ctn button'
            );
            targets.forEach((el) => {
                el.classList.add('ml-btn', 'ml-btn-emerald');
                el.style.setProperty('padding', '9px 16px', 'important');
                el.style.setProperty('font-size', '12px', 'important');
                el.style.setProperty('font-weight', '700', 'important');
                el.style.setProperty('border-radius', '10px', 'important');
                el.style.setProperty('background-color', '#047857', 'important');
                el.style.setProperty('color', '#ffffff', 'important');

                if (el.tagName === 'BUTTON' && !el.closest('form') && !el.getAttribute('wire:click')) {
                    const createLink = document.querySelector('a[href*="/admin/users/create"]');
                    const targetHref = (createLink && createLink.getAttribute('href')) || '/admin/users/create';
                    if (!el.dataset.ptspCreateBound) {
                        el.dataset.ptspCreateBound = '1';
                        el.addEventListener('click', (ev) => {
                            if (el.type === 'submit') return;
                            ev.preventDefault();
                            window.location.href = targetHref;
                        });
                    }
                }
            });
        };

        const updateAttr = () => {
            const path = (window.location.pathname || '').replace(/\/+$/, '');
            const isUserRoute = /(?:^|\/)admin\/users(?:\/|$)/i.test(path);
            if (isUserRoute) {
                document.body.setAttribute('data-ptsp-user-page', '1');
                document.querySelectorAll('nav.fi-breadcrumbs, .fi-breadcrumbs').forEach((el) => {
                    el.style.setProperty('display', 'none', 'important');
                });
                styleCreateBtn();
            } else {
                document.body.removeAttribute('data-ptsp-user-page');
            }
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', updateAttr);
        } else {
            updateAttr();
        }
        document.addEventListener('livewire:navigated', updateAttr);
        window.addEventListener('popstate', updateAttr);
    })();
</script>

<style id="ptsp-notif-above-modal-fix">
    /* Pastikan notifikasi Filament selalu tampil di atas modal / pop-up */
    html body.fi-body .fi-no,
    html body.fi-body .fi-no-notification,
    html body.fi-body [role="status"],
    html body.fi-body .fi-notifications {
        z-index: 99999 !important;
        position: relative;
    }
    html body.fi-body .fi-no {
        position: fixed !important;
    }
</style>
