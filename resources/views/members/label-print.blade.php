<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak Label Barcode Koleksi — Inovexa Library</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, sans-serif;
            margin: 0; padding: 24px; background: #f4f6f5; color: #0f172a;
        }
        .print-toolbar {
            max-width: 1100px; margin: 0 auto 20px; display: flex; justify-content: space-between;
            align-items: center; gap: 12px; background: #fff; border: 1px solid #e2e8f0;
            border-radius: 10px; padding: 14px 18px;
        }
        .print-toolbar h1 { margin: 0; font-size: 17px; }
        .print-toolbar p { margin: 3px 0 0; color: #64748b; font-size: 11.5px; }
        .print-toolbar button {
            background: #153223; color: #fff; border: none; border-radius: 7px;
            padding: 9px 16px; font-size: 12px; font-weight: 700; cursor: pointer; white-space: nowrap;
        }
        .sheet {
            max-width: 1100px; margin: 0 auto;
            display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px;
        }
        .label {
            background: #fff; border: 1px solid #cbd5e1; border-radius: 8px;
            padding: 10px 12px; page-break-inside: avoid; break-inside: avoid;
        }
        .label-head {
            display: flex; justify-content: space-between; align-items: baseline;
            border-bottom: 1px solid #e2e8f0; padding-bottom: 5px; margin-bottom: 6px;
        }
        .label-brand { font-size: 8px; font-weight: 800; letter-spacing: .06em; color: #153223; }
        .label-copies { font-size: 8px; font-weight: 700; color: #64748b; }
        .label-call {
            font-family: ui-monospace, 'Courier New', monospace;
            font-size: 12px; font-weight: 800; color: #0f172a; margin-bottom: 2px;
        }
        .label-title {
            font-size: 10.5px; font-weight: 700; line-height: 1.25; margin-bottom: 2px;
            display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
        }
        .label-author { font-size: 8.5px; color: #64748b; margin-bottom: 6px; }
        .label-barcode { line-height: 0; text-align: center; }        .label-foot {
            display: flex; justify-content: space-between; margin-top: 4px;
            font-size: 7.5px; color: #94a3b8;
        }
        .empty-note {
            max-width: 1100px; margin: 0 auto; background: #fff; border: 1px solid #e2e8f0;
            border-radius: 10px; padding: 24px; text-align: center; color: #64748b; font-size: 13px;
        }
        @media print {
            body { background: #fff; padding: 0; }
            .print-toolbar { display: none; }
            .sheet { max-width: none; gap: 6px; }
            .label { border: 1px solid #94a3b8; }
        }
        @media (max-width: 800px) { .sheet { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 520px) { .sheet { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <div class="print-toolbar">
        <div>
            <h1>Cetak Label Barcode Koleksi</h1>
            <p>{{ count($labels) }} label &bull; Dicetak oleh {{ $printedBy }} &bull; {{ $printedAt }}</p>
        </div>
        <button type="button" onclick="window.print()">Cetak Sekarang</button>
    </div>

    @if(count($labels))
        <div class="sheet">
            @foreach($labels as $l)
                @php
                    $b = $l['book'];
                    // Nomor panggil: DDC + huruf awal pengarang (konvensi perpustakaan).
                    $call = trim(($b['ddc'] ?? '').' '.mb_strtoupper(mb_substr($b['a'] ?? '', 0, 1)));
                    $call = $call === '' ? '—' : $call;
                @endphp
                <div class="label">
                    <div class="label-head">
                        <span class="label-brand">INOVEXA LIBRARY</span>
                        <span class="label-copies">{{ $l['index'] }}/{{ $l['total'] }}@if($l['state'] !== '') &bull; {{ $l['state'] }}@endif</span>
                    </div>
                    <div class="label-call">{{ $call }}</div>
                    <div class="label-title">{{ $b['t'] }}</div>
                    <div class="label-author">{{ $b['a'] }}</div>
                    <div class="label-barcode">{!! $lib->barcodeSvg($l['code'], 1, 34) !!}</div>
                    <div class="label-foot">
                        <span>{{ $b['s'] }}</span>
                        <span>{{ $l['code'] }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <p class="empty-note">Belum ada koleksi yang bisa dicetak labelnya.</p>
    @endif
</body>
</html>
