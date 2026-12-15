<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Tanda Terima Pendaftaran — {{ $permohonan->no_tiket }}</title>
    <style>
        /* Layout presisi 1 halaman saja (A5 Landscape) — kompatibel DomPDF & Cetak Browser */
        @page { size: A5 landscape; margin: 7mm; }
        * { box-sizing: border-box; }
        html, body {
            font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif;
            background: #ffffff;
            color: #0f172a;
            margin: 0;
            padding: 0;
            font-size: 10px;
            line-height: 1.32;
        }
        .sheet {
            width: 100%;
            background: #ffffff;
            border: 1.8px solid #111827;
            page-break-inside: avoid;
        }
        table { width: 100%; border-collapse: collapse; page-break-inside: avoid; }
        tr { page-break-inside: avoid; }
        .kop-table td { vertical-align: middle; padding: 7px 10px; }
        .kop-title { font-size: 12.5px; font-weight: 800; letter-spacing: 0.25px; text-transform: uppercase; margin: 0; line-height: 1.22; }
        .kop-sub { font-size: 8.8px; color: #334155; margin: 2px 0 0 0; line-height: 1.25; }
        .banner {
            background: #f1f5f9;
            border-top: 1.8px solid #111827;
            border-bottom: 1.8px solid #111827;
            text-align: center;
            padding: 5px 10px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 2.5px;
            text-transform: uppercase;
        }
        .info-table td {
            padding: 4.5px 10px;
            border-bottom: 1px solid #cbd5e1;
            vertical-align: top;
            font-size: 9.8px;
        }
        .info-label { width: 135px; font-weight: 700; color: #111827; }
        .info-colon { width: 14px; text-align: center; font-weight: 700; }
        .info-value-bold { font-weight: 800; color: #0f172a; }
        .docs-box { border-top: 1.8px solid #111827; padding: 6px 10px; page-break-inside: avoid; }
        .docs-title { font-size: 9.2px; font-weight: 800; color: #7f1d1d; text-transform: uppercase; margin: 0 0 3px 0; }
        .docs-list { margin: 0; padding-left: 16px; font-size: 9.2px; color: #1e293b; }
        .docs-list li { margin-bottom: 1.5px; }
        .footer-note {
            border-top: 1px solid #94a3b8;
            background: #f8fafc;
            text-align: center;
            padding: 5.5px 10px;
            font-size: 9px;
            font-style: italic;
            color: #334155;
            page-break-inside: avoid;
        }
    </style>
</head>
<body>
    @php
        $dokumenList = is_array($permohonan->dokumen_paths) ? $permohonan->dokumen_paths : [];

        // Muat logo resmi Kemenag ke Data URI agar 100% tampil baik di DomPDF maupun browser
        $logoDataUri = null;
        $pngPath  = public_path('images/logo-kemenag.png');
        $webpPath = public_path('images/logo-kemenag.webp');
        $svgPath  = public_path('images/logo-kemenag.svg');

        if (file_exists($pngPath)) {
            $logoDataUri = 'data:image/png;base64,' . base64_encode(file_get_contents($pngPath));
        } elseif (file_exists($webpPath)) {
            if (function_exists('imagecreatefromwebp') && function_exists('imagepng')) {
                $img = @imagecreatefromwebp($webpPath);
                if ($img) {
                    imagesavealpha($img, true);
                    ob_start();
                    imagepng($img);
                    $pngBytes = ob_get_clean();
                    imagedestroy($img);
                    if ($pngBytes) {
                        $logoDataUri = 'data:image/png;base64,' . base64_encode($pngBytes);
                    }
                }
            }
            if (! $logoDataUri) {
                $logoDataUri = 'data:image/webp;base64,' . base64_encode(file_get_contents($webpPath));
            }
        } elseif (file_exists($svgPath)) {
            $logoDataUri = 'data:image/svg+xml;base64,' . base64_encode(file_get_contents($svgPath));
        }
    @endphp

    <div id="receiptPrintArea" class="sheet">
        <table class="kop-table">
            <tr>
                <td style="width: 78px; text-align: center;">
                    @if ($logoDataUri)
                        <img src="{{ $logoDataUri }}" alt="Logo Kemenag" style="width: 60px; height: 60px; object-fit: contain;" />
                    @endif
                </td>
                <td style="text-align: center;">
                    <p class="kop-title">KEMENTERIAN AGAMA REPUBLIK INDONESIA</p>
                    <p class="kop-title">KANTOR KEMENTERIAN AGAMA KABUPATEN NGANJUK</p>
                    <p class="kop-sub">Jalan Dermojoyo 22, Payaman, Kec. Nganjuk, Kabupaten Nganjuk, Jawa Timur</p>
                    <p class="kop-sub">PTSP WA Center: 0821-3233-9933 &bull; Website: ptsp.kemenagnganjuk.go.id &bull; E-mail: kabnganjuk@kemenag.go.id</p>
                </td>
                <td style="width: 78px;"></td>
            </tr>
        </table>

        <div class="banner">TANDA TERIMA PENDAFTARAN</div>

        <table class="info-table">
            <tr><td class="info-label">Nomor Agenda</td><td class="info-colon">:</td><td class="info-value-bold">{{ $permohonan->no_tiket }}</td></tr>
            <tr><td class="info-label">Tanggal Daftar</td><td class="info-colon">:</td><td>{{ $tanggalDaftar }}</td></tr>
            <tr><td class="info-label">Pemohon</td><td class="info-colon">:</td><td>{{ $permohonan->nama_lengkap }} ({{ $permohonan->no_wa }})</td></tr>
            <tr><td class="info-label">Asal Instansi</td><td class="info-colon">:</td><td style="text-transform: uppercase;">{{ $permohonan->asal_instansi ?: 'PERORANGAN' }}</td></tr>
            <tr><td class="info-label">Nomor Surat</td><td class="info-colon">:</td><td>{{ $permohonan->no_surat ?: '-' }}</td></tr>
            <tr><td class="info-label">Jenis Layanan</td><td class="info-colon">:</td><td><strong>{{ $permohonan->seksi_label }}</strong> — {{ $permohonan->layanan->nama ?? '-' }}</td></tr>
            <tr><td class="info-label">Perihal</td><td class="info-colon">:</td><td class="info-value-bold">{{ $permohonan->perihal }}</td></tr>
            <tr><td class="info-label" style="border-bottom: none;">Keterangan</td><td class="info-colon" style="border-bottom: none;">:</td><td style="border-bottom: none;">{{ $permohonan->tujuan_atas_nama ? 'Tujuan: ' . $permohonan->tujuan_atas_nama : '-' }}</td></tr>
        </table>

        <div class="docs-box">
            <p class="docs-title">DOKUMEN PENDUKUNG:</p>
            <ol class="docs-list">
                @forelse ($dokumenList as $dok)
                    <li>{{ $dok['label'] ?? 'Dokumen Pendukung' }}@if (! empty($dok['file_name'])) <span style="color: #64748b;">({{ $dok['file_name'] }})</span>@endif</li>
                @empty
                    <li>-</li>
                @endforelse
            </ol>
        </div>

        <div class="footer-note">Gunakan nomor agenda di atas untuk melacak progres permohonan Anda melalui website PTSP Kemenag Kabupaten Nganjuk.</div>
    </div>
</body>
</html>