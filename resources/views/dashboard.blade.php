@extends('layouts.app')
@php
    $r = session('user')['role'] ?? 'member';
    $u = session('user') ?? ['n' => 'Anggota', 'role' => 'member'];
    $isMember = $r === 'member';
    $userName = $u['n'] ?? ($r === 'admin' ? 'Budi Santoso' : ($r === 'super' ? 'Ari' : 'Anggota'));
    if ($r === 'super' && ($userName === 'Super Admin' || empty($userName))) {
        $userName = 'Ari';
    }
    $userNumber = $u['id'] ?? ($r === 'admin' ? 'NIP : ASN-2026-04' : ($r === 'super' ? 'NIP : INX-ADM-2026-04' : 'INX-2026'));
    if ($r === 'super' && ($userNumber === 'super' || empty($userNumber))) {
        $userNumber = 'NIP : INX-ADM-2026-04';
    }
    $userRole = $isMember ? 'Anggota Reguler' : ($r === 'admin' ? 'Admin Pegawai & Tata Kelola' : 'Super Admin');
    $firstLetter = $r === 'super' ? 'AR' : mb_strtoupper(mb_substr($userName, 0, 1));
    $tagLabel = $isMember ? 'PORTAL ANGGOTA' : ($r === 'admin' ? 'AKTIVITAS PETUGAS SIRKULASI' : 'KONSOL SUPER ADMIN');
@endphp

@section('title', ($r === 'admin' ? 'Dashboard Admin Pegawai' : ($r === 'super' ? 'Dashboard Super Admin' : 'Dashboard Anggota')) . ' — Inovexa Technologies')

@section('content')
<div class="figma-container">
    {{-- Sidebar Kiri Hijau Tua Persis Image 2 Figma --}}
    <aside class="figma-sidebar {{ $r === 'admin' ? 'figma-sidebar-admin' : ($r === 'super' ? 'figma-sidebar-super' : '') }}">
        {{-- Area Atas: Header Gambar Perpustakaan + Hamburger & Badge PORTAL ANGGOTA --}}
        @if($r === 'admin')
            <div class="figma-admin-brand">
                <img src="{{ asset('foto/logo.jpeg') }}" alt="Logo Inovexa">
                <span><b>Inovexa Library</b><small>Sistem Sirkulasi &amp; Tata Kelola</small></span>
            </div>
            <div class="figma-admin-user-card">
                <div class="figma-avatar-circle"><span>{{ $firstLetter }}</span></div>
                <div class="figma-user-meta">
                    <b>{{ $userName }}</b>
                    <small>{{ $userRole }}</small>
                    <div class="figma-user-id">{{ $userNumber }}</div>
                </div>
            </div>
            <div class="figma-admin-nav-label">{{ $tagLabel }}</div>
        @elseif($r === 'super')
            <div class="figma-admin-brand">
                <img src="{{ asset('foto/logo.jpeg') }}" alt="Logo Inovexa">
                <span><b>Inovexa Library</b><small>Sistem Sirkulasi &amp; Tata Kelola</small></span>
            </div>
            <div class="figma-super-user-card">
                <div class="figma-avatar-circle figma-avatar-super">
                    <span>AR</span>
                    <span class="figma-avatar-status-dot"></span>
                </div>
                <div class="figma-user-meta">
                    <b>Ari</b>
                    <small>Super Admin</small>
                    <div class="figma-user-id">NIP : INX-ADM-2026-04</div>
                </div>
            </div>
        @else
            <div class="figma-sidebar-header-bg">
                <div class="figma-header-top-row">
                    <button type="button" class="figma-burger-btn" aria-label="Menu">
                        <span></span><span></span><span></span>
                    </button>
                    <span class="figma-portal-tag">{{ $tagLabel }}</span>
                </div>

                <div class="figma-user-badge-row">
                    <div class="figma-avatar-circle">
                        <span>{{ $firstLetter }}</span>
                    </div>
                    <div class="figma-user-meta">
                        <b>{{ $userName }}</b>
                        <small>{{ $userRole }}</small>
                        <div class="figma-user-id">{{ $userNumber }}</div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Navigasi Menu Vertikal Persis Image 2 Figma --}}
        <nav class="figma-side-nav">
            @foreach($menus as $m)
            @php
                $icons = [
'ov' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.6V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.6"/><path d="M9.5 21v-5.2a2.5 2.5 0 0 1 5 0V21"/></svg>',
                    'card' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="4" width="19" height="16" rx="3"/><circle cx="12" cy="10" r="2.2"/><path d="M8.3 16.2c.7-1.9 2.1-2.8 3.7-2.8s3 .9 3.7 2.8"/></svg>',
                    'loans' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 6.5v12.5"/><path d="M12 6.5C10.5 5 8.5 4.5 6 4.5H3v12.5h3c2.5 0 4.5.5 6 2"/><path d="M12 6.5C13.5 5 15.5 4.5 18 4.5h3v12.5h-3c-2.5 0-4.5.5-6 2"/></svg>',
                    'resv' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2.5"/><line x1="3" y1="10" x2="21" y2="10"/><line x1="8" y1="3" x2="8" y2="6.5"/><line x1="16" y1="3" x2="16" y2="6.5"/></svg>',
                    'elib' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="6" y="2.5" width="12" height="19" rx="2.5"/><path d="M9.5 18.5h5"/><path d="M9.5 6.5h5"/></svg>',
                    'notif' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>',
                    'circ' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
                    'stock' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>',
                    'circ_return' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>',
                    'fines' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>',
                    'reports' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>',
                    'users' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
                    'mem' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="9" cy="10" r="2"/><line x1="15" y1="8" x2="17" y2="8"/><line x1="15" y1="12" x2="17" y2="12"/><path d="M7 16h4"/></svg>',
                    'roles' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
                    'sys' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c0 .69.21 1.33.57 1.87z"/></svg>'
                ];
                $icon = $icons[$m[0]] ?? '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/></svg>';
            @endphp
            @php
                $badges = [
                    'resv' => '<span style="width:6px;height:6px;border-radius:50%;background:#f59e0b;display:inline-block;margin-left:auto"></span>',
                    'notif' => '<span style="font-size:9px;font-weight:700;background:#d97706;color:#fff;padding:1px 6px;border-radius:99px;margin-left:auto">Baru</span>',
                ];
                $badge = $badges[$m[0]] ?? '';
            @endphp
            <a href="{{ route('dashboard', $m[0]) }}" class="figma-nav-item {{ ($menu ?? 'ov') === $m[0] ? 'active-pill' : '' }}">
                <span class="figma-nav-icon" style="display:inline-flex;align-items:center;justify-content:center;opacity:0.85">{!! $icon !!}</span>
                <span class="figma-nav-text">{{ $m[1] }}</span>
                {!! $badge !!}
            </a>
            @endforeach
        </nav>

        {{-- Widget Kapasitas Backup Khusus Super Admin --}}
        @if($r === 'super')
        <div class="figma-sidebar-backup-box">
            <div class="backup-box-header">
                <span>KAPASITAS BACKUP</span>
                <span class="backup-badge">84%</span>
            </div>
            <div class="backup-progress-track">
                <div class="backup-progress-fill" style="width: 84%"></div>
            </div>
            <div class="backup-box-footer">
                <span>2.1 TB dari 2.5 TB</span>
                <span class="backup-available">Tersedia 400 GB</span>
            </div>
        </div>
        @endif

        {{-- Bagian Bawah: Tombol Keluar Sistem --}}
        <div class="figma-side-bottom">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="figma-logout-btn">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/><path d="M12 4h6a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-6"/></svg>
                    Keluar Sistem (Logout)
                </button>
            </form>
        </div>
    </aside>

    {{-- Area Konten Utama Kanan Persis Image 2 Figma --}}
    <div class="figma-main-wrapper">
        {{-- Top Header Bar --}}
        @if($r === 'super')
        <header class="figma-topbar figma-topbar-light figma-topbar-super">
            <form action="{{ route('dashboard', 'cat') }}" method="GET" class="figma-search-pill figma-search-pill-light" style="max-width:540px;flex:1;margin:0;border:0;padding:0;background:none">
                <span class="figma-search-icon" style="color:#94a3b8;display:inline-flex;align-items:center"><x-icon name="search"/></span>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari akun pengguna, role, log audit, atau ISBN...">
            </form>

            <div class="figma-topbar-actions">
                <div class="figma-server-status-pill">
                    <span class="figma-dot-green"></span>
                    <span>Database Server: Normal</span>
                </div>
                <button type="button" class="figma-bell-btn figma-bell-btn-light" title="Notifikasi" onclick="window.location='{{ route('dashboard', 'sys') }}'">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    <span class="figma-bell-dot" style="background:#ea580c"></span>
                </button>
                <div class="figma-topbar-user-pill">
                    <div class="figma-topbar-user-info" style="text-align:right">
                        <span class="topbar-user-name" style="font-weight:700">Ari</span>
                        <span class="topbar-user-role" style="color:#64748b;font-size:10.5px">Super Admin / Kepala TI</span>
                    </div>
                    <div class="figma-topbar-user-avatar" style="background:#0f172a;color:#fff;font-weight:700;font-size:12px;width:34px;height:34px;border-radius:50%;display:grid;place-items:center">AR</div>
                </div>
            </div>
        </header>
        @elseif($r === 'admin')
        <header class="figma-topbar figma-topbar-light">
            <form action="{{ route('dashboard', 'cat') }}" method="GET" class="figma-search-pill figma-search-pill-light" style="margin:0;border:0;padding:0;background:none">
                <span class="figma-search-icon" style="color:#94a3b8;display:inline-flex;align-items:center"><x-icon name="search"/></span>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari data anggota, ISBN buku, barcode transaksi...">
            </form>

            <div class="figma-topbar-actions">
                <div class="figma-time-badge figma-time-badge-light">
                    <span class="figma-dot-green"></span>
                    <small>Layanan Aktif: 08:00 - 16:30 WIB</small>
                </div>
                <button type="button" class="figma-bell-btn figma-bell-btn-light" title="Scan Barcode" onclick="BarcodeScanner.open()" style="padding:0 14px !important;border-radius:99px !important;background:#000 !important;color:#fff !important;font-size:11px !important;font-weight:600 !important;display:inline-flex !important;align-items:center !important;gap:6px !important;width:auto !important;height:34px !important;line-height:34px !important;border:none !important;cursor:pointer !important;white-space:nowrap !important">
                    <span style="font-size:13px"><x-icon name="scan-line"/></span> Scan Barcode
                </button>
                <button type="button" class="figma-bell-btn figma-bell-btn-light" title="Notifikasi" onclick="window.location='{{ route('dashboard', 'notif') }}'">
                    <span><x-icon name="bell"/></span>
                    <span class="figma-bell-dot"></span>
                </button>
                <div class="figma-topbar-user-pill">
                    <div class="figma-topbar-user-avatar">{{ $firstLetter }}</div>
                    <div class="figma-topbar-user-info">
                        <span class="topbar-user-name">{{ $userName }}</span>
                        <span class="topbar-user-role">{{ $userRole }}</span>
                    </div>
                </div>
            </div>
        </header>
        @elseif(($menu ?? '') === 'card' || ($menu ?? '') === 'resv')
        <header class="figma-topbar figma-topbar-light">
            <form action="{{ route('dashboard', 'cat') }}" method="GET" class="figma-search-pill figma-search-pill-light" style="margin:0;border:0;padding:0;background:none">
                <span class="figma-search-icon" style="color:#94a3b8;display:inline-flex;align-items:center"><x-icon name="search"/></span>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari koleksi katalog, judul buku, atau ISBN...">
            </form>

            <div class="figma-topbar-actions">
                <div class="figma-time-badge figma-time-badge-light">
                    <span class="figma-dot-green"></span>
                    <small>Layanan Sirkulasi Buka • 08.00 - 20.00 WIB</small>
                </div>
                <button type="button" class="figma-bell-btn figma-bell-btn-light" title="Notifikasi" onclick="window.location='{{ route('dashboard', 'notif') }}'">
                    <span><x-icon name="bell"/></span>
                    <span class="figma-bell-dot"></span>
                </button>
                <div class="figma-topbar-user-pill">
                    <div class="figma-topbar-user-avatar">{{ $firstLetter }}</div>
                    <div class="figma-topbar-user-info">
                        <span class="topbar-user-name">{{ $userName }}</span>
                        <span class="topbar-user-role">{{ $userRole }}</span>
                    </div>
                </div>
            </div>
        </header>
        @else
        <header class="figma-topbar figma-topbar-light">
            <form action="{{ route('dashboard', 'cat') }}" method="GET" class="figma-search-pill figma-search-pill-light" style="max-width:380px;margin:0;border:0;padding:0;background:none">
                <span class="figma-search-icon" style="color:#94a3b8;display:inline-flex;align-items:center"><x-icon name="search"/></span>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari judul, pengarang, penerbit, atau ISBN...">
            </form>

            <div class="figma-topbar-actions">
                <div class="figma-time-badge figma-time-badge-light">
                    <span class="figma-dot-green"></span>
                    <small>Layanan Perpustakaan Aktif</small>
                </div>
                <button type="button" class="figma-bell-btn figma-bell-btn-light" title="Notifikasi" onclick="window.location='{{ route('dashboard', 'notif') }}'">
                    <span><x-icon name="bell"/></span>
                    <span class="figma-bell-dot"></span>
                </button>
                <div class="figma-topbar-user-pill">
                    <div class="figma-topbar-user-avatar">{{ $firstLetter }}</div>
                    <div class="figma-topbar-user-info">
                        <span class="topbar-user-name">{{ $userName }}</span>
                        <span class="topbar-user-role">{{ $userRole }}</span>
                    </div>
                </div>
            </div>
        </header>
        @endif

        {{-- Konten Utama Panel --}}
        <main class="figma-page-content">
            @php
                $panelView = match (true) {
                    $r === 'super' && $menu === 'sys' => 'panels.super-audit',
                    $r === 'super' && $menu === 'mem' => 'panels.mem',
                    $r === 'super' && $menu === 'stock' => 'panels.stock-super',
                    $r === 'super' && $menu === 'circ' => 'panels.circ-super',
                    $r === 'super' && $menu === 'resv' => 'panels.resv-super',
                    $r === 'super' && $menu === 'elib' => 'panels.elib-super',
                    $r === 'super' && $menu === 'reports' => 'panels.reports-super',
                    $r === 'admin' && $menu === 'circ' => 'panels.circ',
                    $r === 'admin' && $menu === 'resv' => 'panels.resv-admin',
                    $r === 'admin' && $menu === 'notif' => 'panels.elib-admin',
                    default => 'panels.' . $menu,
                };
            @endphp
            @if(view()->exists($panelView))
                @include($panelView)
            @else
                @include('panels.ov')
            @endif
        </main>
    </div>
</div>

{{-- Modal Kontak / Bantuan Sirkulasi --}}
<div class="modal" id="contact-modal" role="dialog" aria-modal="true" onclick="if(event.target === this) closeModal('contact-modal')">
    <div class="modal-box">
        <button class="modal-close" type="button" onclick="closeModal('contact-modal')"><x-icon name="x"/></button>
        <div class="lbl">MEJA SIRKULASI TERPADU</div>
        <h2 style="margin:4px 0 10px">Layanan Konsultasi &amp; Pustakawan</h2>
        <p style="color:var(--m);font-size:13px;line-height:1.5">Hubungi staf sirkulasi bila memerlukan bantuan perpanjangan masa pinjam, loker drop-box, reservasi meja baca, atau validasi kartu.</p>
        <div class="card" style="background:#f9f8f6;margin-top:14px;font-size:13px;line-height:1.8">
            <b><x-icon name="phone"/> Telepon / WA Sirkulasi:</b> 0812-9876-5432<br>
            <b><x-icon name="mail"/> Pos-el Pelayanan:</b> sirkulasi@inovexa.test<br>
            <b><x-icon name="map-pin"/> Lokasi:</b> Lantai 1 Meja Sirkulasi Sentral (Buka 08.00 - 20.00 WIB)
        </div>
        <button class="btn" type="button" style="width:100%;margin-top:18px" onclick="closeModal('contact-modal')">Tutup Jendela</button>
    </div>
</div>
{{-- Modal Pemindai Barcode — dipakai tombol "Scan Barcode" di topbar admin. --}}
@if($r === 'admin')
<div class="modal" id="barcode-scan-modal" role="dialog" aria-modal="true" aria-labelledby="barcode-scan-title" onclick="if(event.target === this) BarcodeScanner.close()">
    <div class="modal-box" style="max-width:460px">
        <button class="modal-close" type="button" onclick="BarcodeScanner.close()"><x-icon name="x"/></button>
        <div class="lbl">PEMINDAI KAMERA</div>
        <h2 id="barcode-scan-title" style="margin:4px 0 6px">Scan Barcode</h2>
        <p style="font-size:12px;color:var(--m);margin:0 0 12px">Arahkan kamera ke barcode pada kartu anggota, label eksemplar, ISBN di sampul buku, atau kode transaksi.</p>

        <div class="barcode-scan-stage">
            <video id="barcode-scan-video" muted playsinline autoplay></video>
            <div class="barcode-scan-frame" aria-hidden="true"></div>
        </div>
        <p class="barcode-scan-hint" id="barcode-scan-hint">Menyiapkan kamera…</p>

        <div style="display:flex;gap:6px;margin-bottom:12px">
            <button type="button" class="modal-btn-ghost" id="barcode-scan-torch" hidden onclick="BarcodeScanner.toggleTorch()" style="flex:1;background:#f3f4f6;border:1px solid var(--ln);color:var(--t);padding:8px 10px;border-radius:8px;font-size:11.5px;font-weight:600;cursor:pointer">Senter</button>
            <button type="button" class="modal-btn-ghost" id="barcode-scan-switch" hidden onclick="BarcodeScanner.switchCamera()" style="flex:1;background:#f3f4f6;border:1px solid var(--ln);color:var(--t);padding:8px 10px;border-radius:8px;font-size:11.5px;font-weight:600;cursor:pointer">Ganti Kamera</button>
        </div>

        <form method="GET" action="{{ route('dashboard', 'cat') }}" id="barcode-scan-form">
            <div class="modal-field">
                <label class="modal-label" for="barcode-scan-target">Tujuan</label>
                {{-- Hanya katalog yang menyaring ?q= saat ini. Tambahkan panel lain
                     di sini begitu panel tersebut memakai data nyata. --}}
                <select class="modal-select" name="target" id="barcode-scan-target">
                    <option value="">Otomatis — buka katalog koleksi</option>
                    <option value="{{ route('dashboard', 'cat') }}">Katalog Koleksi</option>
                </select>
            </div>
            <div class="modal-field">
                <label class="modal-label" for="barcode-scan-input">Kode / ISBN</label>
                <input type="text" class="modal-select" name="q" id="barcode-scan-input" autocomplete="off" placeholder="Terisi otomatis dari kamera, atau ketik manual…">
            </div>
            <p id="barcode-scan-target-note" style="font-size:11px;color:var(--m);margin:0 0 14px">Hasil pindai dibuka di katalog koleksi.</p>
            <div class="modal-footer" style="display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap">
                <button type="button" class="modal-btn-ghost" onclick="BarcodeScanner.close()" style="background:#f3f4f6;border:1px solid var(--ln);color:var(--t);padding:9px 14px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer">Tutup</button>
                <button type="submit" style="background:#153223;color:#fff;border:none;padding:9px 16px;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer"><x-icon name="search"/> Cari Sekarang</button>
            </div>
        </form>

        <canvas id="barcode-scan-canvas" style="display:none"></canvas>
    </div>
</div>
@endif
@endsection
