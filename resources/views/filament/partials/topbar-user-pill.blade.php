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
