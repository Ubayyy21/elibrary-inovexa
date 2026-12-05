@extends('layouts.app')
@section('title', 'Membaca: ' . $b['t'] . ' — Inovexa Technologies')

@section('content')
<div style="background:var(--g);color:#fff;padding:12px 20px;border-bottom:1px solid rgba(255,255,255,.15);position:sticky;top:0;z-index:20">
    <div class="w" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
        <div style="display:flex;align-items:center;gap:12px">
            <a href="{{ route('dashboard', 'elib') }}" style="color:#fff;text-decoration:none;font-weight:600;font-size:13px;padding:6px 12px;background:rgba(255,255,255,.12);border-radius:6px"><x-icon name="arrow-left"/> Tutup Buku</a>
            <div>
                <b style="font-size:15px">{{ $b['t'] }}</b>
                <small style="display:block;color:#a9c0b2;font-size:11px">{{ $b['a'] }} · {{ $b['c'] }} · ISBN {{ $b['isbn'] ?? '-' }}</small>
            </div>
        </div>
        <div style="display:flex;gap:8px;align-items:center">
            <span class="pill" style="background:rgba(255,255,255,.14);color:#fff">Mode Baca Digital</span>
            <button class="btn k" type="button" onclick="adjustFont(-1)" style="padding:6px 12px;font-size:12px">A-</button>
            <button class="btn k" type="button" onclick="adjustFont(1)" style="padding:6px 12px;font-size:12px">A+</button>
        </div>
    </div>
</div>

<div class="w" style="max-width:960px;margin:28px auto;padding:0 20px">
    <div style="display:grid;grid-template-columns:260px 1fr;gap:28px;align-items:start">
        <!-- Panel Navigasi Bab -->
        <aside class="card" style="position:sticky;top:80px">
            <div class="lbl">DAFTAR ISI</div>
            <h3 style="margin:4px 0 12px;font-size:16px">Bab &amp; Bagian</h3>
            <div style="display:flex;flex-direction:column;gap:6px">
                @foreach($chapters as $idx => $ch)
                    <a href="{{ route('elib.read', ['id' => $b['id'], 'bab' => $idx + 1]) }}"
                       class="btn {{ $currentChapterIndex === $idx ? '' : 'ghost' }}"
                       style="text-align:left;font-size:12px;padding:10px 12px;line-height:1.3">
                        <b>Bab {{ $ch['n'] }}</b><br>
                        <span style="opacity:.85">{{ $ch['title'] }}</span>
                        <small style="display:block;opacity:.65;font-size:10px;margin-top:2px"><x-icon name="clock"/> ~{{ $ch['minutes'] }} menit baca</small>
                    </a>
                @endforeach
            </div>

            @php
                $tersedia = $lib->availableCopies($b);
                $totalKopi = (int) ($b['copies_total'] ?? count($b['copies'] ?? []));
                $dipinjam = $lib->borrowedCopies($b);
            @endphp
            <div style="border-top:1px solid var(--ln);margin-top:16px;padding-top:14px;font-size:11.5px;color:var(--t)">
                <div class="lbl" style="margin-bottom:8px">DETAIL BIBLIOGRAFI</div>
                <dl style="display:grid;grid-template-columns:auto 1fr;gap:6px 10px;margin:0;font-size:11.5px">
                    <dt style="color:var(--m)">Penulis</dt>
                    <dd style="margin:0;font-weight:600">{{ $b['a'] ?? '-' }}</dd>
                    <dt style="color:var(--m)">ISBN</dt>
                    <dd style="margin:0;font-family:monospace;font-weight:600">{{ $b['isbn'] ?? '-' }}</dd>
                    <dt style="color:var(--m)">Penerbit</dt>
                    <dd style="margin:0;font-weight:600">{{ $b['publisher'] ?? '-' }}</dd>
                    <dt style="color:var(--m)">Tahun Terbit</dt>
                    <dd style="margin:0;font-weight:600">{{ $b['year'] ?? '-' }}</dd>
                    <dt style="color:var(--m)">Kategori</dt>
                    <dd style="margin:0;font-weight:600">{{ $b['c'] ?? '-' }}</dd>
                    <dt style="color:var(--m)">Lokasi Rak</dt>
                    <dd style="margin:0;font-weight:600">{{ $b['s'] ?? '-' }}</dd>
                    <dt style="color:var(--m)">Ketersediaan</dt>
                    <dd style="margin:0;font-weight:600;color:{{ $tersedia > 0 ? 'var(--ok)' : '#dc2626' }}">{{ $tersedia > 0 ? $tersedia.' / '.$totalKopi.' tersedia' : 'Stok habis' }}</dd>
                    <dt style="color:var(--m)">Sedang Dipinjam</dt>
                    <dd style="margin:0;font-weight:600;color:#b45309">{{ $dipinjam }} / {{ $totalKopi }} eksemplar</dd>
                </dl>
                <div style="margin-top:10px">
                    <form method="POST" action="{{ route('reserve', $b['id']) }}">
                        @csrf
                        <button class="btn or" style="width:100%;font-size:11px;padding:6px 10px"><x-icon name="bookmark"/> Reservasi Buku Fisik</button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Lembar Bacaan -->
        <article class="card" style="padding:36px;line-height:1.8;background:var(--c)">
            <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid var(--ln);padding-bottom:14px;margin-bottom:20px">
                <span class="pill" style="background:var(--b);color:var(--t)">Bab {{ $currentChapter['n'] }} dari {{ count($chapters) }}</span>
                <span style="font-size:11px;color:var(--m)">Perkiraan waktu baca: {{ $currentChapter['minutes'] }} menit</span>
            </div>

            <h1 style="font-size:26px;line-height:1.2;margin:0 0 18px">{{ $currentChapter['title'] }}</h1>

            <div id="reader-body" style="font-size:16px;color:var(--t);text-align:justify">
                <p>{{ $currentChapter['body'] }}</p>
                <p>Koleksi ini disediakan secara legal oleh Inovexa Technologies bagi seluruh anggota yang terdaftar. Gunakan kutipan ini dengan bijak untuk kepentingan pembelajaran dan riset akademis.</p>
                <blockquote style="margin:20px 0;padding:12px 18px;border-left:4px solid var(--g);background:var(--b);border-radius:6px;font-style:italic">
                    “Membaca adalah dialog sunyi antara pemikiran seorang pengarang dengan kehausan intelektual sang pembaca.”
                </blockquote>
                <p>Untuk menuntaskan seluruh bab, Anda dapat berkunjung langsung ke Gedung Utama Perpustakaan di <b>{{ $b['s'] }}</b> atau meminjam melalui kartu anggota digital Anda.</p>
            </div>

            <div style="border-top:1px solid var(--ln);margin-top:32px;padding-top:18px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
                @if($currentChapterIndex > 0)
                    <a class="btn ghost" href="{{ route('elib.read', ['id' => $b['id'], 'bab' => $currentChapterIndex]) }}"><x-icon name="arrow-left"/> Bab Sebelumnya</a>
                @else
                    <span></span>
                @endif

                @if($currentChapterIndex < count($chapters) - 1)
                    <a class="btn" href="{{ route('elib.read', ['id' => $b['id'], 'bab' => $currentChapterIndex + 2]) }}">Bab Selanjutnya (Bab {{ $currentChapterIndex + 2 }}) <x-icon name="arrow-right"/></a>
                @else
                    <a class="btn or" href="{{ route('dashboard', 'elib') }}"><x-icon name="check"/> Selesai Membaca</a>
                @endif
            </div>
        </article>
    </div>
</div>

<script>
    let currentFontSize = 16;
    function adjustFont(delta) {
        currentFontSize = Math.max(13, Math.min(22, currentFontSize + delta));
        document.getElementById('reader-body').style.fontSize = currentFontSize + 'px';
    }
</script>
@endsection
