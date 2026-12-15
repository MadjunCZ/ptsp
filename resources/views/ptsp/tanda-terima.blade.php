<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Tanda Terima Pendaftaran — {{ $permohonan->no_tiket }}</title>
    <style>
        @page { size: A5 landscape; margin: 12mm; }
        * { box-sizing: border-box; }
        body { font-family: 'DejaVu Sans', Arial, Helvetica, sans-serif; background: #f1f5f9; color: #0f172a; margin: 0; padding: 18px; font-size: 12px; line-height: 1.45; }
        .toolbar { max-width: 820px; margin: 0 auto 14px auto; display: flex; justify-content: space-between; align-items: center; gap: 10px; background: #ffffff; border: 1px solid #cbd5e1; border-radius: 12px; padding: 10px 14px; }
        .btn { display: inline-block; padding: 8px 14px; border-radius: 8px; font-size: 12px; font-weight: 700; text-decoration: none; cursor: pointer; border: 1px solid #cbd5e1; background: #ffffff; color: #1e293b; }
        .btn-primary { background: #047857; border-color: #047857; color: #ffffff; }
        .sheet { max-width: 820px; margin: 0 auto; background: #ffffff; border: 2px solid #111827; }
        table { width: 100%; border-collapse: collapse; }
        .kop-table td { vertical-align: middle; padding: 12px 14px; }
        .kop-title { font-size: 15px; font-weight: 800; letter-spacing: 0.3px; text-transform: uppercase; margin: 0; line-height: 1.3; }
        .kop-sub { font-size: 10.5px; color: #334155; margin: 4px 0 0 0; }
        .qr-caption { font-size: 8.5px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.6px; line-height: 1.2; margin-top: 4px; text-align: center; }
        .banner { background: #f1f5f9; border-top: 2px solid #111827; border-bottom: 2px solid #111827; text-align: center; padding: 8px 12px; font-size: 13px; font-weight: 800; letter-spacing: 3px; text-transform: uppercase; }
        .info-table td { padding: 8px 14px; border-bottom: 1px solid #cbd5e1; vertical-align: top; font-size: 12px; }
        .info-label { width: 175px; font-weight: 700; color: #111827; }
        .info-colon { width: 18px; text-align: center; font-weight: 700; }
        .info-value-bold { font-weight: 800; color: #0f172a; }
        .docs-box { border-top: 2px solid #111827; padding: 12px 14px; }
        .docs-title { font-size: 11px; font-weight: 800; color: #7f1d1d; text-transform: uppercase; margin: 0 0 6px 0; }
        .docs-list { margin: 0; padding-left: 18px; font-size: 11.5px; color: #1e293b; }
        .docs-list li { margin-bottom: 3px; }
        .footer-note { border-top: 1px solid #94a3b8; background: #f8fafc; text-align: center; padding: 10px 14px; font-size: 11px; font-style: italic; color: #334155; }
        @media print { body { background: #ffffff !important; padding: 0 !important; } .no-print { display: none !important; } .sheet { max-width: 100% !important; } }
    </style>
</head>
<body>
    @php
        $dokumenList = is_array($permohonan->dokumen_paths) ? $permohonan->dokumen_paths : [];
        $qrSvg = class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class)
            ? \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(72)->margin(0)->generate($lacakUrl)
            : null;
    @endphp

    <div class="toolbar no-print">
        <a href="{{ route('ptsp.beranda') }}" class="btn">← Kembali ke Portal PTSP</a>
        <button type="button" onclick="window.print()" class="btn btn-primary">Cetak / Simpan PDF</button>
    </div>

    <div id="receiptPrintArea" class="sheet">
        <table class="kop-table">
            <tr>
                <td style="width: 96px; text-align: center;">
                    <svg width="74" height="74" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                        <polygon points="50,5 93,36 77,92 23,92 7,36" fill="none" stroke="#111827" stroke-width="3.2" stroke-linejoin="round"/>
                        <polygon points="50,11 87,39 73,87 27,87 13,39" fill="none" stroke="#111827" stroke-width="1.3" stroke-linejoin="round"/>
                        <polygon points="50,18 53,26 61,26 55,31 57,39 50,34 43,39 45,31 39,26 47,26" fill="#111827"/>
                        <path d="M35,52 Q42,48 50,53 Q58,48 65,52 L65,67 Q58,63 50,68 Q42,63 35,67 Z" fill="none" stroke="#111827" stroke-width="2"/>
                        <line x1="50" y1="53" x2="50" y2="68" stroke="#111827" stroke-width="1.8"/>
                        <path d="M25,74 Q50,83 75,74 L72,82 Q50,90 28,82 Z" fill="#ffffff" stroke="#111827" stroke-width="1.6"/>
                        <text x="50" y="81.5" text-anchor="middle" font-size="6.2" font-weight="800" fill="#111827">IKHLAS BERAMAL</text>
                    </svg>
                </td>
                <td style="text-align: center;">
                    <p class="kop-title">KEMENTERIAN AGAMA REPUBLIK INDONESIA</p>
                    <p class="kop-title">KANTOR KEMENTERIAN AGAMA</p>
                    <p class="kop-title">KABUPATEN NGANJUK</p>
                    <p class="kop-sub">PTSP Kemenag Kab. Nganjuk • WA Center 08113018113</p>
                    <p class="kop-sub">Website: ptsp.kemenagnganjuk.go.id; E-mail: kabnganjuk@kemenag.go.id</p>
                </td>
                <td style="width: 96px; text-align: center;">
                    @if ($qrSvg)
                        {!! $qrSvg !!}
                    @else
                        <svg width="70" height="70" viewBox="0 0 21 21" xmlns="http://www.w3.org/2000/svg" shape-rendering="crispEdges">
                            <rect width="21" height="21" fill="#ffffff"/>
                            <rect x="0" y="0" width="7" height="7" fill="#111827"/><rect x="1" y="1" width="5" height="5" fill="#ffffff"/><rect x="2" y="2" width="3" height="3" fill="#111827"/>
                            <rect x="14" y="0" width="7" height="7" fill="#111827"/><rect x="15" y="1" width="5" height="5" fill="#ffffff"/><rect x="16" y="2" width="3" height="3" fill="#111827"/>
                            <rect x="0" y="14" width="7" height="7" fill="#111827"/><rect x="1" y="15" width="5" height="5" fill="#ffffff"/><rect x="2" y="16" width="3" height="3" fill="#111827"/>
                            <rect x="9" y="2" width="2" height="2" fill="#111827"/><rect x="11" y="5" width="2" height="2" fill="#111827"/>
                            <rect x="8" y="8" width="3" height="2" fill="#111827"/><rect x="12" y="9" width="2" height="3" fill="#111827"/>
                            <rect x="9" y="13" width="3" height="2" fill="#111827"/><rect x="15" y="11" width="3" height="2" fill="#111827"/>
                            <rect x="14" y="15" width="2" height="4" fill="#111827"/><rect x="18" y="14" width="2" height="3" fill="#111827"/>
                            <rect x="9" y="17" width="3" height="3" fill="#111827"/><rect x="17" y="18" width="3" height="2" fill="#111827"/>
                        </svg>
                    @endif
                    <div class="qr-caption">LACAK<br />LAYANAN</div>
                </td>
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
                    <li>{{ $dok['label'] ?? 'Dokumen Pendukung' }} @if (! empty($dok['file_name'])) <span style="color: #64748b;">({{ $dok['file_name'] }})</span> @endif</li>
                @empty
                    <li>-</li>
                @endforelse
            </ol>
        </div>
        <div class="footer-note">Gunakan nomor agenda di atas untuk melacak progres permohonan Anda melalui website PTSP Kemenag Kabupaten Nganjuk.</div>
    </div>
</body>
</html>