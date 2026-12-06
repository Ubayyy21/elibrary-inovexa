<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar Ambil Reservasi — Inovexa Library</title>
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
            background: #153223; color: #fff; border: none; padding: 9px 18px;
            border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer;
        }
        .sheet {
            max-width: 1100px; margin: 0 auto; background: #fff; border: 1px solid #e2e8f0;
            border-radius: 10px; padding: 22px;
        }
        .sheet-head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #153223; padding-bottom: 12px; margin-bottom: 16px; }
        .sheet-head h2 { margin: 0; font-size: 18px; }
        .sheet-head small { color: #64748b; font-size: 11px; display: block; margin-top: 3px; }
        .sheet-head .meta { text-align: right; font-size: 11px; color: #475569; }
        table { width: 100%; border-collapse: collapse; font-size: 11.5px; }
        thead th {
            background: #f1f5f9; text-align: left; padding: 8px 9px; font-size: 9.5px;
            letter-spacing: .04em; color: #475569; border-bottom: 1px solid #e2e8f0;
        }
        tbody td { padding: 9px; border-bottom: 1px solid #eef2f6; vertical-align: top; }
        tbody tr:nth-child(even) { background: #fbfcfd; }
        .code { font-family: ui-monospace, monospace; font-weight: 700; color: #153223; }
        .pill { display: inline-block; font-size: 9.5px; font-weight: 700; padding: 2px 7px; border-radius: 999px; }
        .pill-siap { background: #d1fae5; color: #065f46; }
        .pill-siapkan { background: #fef3c7; color: #b45309; }
        .locker { font-family: ui-monospace, monospace; font-weight: 700; }
        .pin { background: #153223; color: #fff; padding: 1px 6px; border-radius: 4px; font-family: ui-monospace, monospace; }
        .sign { margin-top: 28px; display: flex; justify-content: space-between; font-size: 11px; color: #475569; }
        .sign div { text-align: center; }
        .sign i { display: block; width: 180px; border-top: 1px solid #94a3b8; margin-top: 46px; padding-top: 5px; font-style: normal; }
        .barcode { line-height: 0; }
        /* Jangan pernah menskalakan barcode: pada 1 px/modul bar-nya tajam, tapi
           begitu dikecilkan sebagian (mis. 0,95x) tepinya kabur dan pemindai
           gagal membaca. Biarkan SVG memakai lebar aslinya; kolomnya dibuat
           cukup lebar untuk 12 karakter (RES-0000-000 = 187 px). */
        .barcode svg { max-width: 100%; height: auto; }
        @media print { body { background: #fff; padding: 0; } .print-toolbar { display: none; } .sheet { border: none; border-radius: 0; padding: 0; } }
    </style>
</head>
<body>
    <div class="print-toolbar">
        <div>
            <h1>Daftar Ambil Reservasi</h1>
            @php $belum = count(array_filter($rows, fn ($r) => $r['locker'] === '')); @endphp
            {{-- Jangan rapatkan direktif ke kata sebelumnya: Blade mencocokkan direktif
                 dengan \B@, jadi direktif yang menempel langsung pada huruf tidak dikenali
                 dan tercetak mentah. --}}
            <p>
                {{ count($rows) }} reservasi perlu ditindaklanjuti
                @if($belum > 0)&bull; {{ count($rows) - $belum }} sudah di loker, {{ $belum }} belum ditempatkan @endif
                &bull; Dicetak oleh {{ $officer }} &bull; {{ $printedAt->translatedFormat('d F Y, H:i') }} WIB
            </p>
        </div>
        <button type="button" onclick="window.print()">Cetak Sekarang</button>
    </div>

    <div class="sheet">
        <div class="sheet-head">
            <div>
                <h2>INOVEXA LIBRARY</h2>
                <small>Daftar ambil reservasi — Smart Locker Gate B, Lantai 1</small>
            </div>
            <div class="meta">
                Dicetak: {{ $printedAt->translatedFormat('d M Y H:i') }} WIB<br>
                Petugas: <b>{{ $officer }}</b>
            </div>
        </div>

        @if(count($rows) === 0)
            <p style="font-size:12px;color:#64748b">Tidak ada reservasi yang siap diambil saat ini.</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th style="width:92px">KODE</th>
                        <th>PEMOHON</th>
                        <th>JUDUL &amp; RAK</th>
                        <th style="width:126px">SMART LOCKER</th>
                        <th style="width:130px">BATAS AMBIL</th>
                        <th style="width:224px">BARCODE</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rows as $r)
                        <tr>
                            <td class="code">{{ $r['code'] }}</td>
                            <td>
                                <b>{{ $r['who'] }}</b><br>
                                <small style="color:#64748b">NIA: {{ $r['memberId'] }}</small>
                            </td>
                            <td>
                                <b>{{ $r['book']['t'] }}</b><br>
                                <small style="color:#64748b">{{ $r['book']['s'] }}</small>
                            </td>
                            <td>
                                @if($r['locker'] !== '')
                                    <span class="locker">{{ $r['locker'] }}</span><br>
                                    <small>PIN: <span class="pin">{{ $r['pin'] }}</span></small>
                                @else
                                    <span class="pill pill-siapkan">Belum ditempatkan</span>
                                @endif
                            </td>
                            <td>
                                {{ $r['deadline'] }}<br>
                                <span class="pill {{ $r['status'] === 'siap' ? 'pill-siap' : 'pill-siapkan' }}">{{ $r['status'] === 'siap' ? 'Siap diambil' : 'Perlu disiapkan' }}</span>
                            </td>
                            <td class="barcode">{!! $lib->barcodeSvg($r['code'], 1, 30) !!}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="sign">
                <div><i>Petugas Sirkulasi</i></div>
                <div><i>Kepala Perpustakaan</i></div>
            </div>
        @endif
    </div>
</body>
</html>
