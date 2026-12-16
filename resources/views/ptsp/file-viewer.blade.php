<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="robots" content="noindex, nofollow, noarchive" />
    <title>{{ $title }} — PTSP Kemenag Kab. Nganjuk</title>
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; height: 100%; background: #0f172a; color: #f8fafc; font-family: 'Inter', system-ui, -apple-system, sans-serif; display: flex; flex-direction: column; }
        .fv-bar { background: #1e293b; border-bottom: 1px solid #334155; padding: 10px 16px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-shrink: 0; }
        .fv-title { font-size: 13px; font-weight: 700; color: #f8fafc; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .fv-sub { font-size: 11px; color: #94a3b8; display: block; }
        .fv-btn { display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 8px; background: #059669; color: #ffffff; font-size: 12px; font-weight: 700; text-decoration: none; white-space: nowrap; }
        .fv-btn:hover { background: #047857; }
        .fv-frame { flex: 1; width: 100%; border: none; background: #1e293b; }
        .fv-img-wrap { flex: 1; display: flex; align-items: center; justify-content: center; padding: 16px; overflow: auto; }
        .fv-img-wrap img { max-width: 100%; max-height: 100%; border-radius: 8px; box-shadow: 0 10px 30px rgba(0,0,0,.45); background: #fff; }
    </style>
</head>
<body>
    <header class="fv-bar">
        <div style="min-width:0;">
            <div class="fv-title">{{ $title }}</div>
            <span class="fv-sub">{{ $fileName }} &bull; Tautan aktif 30 menit</span>
        </div>
        <a href="{{ $downloadUrl }}" class="fv-btn">Unduh Berkas</a>
    </header>
    @if ($isImage)
        <div class="fv-img-wrap">
            <img src="{{ $rawUrl }}" alt="{{ $title }}" />
        </div>
    @else
        <iframe class="fv-frame" src="{{ $rawUrl }}" title="{{ $title }}"></iframe>
    @endif
</body>
</html>
