<div style="margin-top:16px;padding:14px;border-radius:16px;background:#f8fafc;border:1px solid #e2e8f0;font-size:12px;">
    <div style="font-weight:800;color:#0f172a;margin-bottom:8px;">Akun Demo Petugas (Klik untuk Isi Otomatis):</div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;">
        <button type="button" wire:click="fillDemo('admin@kemenagnganjuk.go.id')" style="padding:7px 10px;border-radius:10px;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;font-weight:700;cursor:pointer;text-align:left;">
            Super Admin
        </button>
        <button type="button" wire:click="fillDemo('ptsp@kemenagnganjuk.go.id')" style="padding:7px 10px;border-radius:10px;background:#f5f3ff;border:1px solid #ddd6fe;color:#5b21b6;font-weight:700;cursor:pointer;text-align:left;">
            PTSP (Front Office)
        </button>
        <button type="button" wire:click="fillDemo('pendma@kemenagnganjuk.go.id')" style="padding:7px 10px;border-radius:10px;background:#f0f9ff;border:1px solid #bae6fd;color:#075985;font-weight:700;cursor:pointer;text-align:left;">
            Operator PENDMA
        </button>
        <button type="button" wire:click="fillDemo('pimpinan@kemenagnganjuk.go.id')" style="padding:7px 10px;border-radius:10px;background:#fffbeb;border:1px solid #fde68a;color:#92400e;font-weight:700;cursor:pointer;text-align:left;">
            Pimpinan
        </button>
    </div>
    <div style="margin-top:10px;padding-top:10px;border-top:1px solid #e2e8f0;display:flex;justify-content:space-between;align-items:center;color:#64748b;font-size:11px;">
        <span>Password: <strong style="color:#0f172a;">password123</strong></span>
        <a href="{{ route('ptsp.beranda') }}" style="color:#047857;font-weight:700;text-decoration:none;">← Portal Publik</a>
    </div>
</div>