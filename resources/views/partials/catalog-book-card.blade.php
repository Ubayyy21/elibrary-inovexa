@php
    $tersedia = $lib->availableCopies($b);
    $total = (int) ($b['copies_total'] ?? count($b['copies'] ?? []));
    $dipinjam = $lib->borrowedCopies($b);
    $cover = $covers[$b['id']] ?? '';
@endphp
<article class="catalog-book-card">
    <a class="catalog-book-cover" href="{{ route('elib.read', $b['id']) }}" style="display:block;background-image:url('{{ asset($cover) }}')"><span>{{ $b['c'] }}</span></a>
    <div class="catalog-book-info">
        <span class="catalog-book-category">{{ strtoupper($b['c']) }}</span>
        <h3><a href="{{ route('elib.read', $b['id']) }}" style="color:inherit;text-decoration:none">{{ $b['t'] }}</a></h3>
        <p>{{ $b['a'] }}</p>
        <p class="catalog-book-publisher" style="color:#6b7280;font-size:12px;margin:2px 0">{{ $b['publisher'] ?? '-' }} <span>•</span> Tahun {{ $b['year'] ?? '-' }}</p>
        <small>{{ $b['s'] ?? '-' }} <span>•</span> {{ $b['h'] ?? '-' }} hlm <span>•</span> ISBN {{ $b['isbn'] ?? '-' }}</small>
        <small style="display:block;margin-top:2px;color:#b45309;font-weight:600">Dipinjam {{ $dipinjam }} dari {{ $total }} eksemplar</small>
    </div>
    <div class="catalog-book-footer">
        @if($tersedia > 0)
            <span class="catalog-available">● Tersedia {{ $tersedia }} / {{ $total }}</span>
        @else
            <span class="catalog-available" style="color:#dc2626">● Stok habis</span>
        @endif
        <a href="{{ route('elib.read', $b['id']) }}">Lihat Buku <b><x-icon name="arrow-right"/></b></a>
    </div>
</article>