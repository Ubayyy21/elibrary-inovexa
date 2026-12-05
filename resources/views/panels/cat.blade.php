@php
    $covers = [
        1 => 'foto/laskar pelangi.jpeg',
        2 => 'foto/Filosofi Teras.jpeg',
        3 => 'foto/Sapiens Riwayat Singkat Umat Manusia.jpeg',
        4 => 'foto/Metodologi Penelitian Kualitatif.jpeg',
        5 => 'foto/Bumi Manusia.jpeg',
        6 => 'foto/Iwan Kenrianto.jpg',
        7 => 'foto/The Psychology of Money.jpeg',
        8 => 'foto/Prinsip Desain Antarmuka Modern.jpeg',
    ];
    $featured = $catalogBooks[0] ?? null;
@endphp

<div class="catalog-page">
    <div class="catalog-breadcrumb">PORTAL ANGGOTA <span>/</span> KATALOG BUKU</div>
    <div class="catalog-heading">
        <div>
            <h1>Eksplorasi Katalog Buku</h1>
            <p>Temukan buku fisik, e-book, dan koleksi rekomendasi yang tersedia untuk Anda.</p>
        </div>
        <a href="{{ route('dashboard', 'resv') }}" class="catalog-primary-action">+ Reservasi Buku</a>
    </div>

    <div style="display:flex;gap:18px;flex-wrap:wrap;background:#fff;border:1px solid var(--ln);border-radius:10px;padding:12px 16px;margin-bottom:16px;font-size:12px;color:var(--t)">
        <span><b style="font-size:15px">{{ $catalogStats['titles'] }}</b> Judul Buku</span>
        <span><b style="font-size:15px">{{ $catalogStats['copies'] }}</b> Total Eksemplar</span>
        <span><b style="font-size:15px;color:#059669">{{ $catalogStats['available'] }}</b> Tersedia di Rak</span>
        <span><b style="font-size:15px;color:#b45309">{{ $catalogStats['borrowed'] }}</b> Sedang Dipinjam</span>
    </div>

    <form method="GET" action="{{ route('dashboard', 'cat') }}" class="catalog-filter-card">
        <div class="catalog-search-field"><span><x-icon name="search"/></span><input name="q" value="{{ $catalogQuery }}" type="search" placeholder="Cari judul, pengarang, penerbit, ISBN, atau rak..." aria-label="Cari katalog"></div>
        <select name="category" aria-label="Filter kategori">
            <option value="">Semua Kategori</option>
            @foreach($catalogCategories as $category)
                <option value="{{ $category }}" {{ $catalogCategory === $category ? 'selected' : '' }}>{{ $category }}</option>
            @endforeach
        </select>
        <select name="sort" aria-label="Urutkan katalog">
            <option value="popular" {{ $catalogSort === 'popular' ? 'selected' : '' }}>Urutkan: Terpopuler</option>
            <option value="newest" {{ $catalogSort === 'newest' ? 'selected' : '' }}>Terbaru</option>
            <option value="title" {{ $catalogSort === 'title' ? 'selected' : '' }}>Judul A-Z</option>
        </select>
        <button type="submit" class="catalog-filter-button"><x-icon name="sliders"/> Terapkan</button>
        @if($catalogQuery !== '' || $catalogCategory !== '' || $catalogSort !== 'popular')
            <a href="{{ route('dashboard', 'cat') }}" class="catalog-reset-button">Reset</a>
        @endif
    </form>

    @if($featured)
        <section class="catalog-featured">
            <div class="catalog-featured-cover" style="background-image:url('{{ asset($covers[$featured['id']] ?? '') }}')"></div>
            <div class="catalog-featured-copy">
                <span class="catalog-eyebrow">REKOMENDASI MINGGU INI</span>
                <h2>{{ $featured['t'] }}</h2>
                <p class="catalog-author">{{ $featured['a'] }} <span>•</span> {{ $featured['c'] }}</p>
                <p class="catalog-description">Koleksi pilihan perpustakaan yang paling banyak dibaca anggota. Tersedia di rak {{ $featured['s'] }} dan dapat dipesan melalui kartu digital Anda.</p>
                <div class="catalog-featured-meta"><span>● Tersedia di rak</span><span><x-icon name="star" fill/><x-icon name="star" fill/><x-icon name="star" fill/><x-icon name="star" fill/><x-icon name="star" fill/> <b>4.8</b></span></div>
                <a href="{{ route('dashboard', 'resv') }}" class="catalog-primary-action">Reservasi Sekarang</a>
            </div>
            <div class="catalog-featured-stat"><b>92%</b><span>rating pembaca</span><hr><b>215</b><span>halaman</span></div>
        </section>
    @endif

    <div class="catalog-section-head"><div><span class="catalog-eyebrow">KOLEKSI TERSEDIA</span><h2>Semua Buku Pilihan</h2></div><span class="catalog-count">{{ count($catalogBooks) }} koleksi ditemukan</span></div>
    <div class="catalog-book-grid">
        @forelse($catalogBooks as $b)
            @include('partials.catalog-book-card', ['b' => $b, 'lib' => $lib, 'covers' => $covers])
        @empty
            <div class="catalog-empty-state"><strong>Koleksi tidak ditemukan</strong><span>Coba gunakan kata kunci atau kategori lain.</span><a href="{{ route('dashboard', 'cat') }}">Tampilkan semua koleksi</a></div>
        @endforelse
    </div>

    @if(!empty($popularBooks))
        <div class="catalog-section-head" style="margin-top:32px"><div><span class="catalog-eyebrow">PALING BANYAK DIPINJAM</span><h2>Buku Populer</h2></div><span class="catalog-count">Berdasarkan data sirkulasi</span></div>
        <div class="catalog-book-grid">
            @foreach($popularBooks as $b)
                @include('partials.catalog-book-card', ['b' => $b, 'lib' => $lib, 'covers' => $covers])
            @endforeach
        </div>
    @endif

    @if(!empty($recommendedBooks))
        <div class="catalog-section-head" style="margin-top:32px"><div><span class="catalog-eyebrow">PILIHAN UNTUK ANDA</span><h2>Rekomendasi Buku</h2></div><span class="catalog-count">Sesuai minat baca Anda</span></div>
        <div class="catalog-book-grid">
            @foreach($recommendedBooks as $b)
                @include('partials.catalog-book-card', ['b' => $b, 'lib' => $lib, 'covers' => $covers])
            @endforeach
        </div>
    @endif
</div>
