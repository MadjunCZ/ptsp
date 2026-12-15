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
