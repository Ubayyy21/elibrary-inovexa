@extends('layouts.app')

@section('content')
@php
    $portals = [
        ['member', 'Portal Anggota (Warga)', 'Akses katalog online, reservasi buku, kartu digital, dan baca e-library secara mandiri.', 'Masuk Layanan Anggota', '', 'Akses Warga', '#dcebe2', 'id-card'],
        ['admin', 'Meja Kerja Petugas (Admin)', 'Layanan sirkulasi pinjam-kembali, input denda keterlambatan, dan pencatatan buku fisik.', 'Masuk Portal Sirkulasi', 'or', 'Akses Meja Petugas', '#f7e3cf', 'folder'],
        ['super', 'Konsol Super Admin', 'Pengaturan hak akses peran, data master pengguna, dan konfigurasi sistem perpustakaan.', 'Masuk Konsol Admin', 'nv', 'Tata Kelola Pusat', '#e2e6f0', 'settings'],
    ];
@endphp

<nav><div class="w">
    <div class="logo"><img src="{{ asset('foto/logo.jpeg') }}" alt="Logo Inovexa Technologies" style="width:42px;height:42px;object-fit:contain;border-radius:8px"><div>Inovexa<small>PUBLIC LIBRARY</small></div></div>
    <div class="links" id="navLinks">
        <a href="#top" class="nav-link active-nav" onclick="setActiveNav(this)">Beranda</a>
        <a href="#katalog" class="nav-link" onclick="setActiveNav(this)">Katalog Buku</a>
        <a href="#layanan" class="nav-link" onclick="setActiveNav(this)">Layanan Warga</a>
        <a href="#tentang" class="nav-link" onclick="setActiveNav(this)">Tentang</a>
    </div>
    <style>
    .links a.active-nav { background: var(--b) !important; font-weight: 600 !important; }
    </style>
    <script>
    function setActiveNav(el) {
        document.querySelectorAll('.links a').forEach(a => {
            a.classList.remove('active-nav');
            a.style.background = 'none';
            a.style.fontWeight = '500';
        });
        el.classList.add('active-nav');
        el.style.background = 'var(--b)';
        el.style.fontWeight = '600';
    }
    </script>
    @if(session('user'))
        <a class="btn k" href="{{ route('dashboard') }}">Dashboard</a>
        <span class="av" style="width:32px;height:32px;background:#111;color:#fff;border-radius:50%;display:grid;place-items:center;font-size:13px">{{ mb_strtoupper(mb_substr(session('user')['n'], 0, 1)) }}</span>
    @else
        <a class="btn k" href="{{ route('login') }}">Masuk Akun</a>
        <a href="{{ route('login') }}" class="av" style="width:36px;height:36px;background:#111;color:#fff;border-radius:50%;display:grid;place-items:center;text-decoration:none" title="Masuk Akun">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
        </a>
    @endif
</div></nav>

<div class="w" id="top">
    <section class="hero">
        <span class="tag"><b style="color:#f97316">●</b> SISTEM TEMU KEMBALI INFORMASI (OPAC TERPADU)</span>
        <h1>Pusat Literasi &amp; Layanan Perpustakaan Umum</h1>
        <p>Jelajahi puluhan ribu koleksi buku fisik, naskah arsip, dan repositori digital untuk seluruh warga kota.</p>

        <form class="sb" method="GET" action="{{ route('home') }}#katalog">
            <span style="color:#555;padding-left:6px"><x-icon name="search"/></span>
            <input name="q" value="{{ $q }}" aria-label="Cari katalog" placeholder="Cari judul buku, pengarang, subjek katalog (e.g. Sejarah, Fiksi)">
            @if($topic)<input type="hidden" name="topic" value="{{ $topic }}">@endif
            <button class="btn or">Cari Katalog <x-icon name="arrow-right"/></button>
        </form>

        <div class="chips">
            <span style="font-size:11px;color:#b9cbc0">Rekomendasi Topik:</span>
            @foreach(\App\Support\Library::TOPICS as $t)
                <a class="chip {{ $topic === $t ? 'on' : '' }}"
                   href="{{ route('home', ['topic' => $topic === $t ? null : $t]) }}#katalog">{{ $t }}</a>
            @endforeach
        </div>
    </section>

    <section class="sec">
        <div class="band">
            <div class="row" style="margin-bottom:18px">
                <div><div class="lbl">PORTAL AKSES PERAN</div><h2 style="margin:0">Pintu Masuk Terpadu Sistem</h2></div>
                <span style="font-size:11px;color:var(--m);max-width:300px">Akses terkelola sesuai peran terdaftar untuk memfasilitasi aktivitas operasional, penelusuran, dan sirkulasi.</span>
            </div>
            <div class="g3">
                @foreach($portals as $p)
                <div class="card">
                    <span class="pill" style="float:right">{{ $p[5] }}</span>
                    <div class="ic" style="background:{{ $p[6] }}"><x-icon :name="$p[7]"/></div>
                    <h3>{{ $p[1] }}</h3>
                    <p>{{ $p[2] }}</p>
                    <a class="btn {{ $p[4] }}" style="width:100%" href="{{ route('login', $p[0]) }}">{{ $p[3] }} <x-icon name="arrow-right"/></a>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    <section class="sec" id="katalog">
        <div class="row" style="margin-bottom:18px">
            <div><div class="lbl">KATALOG TERPILIH</div><h2 style="margin:4px 0 0">{{ $q !== '' || $topic !== '' ? 'Koleksi Pilihan & Hasil Pencarian' : 'Koleksi Pilihan Minggu Ini' }}</h2></div>
            <a class="home-more-link" href="{{ route('catalog', array_filter(['q' => $q, 'topic' => $topic])) }}">Selengkapnya <x-icon name="chevron-right"/></a>
        </div>
        <div class="g3 home-featured-grid" id="grid">
            @forelse($books as $b)
                @include('partials.book-card')
            @empty
                <p style="color:var(--m)">Tidak ada buku yang cocok. Coba kata kunci atau topik lain.</p>
            @endforelse
        </div>
    </section>

    <section class="sec" id="layanan">
        <div class="band"><div class="g3" style="grid-template-columns:repeat(auto-fit,minmax(300px,1fr))">
            <div class="card">
                <h3><x-icon name="users"/> Layanan Perpustakaan</h3>
                <p>Kemudahan akses bacaan dan fasilitas inklusif bagi publik</p>
                <ul class="ck">
                    <li><b><x-icon name="check"/> Kartu Anggota Digital Gratis</b><span>Cukup verifikasi NIK KTP Anda untuk langsung mendapatkan barcode peminjaman mandiri.</span></li>
                    <li><b><x-icon name="check"/> Bebas Denda untuk Pelajar &amp; Anak</b><span>Kebijakan pembebasan denda keterlambatan bagi anak dan siswa guna mendukung minat baca.</span></li>
                    <li><b><x-icon name="check"/> Pojok Baca Digital &amp; Akses Internet</b><span>Tersedia 30 unit komputer riset dan jaringan internet terbuka untuk seluruh pengunjung.</span></li>
                </ul>
                <a href="{{ route('register') }}" style="font-size:12px;font-weight:600;color:var(--t)">Pelajari Tata Tertib &amp; Pendaftaran Anggota <x-icon name="arrow-right"/></a>
            </div>
            <div class="card">
                <h3><x-icon name="clock"/> Jam Layanan &amp; Fasilitas</h3>
                <p>Informasi operasional gedung dan lokasi pengembalian</p>
                <div style="background:var(--b);padding:12px;border-radius:8px;margin-bottom:14px;display:flex;justify-content:space-between;align-items:center">
                    <div><small style="color:var(--m)">SENIN – SABTU</small><br><b style="font-size:16px">08.00 – 20.00 WIB</b></div>
                    <span class="pill" style="background:#dcebe2;color:var(--ok)">Layanan Penuh</span>
                </div>
                <ul class="ck">
                    <li><b><x-icon name="download"/> Drop-Box Mandiri 24 Jam</b><span>Kembalikan buku kapan saja tanpa antre melalui slot pengembalian otomatis di gerbang utama.</span></li>
                    <li><b><x-icon name="map-pin"/> Lobi Barat Perpustakaan</b><span>Gedung Perpustakaan Umum Kota, Jl. Perpustakaan Kota No. 42.</span></li>
                </ul>
                <button class="btn ghost" type="button" style="font-size:11px;padding:7px 10px" onclick="openModal('contact-modal')">Hubungi Meja Sirkulasi</button>
            </div>
        </div></div>
    </section>

    <!-- Kolom Informasi Kontak / Meja Sirkulasi Tambahan (Sesuai Permintaan) -->
    <section class="sec">
        <div class="band" style="background:var(--c);border:1px solid var(--ln);padding:32px">
            <div class="lbl" style="margin-bottom:6px">PUSAT BANTUAN</div>
            <h2 style="margin:0 0 8px;font-size:22px">Meja Sirkulasi &amp; Informasi</h2>
            <p style="color:var(--m);margin-top:0;margin-bottom:20px">Petugas siap membantu masalah pengembalian, perpanjangan pinjaman, atau aktivasi kartu anggota.</p>
            <div class="g3" style="grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px;margin-bottom:16px">
                <div class="card" style="background:var(--b);border:none;padding:16px">
                    <b><x-icon name="phone"/> Telepon</b>
                    <span style="font-size:13px;color:var(--t);display:block;margin-top:4px">(021) 555-0142</span>
                </div>
                <div class="card" style="background:var(--b);border:none;padding:16px">
                    <b><x-icon name="mail"/> Email Resmi</b>
                    <span style="font-size:13px;color:var(--t);display:block;margin-top:4px">layanan@inovexa.test</span>
                </div>
                <div class="card" style="background:var(--b);border:none;padding:16px">
                    <b><x-icon name="home"/> Lokasi Layanan</b>
                    <span style="font-size:13px;color:var(--t);display:block;margin-top:4px">Lobi Barat, Gedung Perpustakaan Umum Kota</span>
                </div>
            </div>
            <div style="font-size:12px;color:var(--m);display:flex;align-items:center;gap:6px">
                <span><x-icon name="clock"/></span> Jam respons petugas: <b>Senin–Sabtu, 08.00–20.00 WIB</b>.
            </div>
        </div>
    </section>

    <footer id="tentang">
        <div>
            <div class="logo" style="color:var(--t);margin-bottom:8px"><img src="{{ asset('foto/logo.jpeg') }}" alt="Logo Inovexa Technologies" style="width:36px;height:36px;object-fit:contain;border-radius:7px">Inovexa Public Library</div>
            Pusat literasi sipil modern yang berdedikasi melayani keterbukaan informasi, arsip daerah, serta ruang bertumbuh bagi segenap warga.
        </div>
        <div>
            <h5>LOKASI &amp; JAM OPERASIONAL</h5>
            <div>Jl. Perpustakaan Kota No. 42, Kebayoran Baru, Jakarta Selatan 12140</div>
            <div>Senin – Jumat: 08.00 – 20.00 WIB</div>
            <div>Sabtu – Minggu: 09.00 – 17.00 WIB</div>
        </div>
        <div>
            <h5>NAVIGASI CEPAT</h5>
            <div><a href="#top">Beranda Utama</a></div>
            <div><a href="#katalog">Pencarian Koleksi</a></div>
            <div><a href="{{ route('register') }}">Kartu Anggota Digital</a></div>
            <div><a href="#layanan">Visi &amp; Tata Tertib</a></div>
        </div>
        <div style="grid-column:1/-1;border-top:1px solid var(--ln);padding-top:16px;display:flex;justify-content:space-between;gap:10px;flex-wrap:wrap">
            <span>© {{ date('Y') }} Inovexa Public Library. Seluruh hak cipta dilindungi.</span>
            <span>
                <a href="#tentang">Privasi</a> &nbsp;&nbsp;
                <a href="#layanan">Aksesibilitas</a> &nbsp;&nbsp;
                <a href="#" onclick="openModal('contact-modal');return false">Kontak</a>
            </span>
        </div>
    </footer>
</div>

<div class="modal" id="contact-modal" role="dialog" aria-modal="true" aria-labelledby="contact-title" onclick="if(event.target === this) closeModal('contact-modal')">
    <div class="modal-box">
        <button class="modal-close" type="button" aria-label="Tutup" onclick="closeModal('contact-modal')"><x-icon name="x"/></button>
        <div class="lbl">PUSAT BANTUAN</div>
        <h2 id="contact-title">Meja Sirkulasi &amp; Informasi</h2>
        <p style="color:var(--m)">Petugas siap membantu masalah pengembalian, perpanjangan pinjaman, atau aktivasi kartu anggota.</p>
        <div class="card" style="background:var(--b);margin-top:14px">
            <b><x-icon name="phone"/> Telepon:</b> (021) 555-0142<br>
            <b><x-icon name="mail"/> Email:</b> layanan@inovexa.test<br>
            <b><x-icon name="home"/> Lokasi:</b> Lobi Barat, Gedung Perpustakaan Umum Kota
        </div>
        <p style="font-size:12px;color:var(--m);margin-bottom:0">Jam respons petugas: Senin–Sabtu, 08.00–20.00 WIB.</p>
    </div>
</div>
@endsection
