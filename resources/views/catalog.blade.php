@extends('layouts.app')

@section('content')
<nav><div class="w">
    <a href="{{ route('home') }}" class="logo" style="text-decoration:none;color:var(--t)"><img src="{{ asset('foto/logo.jpeg') }}" alt="Logo Inovexa Technologies" style="width:42px;height:42px;object-fit:contain;border-radius:8px"><div>Inovexa<small>PUBLIC LIBRARY</small></div></a>
    <div class="links" id="navLinks">
        <a href="{{ route('home') }}#top" class="nav-link">Beranda</a>
        <a href="{{ route('catalog') }}" class="nav-link active-nav" style="background:var(--b);font-weight:600">Katalog Buku</a>
        <a href="{{ route('home') }}#layanan" class="nav-link">Layanan Warga</a>
        <a href="{{ route('home') }}#tentang" class="nav-link">Tentang</a>
    </div>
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

<div class="w">
    <section class="sec" style="padding-top:28px">
        <div class="row" style="margin-bottom:18px;flex-wrap:wrap">
            <div>
                <a href="{{ route('home') }}" style="display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:600;color:var(--m);text-decoration:none;margin-bottom:8px"><x-icon name="arrow-left" size="14"/> Kembali ke Beranda</a>
                <div class="lbl">KATALOG LENGKAP PERPUSTAKAAN</div>
                <h1 style="margin:4px 0 0;font-size:26px">Seluruh Koleksi Buku ({{ count($books) }})</h1>
            </div>
            <form class="sb" method="GET" action="{{ route('catalog') }}" style="margin:0;border:1px solid var(--ln);max-width:440px;width:100%">
                <span style="color:#555;padding-left:6px;display:inline-flex;align-items:center"><x-icon name="search"/></span>
                <input name="q" value="{{ $q }}" aria-label="Cari katalog lengkap" placeholder="Cari judul, pengarang, topik, atau ISBN...">
                @if($topic)<input type="hidden" name="topic" value="{{ $topic }}">@endif
                <button class="btn or">Cari</button>
            </form>
        </div>

        <div class="chips" style="justify-content:flex-start;margin-bottom:22px">
            <a class="chip {{ $topic === '' ? 'on' : '' }}" style="{{ $topic === '' ? '' : 'background:var(--b);color:var(--t);border:1px solid var(--ln)' }}" href="{{ route('catalog', array_filter(['q' => $q])) }}">Semua Topik</a>
            @foreach(\App\Support\Library::TOPICS as $t)
                <a class="chip {{ $topic === $t ? 'on' : '' }}" style="{{ $topic === $t ? '' : 'background:var(--b);color:var(--t);border:1px solid var(--ln)' }}" href="{{ route('catalog', array_filter(['q' => $q, 'topic' => $topic === $t ? null : $t])) }}">{{ $t }}</a>
            @endforeach
        </div>

        <div class="g3 home-featured-grid" id="grid">
            @forelse($books as $b)
                @include('partials.book-card')
            @empty
                <p style="color:var(--m)">Tidak ada buku yang cocok. <a href="{{ route('catalog') }}" style="color:var(--t);font-weight:600">Tampilkan semua koleksi</a>.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
