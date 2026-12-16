<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="robots" content="noindex, nofollow, noarchive" />
    <title>403 Forbidden — PTSP Kemenag Kab. Nganjuk</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: #f8fafc;
            color: #0f172a;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
        }
        .err-card {
            max-width: 480px;
            width: 100%;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            padding: 28px 24px;
            text-align: center;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.08);
        }
        .err-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 999px;
            background: #ffe4e6;
            color: #be123c;
            border: 1px solid #fecdd3;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }
        .err-title {
            margin: 14px 0 8px;
            font-size: 18px;
            font-weight: 800;
            line-height: 1.4;
            color: #0f172a;
        }
        .err-desc {
            margin: 0 0 20px;
            font-size: 13px;
            line-height: 1.6;
            color: #475569;
        }
        .err-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 18px;
            border-radius: 12px;
            background: #047857;
            color: #ffffff;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
        }
        .err-btn:hover { background: #065f46; }
    </style>
</head>
<body>
    <div class="err-card">
        <span class="err-badge">403 Forbidden</span>
        <h1 class="err-title">403 Forbidden — Tautan berkas memerlukan akses resmi melalui portal web PTSP</h1>
        <p class="err-desc">
            Masa berlaku tautan berkas telah habis, tanda tangan URL tidak sah, atau berkas diakses langsung di luar portal resmi PTSP Kemenag Kabupaten Nganjuk.
        </p>
        <a href="{{ url('/') }}" class="err-btn">Kembali ke Portal PTSP</a>
    </div>
</body>
</html>
