{{-- Detail satu judul koleksi. Diharapkan: $b (baris collection()), $lib --}}
@php
    $callNumber = trim(($b['ddc'] ?? '').' '.mb_strtoupper(mb_substr($b['a'] ?? '', 0, 1)));
    $borrowers = array_values(array_filter($lib->loans, fn ($l) => $l['b'] === $b['id']));
@endphp

{{-- Pratinjau label RFID/barcode --}}
<div class="collection-rfid-card" style="background:#153223;color:#fff;border-radius:10px;padding:16px;margin-bottom:16px">
    <div class="collection-rfid-card-head" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
        <span class="collection-rfid-brand" style="display:inline-flex;align-items:center;gap:6px"><img src="{{ asset('foto/logo.jpeg') }}" alt="Logo Inovexa" style="width:20px;height:20px;border-radius:4px"><b style="font-size:10px">INOVEXA LIBRARY</b></span>
        <span style="background:#059669;color:#fff;font-size:9px;padding:2px 6px;border-radius:4px;font-weight:700">RFID ACTIVE</span>
    </div>
    <div style="font-size:10px;color:#a3e635;margin-bottom:2px">NO. PANGGIL (CALL NUMBER)</div>
    <div style="font-size:16px;font-weight:800;font-family:monospace;margin-bottom:8px">{{ $callNumber !== '' ? $callNumber : '—' }}</div>
    <div style="font-size:14px;font-weight:700;margin-bottom:2px">{{ $b['t'] }}</div>
    <div style="font-size:10.5px;color:#cbd5e1;margin-bottom:12px">{{ $b['a'] }}@if(($b['publisher'] ?? '') !== '') • {{ $b['publisher'] }}@endif</div>
    <div style="font-size:9.5px;color:#94a3b8;margin-bottom:4px">KODE EKSEMPLAR</div>
    <div style="font-size:11px;font-family:monospace;margin-bottom:10px">BUK-{{ str_pad((string) $b['id'], 4, '0', STR_PAD_LEFT) }}</div>
    <div style="background:#fff;padding:6px;border-radius:4px;line-height:0;text-align:center">{!! $lib->barcodeSvg($lib->copyCode($b['id']), 1, 40) !!}</div>
</div>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
    <h4 style="font-size:13.5px;font-weight:800;color:var(--t);margin:0">Detail Koleksi &amp; Fisik</h4>
    @if($b['available'] > 0)
        <span style="background:#d1fae5;color:#065f46;font-size:10px;font-weight:700;padding:2px 6px;border-radius:4px">Tersedia</span>
    @else
        <span style="background:#fee2e2;color:#b91c1c;font-size:10px;font-weight:700;padding:2px 6px;border-radius:4px">Stok Habis</span>
    @endif
</div>

<div style="margin-bottom:12px">
    <div style="display:flex;justify-content:space-between;font-size:11.5px;margin-bottom:4px">
        <span style="color:var(--m)">Ketersediaan Eksemplar</span>
        <b style="color:var(--t)">{{ $b['available'] }} / {{ $b['copies'] }} Eksemplar Siap Pinjam</b>
    </div>
    <div style="width:100%;height:6px;background:#e5e7eb;border-radius:3px;overflow:hidden">
        <div style="width:{{ $b['availablePct'] }}%;height:100%;background:{{ $b['available'] > 0 ? '#059669' : '#dc2626' }}"></div>
    </div>
    <div style="display:flex;justify-content:space-between;font-size:10px;color:var(--m);margin-top:3px">
        <span>Sisa di rak: {{ $b['available'] }} eksemplar</span>
        <span>{{ $b['borrowed'] }} sedang dipinjam</span>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;font-size:11.5px;margin-bottom:14px;background:#f9fafb;padding:10px;border-radius:8px">
    <div>
        <span style="color:var(--m);font-size:10px;display:block">Klasifikasi DDC</span>
        <b>{{ ($b['ddc'] ?? '') !== '' ? $b['ddc'] : '—' }}</b>
    </div>
    <div>
        <span style="color:var(--m);font-size:10px;display:block">Tahun Terbit</span>
        <b>{{ ($b['year'] ?? 0) > 0 ? $b['year'] : '—' }}</b>
    </div>
    <div style="margin-top:6px">
        <span style="color:var(--m);font-size:10px;display:block">Lokasi Rak</span>
        <b>{{ $b['s'] }}</b>
    </div>
    <div style="margin-top:6px">
        <span style="color:var(--m);font-size:10px;display:block">ISBN</span>
        <b>{{ ($b['isbn'] ?? '') !== '' ? $b['isbn'] : '—' }}</b>
    </div>
</div>

<div style="font-size:11.5px;font-weight:700;color:var(--t);margin-bottom:8px">EKSEMPLAR SEDANG DIPINJAM ({{ count($borrowers) }})</div>
<div style="display:flex;flex-direction:column;gap:6px;margin-bottom:14px">
    @forelse($borrowers as $l)
        @php
            $days = (int) \Carbon\Carbon::today()->diffInDays(\Carbon\Carbon::parse($l['d']), false);
            $late = $days < 0;
        @endphp
        <div style="display:flex;justify-content:space-between;align-items:center;background:#f9fafb;padding:8px 10px;border-radius:6px;font-size:11px">
            <div>
                <b>{{ $l['w'] }}</b><br>
                <small style="color:var(--m)">Jatuh tempo {{ \Carbon\Carbon::parse($l['d'])->translatedFormat('d M Y') }}</small>
            </div>
            <span style="{{ $late ? 'background:#fee2e2;color:#b91c1c' : 'background:#d1fae5;color:#065f46' }};font-size:9.5px;font-weight:700;padding:2px 6px;border-radius:4px">{{ $late ? 'Telat '.abs($days).' Hari' : 'H-'.$days }}</span>
        </div>
    @empty
        <div style="background:#f9fafb;padding:10px;border-radius:6px;font-size:11px;color:var(--m)">Semua eksemplar ada di rak.</div>
    @endforelse
</div>

<a href="{{ route('stock.labels.print') }}" target="_blank" rel="noopener" style="width:100%;background:#153223;color:#fff;border:none;padding:10px;border-radius:8px;font-size:12px;font-weight:700;margin-bottom:10px;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:6px"><x-icon name="printer"/> Cetak Label Barcode Koleksi</a>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
    <button type="button" onclick="stockEditCopies({{ $b['id'] }}, {{ $b['copies'] }}, {{ $b['borrowed'] }})" style="background:#f3f4f6;border:1px solid var(--ln);color:var(--t);padding:8px;border-radius:8px;font-size:11.5px;font-weight:600;cursor:pointer"><x-icon name="pencil"/> Ubah Eksemplar</button>
    <a href="{{ route('stock.export') }}" style="background:#f3f4f6;border:1px solid var(--ln);color:var(--t);padding:8px;border-radius:8px;font-size:11.5px;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:6px"><x-icon name="download"/> Ekspor Katalog</a>
</div>
