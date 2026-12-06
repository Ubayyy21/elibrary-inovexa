<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak Kartu Anggota — Inovexa Library</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, sans-serif;
            margin: 0;
            padding: 24px;
            background: #f4f6f5;
            color: #0f172a;
        }
        .print-toolbar {
            max-width: 1100px;
            margin: 0 auto 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 14px 18px;
        }
        .print-toolbar h1 { margin: 0; font-size: 17px; }
        .print-toolbar p { margin: 3px 0 0; color: #64748b; font-size: 11.5px; }
        .print-toolbar button {
            background: #153223;
            color: #fff;
            border: none;
            border-radius: 7px;
            padding: 9px 16px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
        }
        .sheet {
            max-width: 1100px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 14px;
        }
        .card {
            background: linear-gradient(135deg, #122c1f 0%, #091811 100%);
            color: #fff;
            border-radius: 12px;
            padding: 16px 18px;
            position: relative;
            overflow: hidden;
            box-shadow: 0 6px 18px rgba(18,44,31,.18);
            display: flex;
            flex-direction: column;
            min-height: 158px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .card-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
        .card-brand { display: flex; align-items: center; gap: 8px; }
        .card-logo {
            width: 26px; height: 26px; border-radius: 6px;
            background: #fff; display: grid; place-items: center;
            font-size: 11px; font-weight: 800; color: #153223;
        }
        .card-brand small { display: block; font-size: 7.5px; letter-spacing: .08em; color: #94a3b8; font-weight: 700; }
        .card-brand b { font-size: 11px; letter-spacing: .04em; }
        .card-status {
            font-size: 8.5px; font-weight: 700; padding: 3px 9px; border-radius: 99px;
            background: #166534; border: 1px solid #22c55e; color: #86efac;
        }
        .card-status.expired { background: #7f1d1d; border-color: #dc2626; color: #fecaca; }
        .card-no {
            font-family: ui-monospace, 'Courier New', monospace;
            font-size: 14px; font-weight: 700; letter-spacing: .12em;
            color: #f8fafc; margin-bottom: 12px;
        }
        .card-bottom {
            display: flex; justify-content: space-between; align-items: flex-end;
            border-top: 1px solid rgba(255,255,255,.12); padding-top: 10px; margin-top: auto;
        }
        .card-name { font-size: 12.5px; font-weight: 800; color: #fef08a; text-transform: uppercase; letter-spacing: .02em; }
        .card-label { font-size: 7.5px; color: #94a3b8; font-weight: 700; letter-spacing: .06em; }
        .card-exp { font-size: 9px; color: #cbd5e1; margin-top: 2px; }
        .card-barcode { display: flex; gap: 12px; align-items: flex-end; }
        .barcode-wrap { background: #fff; padding: 4px; border-radius: 4px; line-height: 0; }
        .empty-note {
            max-width: 1100px; margin: 0 auto; background: #fff; border: 1px solid #e2e8f0;
            border-radius: 10px; padding: 24px; text-align: center; color: #64748b; font-size: 13px;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .print-toolbar { display: none; }
            .sheet { gap: 10px; max-width: none; }
            .card { box-shadow: none; border: 1px solid #cbd5e1; }
        }
        @media (max-width: 700px) {
            .sheet { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="print-toolbar">
        <div>
            <h1>Cetak Kartu Anggota Massal</h1>
            <p>{{ count($members) }} kartu siap dicetak &bull; Dicetak oleh {{ $printedBy }} &bull; {{ $printedAt }}</p>
        </div>
        <button type="button" onclick="window.print()">Cetak Sekarang</button>
    </div>

    @if(count($members))
        <div class="sheet">
            @foreach($members as $m)
                @php
                    // Bentuk data anggota berbeda antar sumber: sebagian memakai
                    // 'status' + 'expires', sebagian lagi 'status_label' +
                    // 'valid_until'. Terima keduanya supaya halaman tidak error.
                    $label = $m['status'] ?? $m['status_label'] ?? 'Aktif';
                    $isExpired = stripos((string) $label, 'kedaluwarsa') !== false
                        || stripos((string) $label, 'expired') !== false;
                    $rawExpiry = $m['expires'] ?? $m['valid_until'] ?? null;
                    $expires = $rawExpiry
                        ? \Carbon\Carbon::parse($rawExpiry)->translatedFormat('d M Y')
                        : \Carbon\Carbon::today()->addYear()->translatedFormat('d M Y');
                @endphp
                <div class="card">
                    <div class="card-top">
                        <div class="card-brand">
                            <span class="card-logo">IN</span>
                            <span><b>INOVEXA LIBRARY</b><small>KARTU ANGGOTA</small></span>
                        </div>
                        <span class="card-status {{ $isExpired ? 'expired' : '' }}">{{ $isExpired ? 'KEDALUWARSA' : 'AKTIF' }}</span>
                    </div>

                    <div class="card-no">{{ $m['id'] }}</div>

                    <div class="card-bottom">
                        <div>
                            <div class="card-label">NAMA PEMEGANG KARTU</div>
                            <div class="card-name">{{ $m['name'] }}</div>
                            <div class="card-exp">Berlaku s/d: {{ $expires }}</div>
                        </div>
                        <div class="card-barcode">
                            <div class="barcode-wrap">{!! $lib->barcodeSvg($m['id'], 1, 38) !!}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <p class="empty-note">Belum ada anggota aktif yang bisa dicetak kartunya.</p>
    @endif
</body>
</html>
