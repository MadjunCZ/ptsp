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
