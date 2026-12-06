{{-- Detail & kepatuhan satu anggota. Diharapkan: $m (baris membersDirectory), $lib --}}
@php
    $expires = $m['expires']
        ? \Carbon\Carbon::parse($m['expires'])->translatedFormat('d M Y')
        : \Carbon\Carbon::today()->addYear()->translatedFormat('d M Y');
    $verified = $m['status'] !== 'Perlu Verifikasi';
    $quotaPct = min(100, (int) round($m['loans'] / 3 * 100));
    $activeLoans = array_values(array_filter($lib->loans, fn ($l) => $l['w'] === $m['name']));
@endphp

{{-- Kartu digital --}}
<div style="background:#153223;color:#fff;border-radius:10px;padding:16px;margin-bottom:16px;position:relative">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
        <span style="font-size:9px;font-weight:700;letter-spacing:.05em">INOVEXA PUBLIC LIBRARY</span>
        <span style="background:#059669;color:#fff;font-size:9px;padding:2px 6px;border-radius:4px;font-weight:700">NFC ACTIVE</span>
    </div>
    <div style="font-size:9px;color:#a9cbb7;margin-bottom:2px">KARTU IDENTITAS ANGGOTA DIGITAL</div>
    <div style="font-size:10px;color:#cbd5e1;margin-bottom:6px">NAMA LENGKAP PEMUSTAKA</div>
    <div style="font-size:14px;font-weight:800;margin-bottom:2px">{{ $m['name'] }}</div>
    <div style="font-size:10px;color:#cbd5e1;margin-bottom:12px">NIA: {{ $m['id'] }}</div>
    <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:10px">
        <div>
            <span style="font-size:8.5px;color:#94a3b8;display:block">BERLAKU HINGGA</span>
            <b style="font-size:11px">{{ $expires }}</b>
        </div>
        <div style="background:#fff;padding:4px;border-radius:4px;line-height:0">{!! $lib->barcodeSvg($m['id'], 1, 34) !!}</div>
    </div>
</div>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
    <h4 style="font-size:13px;font-weight:800;color:var(--t);margin:0">Detail &amp; Kepatuhan Anggota</h4>
    <span style="{{ $verified ? 'background:#d1fae5;color:#065f46' : 'background:#fed7aa;color:#c2410c' }};font-size:10px;font-weight:700;padding:2px 6px;border-radius:4px">{{ $verified ? 'Terverifikasi' : 'Belum Diverifikasi' }}</span>
</div>

<div style="margin-bottom:12px">
    <div style="display:flex;justify-content:space-between;font-size:11.5px;margin-bottom:4px">
        <span style="color:var(--m)">Hak Kuota Buku Fisik</span>
        <b style="color:var(--t)">{{ $m['loans'] }} / 3 Eksemplar Terpakai</b>
    </div>
    <div style="width:100%;height:6px;background:#e5e7eb;border-radius:3px;overflow:hidden">
        <div style="width:{{ $quotaPct }}%;height:100%;background:{{ $quotaPct >= 100 ? '#dc2626' : '#d97706' }}"></div>
    </div>
    <div style="display:flex;justify-content:space-between;font-size:10px;color:var(--m);margin-top:3px">
        <span>Sisa kuota: {{ max(0, 3 - $m['loans']) }} Buku</span>
        <span style="color:#059669;font-weight:600">E-Library: Akses Penuh</span>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;font-size:11px;margin-bottom:14px;background:#f9fafb;padding:10px;border-radius:8px">
    <div>
        <span style="color:var(--m);font-size:9.5px;display:block">NIK Terdaftar</span>
        <b>{{ $m['nik'] !== '' ? $m['nik'] : '—' }}</b>
    </div>
    <div>
        <span style="color:var(--m);font-size:9.5px;display:block">Kategori Anggota</span>
        <b>{{ $m['category'] }}</b>
    </div>
    <div style="margin-top:4px">
        <span style="color:var(--m);font-size:9.5px;display:block">Denda Berjalan</span>
        <b style="color:{{ $m['fines'] > 0 ? '#dc2626' : 'var(--t)' }}">{{ $lib->rp($m['fines']) }}</b>
    </div>
    <div style="margin-top:4px">
        <span style="color:var(--m);font-size:9.5px;display:block">Terdaftar Sejak</span>
        <b>{{ $m['reg_date'] !== '' ? $m['reg_date'] : '—' }}</b>
    </div>
</div>

<div style="font-size:11.5px;font-weight:700;color:var(--t);margin-bottom:8px">BUKU SEDANG DIPINJAM ({{ count($activeLoans) }})</div>
<div style="display:flex;flex-direction:column;gap:6px;margin-bottom:14px">
    @forelse($activeLoans as $loan)
        @php
            $b = $lib->book($loan['b']);
            $days = (int) \Carbon\Carbon::today()->diffInDays(\Carbon\Carbon::parse($loan['d']), false);
            $late = $days < 0;
        @endphp
        <div style="display:flex;justify-content:space-between;align-items:center;background:#f9fafb;padding:8px 10px;border-radius:6px;font-size:11px">
            <div>
                <b>{{ \Illuminate\Support\Str::limit($b['t'] ?? 'Buku', 22) }}</b><br>
                <small style="color:var(--m)">{{ $b['s'] ?? 'Rak' }}</small>
            </div>
            <span style="{{ $late ? 'background:#fee2e2;color:#b91c1c' : 'background:#d1fae5;color:#065f46' }};font-size:9.5px;font-weight:700;padding:2px 6px;border-radius:4px">{{ $late ? 'Telat '.abs($days).' Hari' : 'H-'.$days.' Jatuh Tempo' }}</span>
        </div>
    @empty
        <div style="background:#f9fafb;padding:10px;border-radius:6px;font-size:11px;color:var(--m)">Tidak ada pinjaman aktif.</div>
    @endforelse
</div>

<form method="POST" action="{{ route('members.extend') }}" style="margin:0 0 10px">
    @csrf
    <input type="hidden" name="id" value="{{ $m['id'] }}">
    <input type="hidden" name="years" value="1">
    <button type="submit" style="width:100%;background:#e5e7eb;color:var(--t);border:none;padding:10px;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer"><x-icon name="clock"/> Perpanjang Masa Aktif 1 Tahun</button>
</form>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
    @if(! $verified)
        <form method="POST" action="{{ route('members.verify') }}" style="margin:0">
            @csrf
            <input type="hidden" name="id" value="{{ $m['id'] }}">
            <button type="submit" style="width:100%;background:#f3f4f6;border:1px solid var(--ln);color:var(--t);padding:8px;border-radius:8px;font-size:11px;font-weight:600;cursor:pointer"><x-icon name="circle-check"/> Verifikasi</button>
        </form>
    @endif
    <a href="{{ route('members.cards.print') }}" target="_blank" rel="noopener" style="background:#f3f4f6;border:1px solid var(--ln);color:var(--t);padding:8px;border-radius:8px;font-size:11px;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:6px"><x-icon name="printer"/> Cetak Smartcard</a>
</div>
