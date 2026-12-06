{{--
    Proses Peminjaman & Pengembalian (admin sirkulasi).
    Seluruh angka & baris diambil dari data nyata App\Support\Library:
    pinjaman aktif, antrean Drop Box, dan denda yang sudah diverifikasi kasir.
--}}
@php
    $rows = $lib->circRows();
    $summary = $lib->circSummary();
    $members = $lib->borrowers();
    $collection = $lib->collection();
    $availableBooks = array_values(array_filter($collection, fn ($b) => $b['available'] > 0));

    // Sub-tab memakai satu definisi supaya hitungan & filter tidak bisa berbeda.
    $tabs = [
        'semua' => ['label' => 'Semua Transaksi', 'fn' => fn ($r) => true],
        'pinjam' => ['label' => 'Peminjaman Aktif', 'fn' => fn ($r) => $r['kind'] === 'pinjam'],
        'dropbox' => ['label' => 'Drop Box', 'fn' => fn ($r) => $r['kind'] === 'dropbox'],
        'terlambat' => ['label' => 'Keterlambatan & Sanksi', 'fn' => fn ($r) => $r['kind'] === 'pinjam' && $r['late']],
        'denda' => ['label' => 'Denda Terverifikasi', 'fn' => fn ($r) => $r['kind'] === 'denda'],
    ];
    $counts = [];
    foreach ($tabs as $key => $tab) {
        $counts[$key] = count(array_filter($rows, $tab['fn']));
    }
@endphp

<div class="circulation-management-page" style="max-width:1450px;margin:0 auto">
    <div class="circulation-management-heading" style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:16px;gap:12px;flex-wrap:wrap">
        <div>
            <div style="font-size:10px;color:var(--m);font-weight:700;letter-spacing:.05em;margin-bottom:3px">Dashboard Admin Sirkulasi &rsaquo; Proses Peminjaman &amp; Pengembalian</div>
            <h2 style="font-size:22px;font-weight:800;color:var(--t);margin:0">Proses Peminjaman &amp; Pengembalian</h2>
            <span style="font-size:9.5px;background:#e5e7eb;color:var(--t);padding:2px 8px;border-radius:4px;font-weight:600;display:inline-block;margin-top:4px">Modul Sirkulasi Loket Mandiri &amp; Meja Petugas</span>
            <p style="font-size:11.5px;color:var(--m);margin:4px 0 0">Layanan terpadu sirkulasi buku fisik: peminjaman kilat via RFID/Barcode, verifikasi kuota anggota, perpanjangan masa pinjam, pengembalian eksemplar, serta kalkulasi denda otomatis.</p>
        </div>
        <div class="circ-heading-actions" style="display:flex;gap:8px;flex-wrap:wrap">
            <button type="button" onclick="openModal('kiosk-modal')" style="background:#fff;border:1px solid var(--ln);color:var(--t);padding:7px 12px;border-radius:8px;font-size:11.5px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px"><x-icon name="settings"/> Mode Cepat (Kiosk Scan)</button>
            <button type="button" onclick="openModal('dropbox-modal')" style="background:#fff;border:1px solid var(--ln);color:var(--t);padding:7px 12px;border-radius:8px;font-size:11.5px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px"><x-icon name="package"/> Pengembalian Massal (Drop Box)@if($summary['dropBox'] > 0)<span style="background:#d97706;color:#fff;font-size:9px;font-weight:700;padding:1px 6px;border-radius:99px">{{ $summary['dropBox'] }}</span>@endif</button>
            <button type="button" onclick="openModal('trx-modal')" style="background:#153223;color:#fff;border:none;padding:7px 14px;border-radius:8px;font-size:11.5px;font-weight:700;cursor:pointer">+ Transaksi Peminjaman Baru</button>
        </div>
    </div>

    <!-- Statistik -->
    <div class="circulation-management-stats" style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:18px">
        <div style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:14px;position:relative">
            <span style="font-size:10px;color:var(--m);font-weight:700;display:block;margin-bottom:6px">PEMINJAMAN AKTIF</span>
            <div style="font-size:22px;font-weight:800;color:var(--t)">{{ $summary['activeLoans'] }} <span style="font-size:11px;font-weight:normal;color:var(--m)">Eksemplar</span></div>
            <span style="font-size:10px;color:#059669;font-weight:600;background:#ecfdf5;padding:2px 6px;border-radius:4px;display:inline-block;margin-top:6px"><x-icon name="users"/> {{ $summary['borrowers'] }} anggota meminjam</span>
        </div>

        <div style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:14px;position:relative">
            <span style="font-size:10px;color:var(--m);font-weight:700;display:block;margin-bottom:6px">HARUS SEGERA KEMBALI</span>
            <div style="font-size:22px;font-weight:800;color:var(--t)">{{ $summary['dueSoon'] }} <span style="font-size:11px;font-weight:normal;color:var(--m)">Buku</span></div>
            <span style="font-size:10px;color:var(--m);display:block;margin-top:6px">● Jatuh tempo dalam 3 hari ke depan</span>
            <span style="position:absolute;right:14px;top:14px;color:#15803d"><x-icon name="book-open"/></span>
        </div>

        <div style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:14px;position:relative">
            <span style="font-size:10px;color:var(--m);font-weight:700;display:block;margin-bottom:6px">ANTREAN DROP BOX</span>
            <div style="font-size:22px;font-weight:800;color:var(--t)">{{ $summary['dropBox'] }} <span style="font-size:11px;font-weight:normal;color:var(--m)">Buku</span></div>
            @if($summary['dropBox'] > 0)
                <span style="font-size:10px;color:#b45309;font-weight:600;background:#fef3c7;padding:2px 6px;border-radius:4px;display:inline-block;margin-top:6px"><x-icon name="triangle-alert"/> Menunggu verifikasi petugas</span>
            @else
                <span style="font-size:10px;color:#059669;font-weight:600;background:#ecfdf5;padding:2px 6px;border-radius:4px;display:inline-block;margin-top:6px">● Antrean bersih</span>
            @endif
            <span style="position:absolute;right:14px;top:14px;color:#059669"><x-icon name="package"/></span>
        </div>

        <div style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:14px;position:relative">
            <span style="font-size:10px;color:var(--m);font-weight:700;display:block;margin-bottom:6px">DENDA BERJALAN</span>
            <div style="font-size:22px;font-weight:800;color:var(--t)">{{ $lib->rp($summary['fineTotal']) }}</div>
            @if($summary['late'] > 0)
                <span style="font-size:10px;color:#dc2626;font-weight:600;background:#fee2e2;padding:2px 6px;border-radius:4px;display:inline-block;margin-top:6px"><x-icon name="triangle-alert"/> Dari {{ $summary['late'] }} pinjaman terlambat</span>
            @else
                <span style="font-size:10px;color:#059669;font-weight:600;background:#ecfdf5;padding:2px 6px;border-radius:4px;display:inline-block;margin-top:6px">● Tidak ada keterlambatan</span>
            @endif
            <span style="position:absolute;right:14px;top:14px;color:#b45309"><x-icon name="credit-card"/></span>
        </div>
    </div>

    <div class="circulation-management-grid" style="display:grid;grid-template-columns:1fr 340px;gap:20px">
        <div style="min-width:0">
            <!-- Toolbar -->
            <div class="circulation-management-toolbar" style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:12px;margin-bottom:14px;display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                <div style="flex:1;min-width:180px;position:relative">
                    <span style="position:absolute;left:12px;top:9px;color:var(--m);font-size:12px"><x-icon name="search"/></span>
                    <input type="text" id="circ-search" oninput="circFilter()" placeholder="Cari No. Transaksi, NIA Anggota, Barcode Buku..." style="width:100%;padding:8px 12px 8px 34px;border:1px solid var(--ln);border-radius:6px;font-size:12px">
                </div>
                <select id="circ-kind" onchange="circFilter()" style="padding:8px 12px;border:1px solid var(--ln);border-radius:6px;font-size:12px;background:#fff">
                    <option value="">Semua Jenis Transaksi</option>
                    <option value="pinjam">Peminjaman Aktif</option>
                    <option value="dropbox">Drop Box</option>
                    <option value="denda">Denda Terverifikasi</option>
                </select>
                <select id="circ-sort" onchange="circFilter()" style="padding:8px 12px;border:1px solid var(--ln);border-radius:6px;font-size:12px;background:#fff">
                    <option value="trx">Transaksi Terkini</option>
                    <option value="due">Jatuh Tempo Terdekat</option>
                    <option value="fine">Denda Terbesar</option>
                    <option value="name">Nama Anggota (A-Z)</option>
                </select>
                <a href="{{ route('reports.circulation.export') }}" title="Unduh laporan sirkulasi (CSV)" style="background:#fff;border:1px solid var(--ln);padding:8px 10px;border-radius:6px;font-size:12px;cursor:pointer;text-decoration:none;color:var(--t);display:inline-flex"><x-icon name="download"/></a>
            </div>

            <!-- Sub Tabs -->
            <div class="circulation-management-tabs" style="display:flex;gap:8px;margin-bottom:12px;align-items:center;flex-wrap:wrap">
                @foreach($tabs as $key => $tab)
                    <button type="button" class="circ-tab" data-tab="{{ $key }}" onclick="circTab(this)" style="background:{{ $loop->first ? '#153223' : '#f3f4f6' }};color:{{ $loop->first ? '#fff' : 'var(--m)' }};border:none;padding:5px 12px;border-radius:20px;font-size:11.5px;font-weight:{{ $loop->first ? '700' : '600' }};cursor:pointer">{{ $tab['label'] }} ({{ $counts[$key] }})</button>
                @endforeach
            </div>

            <!-- Tabel transaksi -->
            <div class="circulation-management-table" style="background:#fff;border:1px solid var(--ln);border-radius:10px;overflow:hidden">
                <div style="overflow-x:auto">
                    <table style="width:100%;border-collapse:collapse;text-align:left;font-size:12px">
                        <thead>
                            <tr style="background:#f9fafb;border-bottom:1px solid var(--ln);color:var(--m);font-size:10.5px;font-weight:700">
                                <th style="padding:12px">ID &amp; JENIS TRANSAKSI</th>
                                <th style="padding:12px">DATA ANGGOTA / PEMINJAM</th>
                                <th style="padding:12px">KOLEKSI &amp; EKSEMPLAR</th>
                                <th style="padding:12px">JENIS &amp; DURASI</th>
                                <th style="padding:12px">STATUS</th>
                                <th style="padding:12px;text-align:right">AKSI</th>
                            </tr>
                        </thead>
                        <tbody id="circ-tbody">
                            @forelse($rows as $i => $r)
                                @php
                                    $b = $r['book'];
                                    $initials = mb_strtoupper(mb_substr($r['who'], 0, 1).(mb_strpos($r['who'], ' ') ? mb_substr($r['who'], mb_strpos($r['who'], ' ') + 1, 1) : ''));
                                @endphp
                                <tr class="circ-row"
                                    data-index="{{ $i }}"
                                    data-kind="{{ $r['kind'] }}"
                                    data-late="{{ $r['late'] ? '1' : '0' }}"
                                    data-due="{{ $r['due'] ?: '9999-12-31' }}"
                                    data-fine="{{ $r['fine'] }}"
                                    data-name="{{ mb_strtolower($r['who']) }}"
                                    data-search="{{ mb_strtolower($r['no'].' '.$r['who'].' '.$b['t'].' '.$b['a'].' '.($b['isbn'] ?? '')) }}"
                                    {{-- Judul Drop Box/Terlambat diberi latar agar mudah dikenali --}}
                                    style="border-bottom:1px solid var(--ln);{{ $r['kind'] === 'dropbox' ? 'background:#fffbeb' : ($r['late'] ? 'background:#fef2f2' : '') }}">
                                    <td style="padding:12px">
                                        <b style="color:var(--t)">{{ $r['no'] }}</b><br>
                                        @if($r['kind'] === 'dropbox')
                                            <small style="color:var(--m)">{{ $r['at'] }}</small><br>
                                            <span style="font-size:10px;color:#b45309;font-weight:600">{{ $r['note'] }}</span>
                                        @elseif($r['kind'] === 'denda')
                                            <small style="color:var(--m)">Selesai &middot; Kasir</small><br>
                                            <span style="font-size:10px;color:#059669;font-weight:600">Lunas ({{ $r['method'] }})</span>
                                        @else
                                            <small style="color:var(--m)">Jatuh tempo {{ \Carbon\Carbon::parse($r['due'])->translatedFormat('d M Y') }}</small><br>
                                            <span style="font-size:10px;color:#059669;font-weight:600">Loket Sirkulasi 1</span>
                                        @endif
                                    </td>
                                    <td style="padding:12px">
                                        <div style="display:flex;align-items:center;gap:8px">
                                            <div style="width:26px;height:26px;border-radius:50%;background:#153223;color:#fff;display:grid;place-items:center;font-size:11px;font-weight:700;flex-shrink:0">{{ $initials }}</div>
                                            <div style="min-width:0">
                                                <b style="color:var(--t)">{{ $r['who'] }}</b><br>
                                                <small style="color:var(--m)">{{ $lib->memberCodeFor($r['who']) }}</small><br>
                                                <span style="font-size:10px;color:#0284c7">Kuota {{ $lib->quota($r['who'])['used'] }}/{{ $lib->quota($r['who'])['limit'] }} eksemplar</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td style="padding:12px">
                                        <b style="color:var(--t)">{{ mb_strimwidth($b['t'], 0, 26, '…') }}</b><br>
                                        <small style="color:var(--m)">{{ $lib->copyCode($b['id']) }} &middot; {{ ($b['isbn'] ?? '') !== '' ? 'ISBN '.$b['isbn'] : 'Tanpa ISBN' }}</small><br>
                                        <small style="color:var(--m)">{{ $b['s'] }}</small>
                                    </td>
                                    <td style="padding:12px">
                                        @if($r['kind'] === 'dropbox')
                                            <b style="color:var(--t)">Pengembalian Massal</b><br>
                                            <small style="color:var(--m)">Dititipkan tanpa petugas</small>
                                        @elseif($r['kind'] === 'denda')
                                            <b style="color:var(--t)">Pengembalian</b><br>
                                            <small style="color:var(--m)">Denda dibayar {{ $r['method'] }}</small>
                                        @else
                                            <b style="color:var(--t)">{{ $r['extensions'] > 0 ? 'Perpanjangan ('.$r['extensions'].'x)' : 'Peminjaman Baru' }}</b><br>
                                            @if($r['late'])
                                                <small style="color:#dc2626">Telat {{ abs($r['daysLeft']) }} hari &middot; Denda {{ $lib->rp($r['fine']) }}</small>
                                            @else
                                                <small style="color:#059669">Sisa {{ $r['daysLeft'] }} hari</small>
                                            @endif
                                            <br><small style="color:var(--m)">Durasi: {{ $r['duration'] }} Hari</small>
                                        @endif
                                    </td>
                                    <td style="padding:12px">
                                        @if($r['kind'] === 'dropbox')
                                            <span style="background:#fef3c7;color:#b45309;font-size:10.5px;font-weight:700;padding:2px 8px;border-radius:4px">Menunggu Verifikasi</span>
                                        @elseif($r['kind'] === 'denda')
                                            <span style="background:#e5e7eb;color:#374151;font-size:10.5px;font-weight:700;padding:2px 8px;border-radius:4px">Selesai</span>
                                        @elseif($r['late'])
                                            <span style="background:#fee2e2;color:#b91c1c;font-size:10.5px;font-weight:700;padding:2px 8px;border-radius:4px">Terlambat</span>
                                        @else
                                            <span style="background:#d1fae5;color:#065f46;font-size:10.5px;font-weight:700;padding:2px 8px;border-radius:4px">● Aktif</span>
                                        @endif
                                    </td>
                                    <td style="padding:12px;text-align:right;white-space:nowrap">
                                        <button type="button" title="Lihat detail transaksi" onclick="circDetail({{ $i }})" style="background:none;border:none;cursor:pointer;font-size:14px;margin-right:4px"><x-icon name="eye"/></button>
                                        @if($r['kind'] === 'pinjam' && ! $r['late'])
                                            <form method="POST" action="{{ route('circ.extend') }}" style="display:inline">
                                                @csrf
                                                <input type="hidden" name="b" value="{{ $b['id'] }}">
                                                <input type="hidden" name="w" value="{{ $r['who'] }}">
                                                <button type="submit" title="Perpanjang masa pinjam" style="background:none;border:none;cursor:pointer;font-size:14px;margin-right:4px"><x-icon name="clock"/></button>
                                            </form>
                                        @endif
                                        @if($r['kind'] === 'pinjam')
                                            <form method="POST" action="{{ route('circ.dropbox') }}" style="display:inline">
                                                @csrf
                                                <input type="hidden" name="b" value="{{ $b['id'] }}">
                                                <input type="hidden" name="w" value="{{ $r['who'] }}">
                                                <input type="hidden" name="note" value="Drop Box Lobi B1">
                                                <button type="submit" title="Titipkan ke Drop Box" style="background:none;border:none;cursor:pointer;font-size:14px"><x-icon name="package"/></button>
                                            </form>
                                        @elseif($r['kind'] === 'dropbox')
                                            <form method="POST" action="{{ route('circ.dropbox.verify') }}" style="display:inline">
                                                @csrf
                                                <input type="hidden" name="b" value="{{ $b['id'] }}">
                                                <input type="hidden" name="w" value="{{ $r['who'] }}">
                                                <input type="hidden" name="method" value="Tunai">
                                                <button type="submit" title="Verifikasi pengembalian" style="background:none;border:none;cursor:pointer;font-size:14px"><x-icon name="check"/></button>
                                            </form>
                                        @else
                                            <a href="{{ route('reports.circulation.export') }}" title="Unduh laporan" style="background:none;border:none;cursor:pointer;font-size:14px;color:var(--t);text-decoration:none"><x-icon name="download"/></a>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" style="padding:24px;text-align:center;color:var(--m)">Belum ada transaksi sirkulasi.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div id="circ-empty" style="display:none;padding:24px;text-align:center;color:var(--m);font-size:12px">Tidak ada transaksi yang cocok dengan filter.</div>
                <div style="padding:12px 16px;display:flex;justify-content:space-between;align-items:center;background:#f9fafb;font-size:11.5px;color:var(--m)">
                    <span>Menampilkan <b id="circ-count">{{ count($rows) }}</b> dari <b>{{ count($rows) }}</b> transaksi sirkulasi</span>
                    <span>{{ $summary['copiesOut'] }} eksemplar tercatat keluar dari rak</span>
                </div>
            </div>
        </div>

        <!-- Sidebar detail -->
        <div class="circulation-management-detail" style="background:#fff;border:1px solid var(--ln);border-radius:12px;padding:16px;height:fit-content">
            @forelse($rows as $i => $r)
                @php
                    $b = $r['book'];
                    $q = $lib->quota($r['who']);
                    $memberRow = collect($members)->firstWhere('name', $r['who']);
                @endphp
                <div class="circ-detail-pane" id="circ-detail-{{ $i }}" style="display:{{ $loop->first ? 'block' : 'none' }}">
                    <div class="circulation-rfid-card" style="background:#153223;color:#fff;border-radius:10px;padding:16px;margin-bottom:16px;position:relative">
                        <div class="circulation-rfid-card-head">
                            <span class="circulation-rfid-brand"><span class="circulation-rfid-mark" aria-hidden="true"><x-icon name="corner-down-right"/></span><span><b>INOVEXA<br>CIRCULATION</b><small>SMART DESK CHECKOUT<br>RFID SYSTEM</small></span></span>
                            <span class="circulation-rfid-ready"><i></i><span>{{ $r['kind'] === 'dropbox' ? 'DROP<br>BOX' : 'SCANNER<br>READY' }}</span></span>
                        </div>
                        <div class="circulation-rfid-number-label">NO. TRANSAKSI SIRKULASI</div>
                        <div class="circulation-rfid-number">{{ $r['no'] }}</div>
                        <div class="circulation-rfid-member">{{ $r['who'] }} ({{ $memberRow['role'] ?? 'Anggota' }})</div>
                        <div class="circulation-rfid-meta">{{ $lib->memberCodeFor($r['who']) }} &bull; Loket Sirkulasi 1</div>
                        <div class="circulation-rfid-footer">
                            <div><small>READER UID CHIP</small><b>RDR-DESK-01-SECURE</b></div>
                            <div class="circulation-rfid-barcode"><i></i><small>BARCODE {{ $b['id'] }}</small></div>
                        </div>
                    </div>

                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
                        <h4 style="font-size:13.5px;font-weight:800;color:var(--t);margin:0">Detail Transaksi &amp; Validasi</h4>
                        @if($r['kind'] === 'dropbox')
                            <span style="background:#fef3c7;color:#b45309;font-size:10px;font-weight:700;padding:2px 6px;border-radius:4px">Antre Verifikasi</span>
                        @elseif($r['late'])
                            <span style="background:#fee2e2;color:#b91c1c;font-size:10px;font-weight:700;padding:2px 6px;border-radius:4px">Perlu Tindakan</span>
                        @else
                            <span style="background:#d1fae5;color:#065f46;font-size:10px;font-weight:700;padding:2px 6px;border-radius:4px">Valid &amp; Aktif</span>
                        @endif
                    </div>

                    <div style="margin-bottom:12px">
                        <div style="display:flex;justify-content:space-between;font-size:11.5px;margin-bottom:4px">
                            <span style="color:var(--m)">Kuota Peminjaman Anggota</span>
                            <b style="color:var(--t)">{{ $q['used'] }} / {{ $q['limit'] }} Eksemplar Terpakai</b>
                        </div>
                        <div style="width:100%;height:6px;background:#e5e7eb;border-radius:3px;overflow:hidden">
                            <div style="width:{{ $q['pct'] }}%;height:100%;background:{{ $q['left'] > 0 ? '#059669' : '#dc2626' }}"></div>
                        </div>
                        <div style="display:flex;justify-content:space-between;font-size:10px;color:var(--m);margin-top:3px">
                            <span>{{ $q['left'] > 0 ? 'Sisa kuota: '.$q['left'].' buku lagi' : 'Kuota penuh' }}</span>
                            <span style="color:{{ $r['fine'] > 0 ? '#dc2626' : '#059669' }};font-weight:600">{{ $r['fine'] > 0 ? 'Tanggungan '.$lib->rp($r['fine']) : 'Bebas Tanggungan Denda' }}</span>
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;font-size:11.5px;margin-bottom:14px;background:#f9fafb;padding:10px;border-radius:8px">
                        <div>
                            <span style="color:var(--m);font-size:10px;display:block">Jatuh Tempo</span>
                            <b>{{ $r['due'] !== '' ? \Carbon\Carbon::parse($r['due'])->translatedFormat('d M Y') : '—' }}</b>
                        </div>
                        <div>
                            <span style="color:var(--m);font-size:10px;display:block">Petugas Loket</span>
                            <b>{{ session('user')['n'] ?? 'Budi Santoso' }}</b>
                        </div>
                        <div style="margin-top:6px">
                            <span style="color:var(--m);font-size:10px;display:block">Status Keanggotaan</span>
                            <b style="color:{{ ($memberRow['status'] ?? '') === 'Aktif' ? '#059669' : '#b45309' }}">{{ $memberRow['status'] ?? 'Aktif' }}</b>
                        </div>
                        <div style="margin-top:6px">
                            <span style="color:var(--m);font-size:10px;display:block">Perpanjangan</span>
                            <b>{{ $r['extensions'] }} / 2 kali</b>
                        </div>
                    </div>

                    <div style="font-size:11.5px;font-weight:700;color:var(--t);margin-bottom:8px">EKSEMPLAR DIPROSES</div>
                    <div style="display:flex;flex-direction:column;gap:6px;margin-bottom:14px">
                        <div style="display:flex;justify-content:space-between;align-items:center;background:#f9fafb;padding:8px 10px;border-radius:6px;font-size:11px;gap:8px">
                            <div style="min-width:0">
                                <b>{{ $lib->copyCode($b['id']) }}</b> &bull; {{ mb_strimwidth($b['t'], 0, 22, '…') }}<br>
                                <small style="color:var(--m)">{{ $b['s'] }} &middot; DDC {{ ($b['ddc'] ?? '') !== '' ? $b['ddc'] : '—' }}</small>
                            </div>
                            <span style="background:{{ $r['kind'] === 'dropbox' ? '#fef3c7;color:#b45309' : ($r['late'] ? '#fee2e2;color:#b91c1c' : '#d1fae5;color:#065f46') }};font-size:9.5px;font-weight:700;padding:2px 6px;border-radius:4px;flex-shrink:0">{{ $r['kind'] === 'dropbox' ? 'Dikembalikan' : ($r['late'] ? 'Terlambat' : 'Dipinjam') }}</span>
                        </div>
                    </div>

                    <a href="{{ route('reports.circulation.export') }}" target="_blank" rel="noopener" style="width:100%;background:#153223;color:#fff;border:none;padding:10px;border-radius:8px;font-size:12px;font-weight:700;margin-bottom:10px;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:6px"><x-icon name="printer"/> Cetak Struk Transaksi</a>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
                        @if($r['kind'] === 'pinjam')
                            <form method="POST" action="{{ route('circ.dropbox') }}">
                                @csrf
                                <input type="hidden" name="b" value="{{ $b['id'] }}">
                                <input type="hidden" name="w" value="{{ $r['who'] }}">
                                <input type="hidden" name="note" value="Drop Box Lobi B1">
                                <button type="submit" style="width:100%;background:#f3f4f6;border:1px solid var(--ln);color:var(--t);padding:8px;border-radius:8px;font-size:11.5px;font-weight:600;cursor:pointer"><x-icon name="package"/> Proses Kembali</button>
                            </form>
                            <form method="POST" action="{{ route('circ.extend') }}">
                                @csrf
                                <input type="hidden" name="b" value="{{ $b['id'] }}">
                                <input type="hidden" name="w" value="{{ $r['who'] }}">
                                <button type="submit" {{ $r['late'] ? 'disabled' : '' }} title="{{ $r['late'] ? 'Pinjaman terlambat tidak bisa diperpanjang' : 'Perpanjang masa pinjam' }}" style="width:100%;background:#f3f4f6;border:1px solid var(--ln);color:var(--t);padding:8px;border-radius:8px;font-size:11.5px;font-weight:600;cursor:{{ $r['late'] ? 'not-allowed' : 'pointer' }};opacity:{{ $r['late'] ? '.5' : '1' }}"><x-icon name="clock"/> Perpanjang Masa</button>
                            </form>
                        @elseif($r['kind'] === 'dropbox')
                            <form method="POST" action="{{ route('circ.dropbox.verify') }}" style="grid-column:1/-1">
                                @csrf
                                <input type="hidden" name="b" value="{{ $b['id'] }}">
                                <input type="hidden" name="w" value="{{ $r['who'] }}">
                                <input type="hidden" name="method" value="Tunai">
                                <button type="submit" style="width:100%;background:#153223;border:none;color:#fff;padding:8px;border-radius:8px;font-size:11.5px;font-weight:700;cursor:pointer"><x-icon name="check"/> Verifikasi Pengembalian</button>
                            </form>
                        @else
                            <div style="grid-column:1/-1;background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;padding:8px;border-radius:8px;font-size:11px;text-align:center">Transaksi selesai — denda sudah diverifikasi kasir.</div>
                        @endif
                    </div>
                </div>
            @empty
                <p style="color:var(--m);font-size:12px;margin:0">Belum ada transaksi untuk ditampilkan.</p>
            @endforelse
        </div>
    </div>
</div>

{{-- Modal: Mode Cepat (Kiosk Scan) --}}
<div class="modal" id="kiosk-modal" role="dialog" aria-modal="true" onclick="if(event.target === this) closeModal('kiosk-modal')">
    <div class="modal-box">
        <button class="modal-close" type="button" onclick="closeModal('kiosk-modal')"><x-icon name="x"/></button>
        <div class="lbl">LOKET MANDIRI &mdash; KIOSK SCAN</div>
        <h2 style="margin:4px 0 6px">Mode Cepat (Kiosk Scan)</h2>
        <p style="font-size:12px;color:var(--m);margin:0 0 14px">Pilih anggota, pindai barcode buku, lalu tentukan peminjaman atau pengembalian dalam satu layar.</p>
        <form method="POST" action="{{ route('circ.kiosk') }}" id="kiosk-form">
            @csrf
            <input type="hidden" name="action" id="kiosk-action" value="scan">
            <div class="modal-field">
                <label class="modal-label" for="kiosk-member">Anggota</label>
                <select class="modal-select" name="w" id="kiosk-member" required>
                    <option value="">-- Pindai / pilih kartu anggota --</option>
                    @foreach($members as $m)
                        <option value="{{ $m['name'] }}" data-loans="{{ $m['loans'] }}" data-fines="{{ $m['fines'] }}">{{ $m['name'] }} — {{ $m['id'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="modal-field">
                <label class="modal-label" for="kiosk-book">Eksemplar Buku</label>
                <select class="modal-select" name="b" id="kiosk-book" required>
                    <option value="">-- Pindai barcode eksemplar --</option>
                    @foreach($collection as $cb)
                        {{-- Jangan pakai disabled: judul yang stoknya 0 justru yang paling
                             sering perlu dikembalikan. Untuk peminjaman, server menolaknya
                             sendiri lewat pesan "semua eksemplar sedang terpinjam". --}}
                        <option value="{{ $cb['id'] }}" data-available="{{ $cb['available'] }}">{{ $lib->copyCode($cb['id']) }} — {{ $cb['t'] }}{{ $cb['available'] <= 0 ? ' (semua sedang dipinjam)' : ' ('.$cb['available'].' tersedia)' }}</option>
                    @endforeach
                </select>
            </div>
            <div id="kiosk-note" style="background:#f9fafb;border:1px solid var(--ln);border-radius:8px;padding:10px;font-size:11.5px;color:var(--m);margin-bottom:14px">Pilih anggota untuk melihat kuota peminjaman.</div>
            <div class="modal-footer" style="display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap">
                <button type="button" class="modal-btn-ghost" onclick="closeModal('kiosk-modal')" style="background:#f3f4f6;border:1px solid var(--ln);color:var(--t);padding:9px 14px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer">Tutup</button>
                <button type="submit" onclick="document.getElementById('kiosk-action').value='return'" style="background:#f3f4f6;border:1px solid var(--ln);color:var(--t);padding:9px 14px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer"><x-icon name="package"/> Kembalikan</button>
                <button type="submit" onclick="document.getElementById('kiosk-action').value='scan'" style="background:#153223;color:#fff;border:none;padding:9px 16px;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer"><x-icon name="check"/> Pinjamkan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal: Pengembalian Massal (Drop Box) --}}
<div class="modal" id="dropbox-modal" role="dialog" aria-modal="true" onclick="if(event.target === this) closeModal('dropbox-modal')">
    <div class="modal-box">
        <button class="modal-close" type="button" onclick="closeModal('dropbox-modal')"><x-icon name="x"/></button>
        <div class="lbl">PENGEMBALIAN MASSAL &mdash; DROP BOX</div>
        <h2 style="margin:4px 0 6px">Antrean Drop Box</h2>
        <p style="font-size:12px;color:var(--m);margin:0 0 14px">Eksemplar yang dititipkan anggota tanpa petugas. Verifikasi untuk mengembalikannya resmi ke rak.</p>

        @if($summary['dropBox'] > 0)
            <div style="display:flex;justify-content:space-between;align-items:center;background:#fef3c7;border:1px solid #fde68a;border-radius:8px;padding:10px;font-size:11.5px;color:#92400e;margin-bottom:12px">
                <span><b>{{ $summary['dropBox'] }} eksemplar</b> menunggu verifikasi</span>
                @if($summary['dropFines'] > 0)
                    <b>Total denda {{ $lib->rp($summary['dropFines']) }}</b>
                @endif
            </div>
            <div style="display:flex;flex-direction:column;gap:8px;margin-bottom:14px;max-height:340px;overflow-y:auto">
                @foreach($lib->dropBox as $item)
                    @php($db = $lib->book($item['b']))
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;background:#f9fafb;border:1px solid var(--ln);border-radius:8px;padding:10px">
                        <div style="min-width:0">
                            <b style="font-size:12px;color:var(--t)">{{ $db['t'] ?? 'Eksemplar' }}</b><br>
                            <small style="color:var(--m)">{{ $lib->copyCode((int) $item['b']) }} &bull; {{ $item['w'] }} &bull; {{ $item['at'] }}</small>
                            @if((int) $item['fine'] > 0)
                                <br><small style="color:#dc2626">Denda {{ $lib->rp((int) $item['fine']) }}</small>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('circ.dropbox.verify') }}" style="flex-shrink:0">
                            @csrf
                            <input type="hidden" name="b" value="{{ $item['b'] }}">
                            <input type="hidden" name="w" value="{{ $item['w'] }}">
                            <input type="hidden" name="method" value="Tunai">
                            <button type="submit" style="background:#153223;color:#fff;border:none;padding:7px 12px;border-radius:7px;font-size:11px;font-weight:700;cursor:pointer">Verifikasi</button>
                        </form>
                    </div>
                @endforeach
            </div>
            <form method="POST" action="{{ route('circ.dropbox.verify-all') }}">
                @csrf
                <div class="modal-footer" style="display:flex;gap:8px;justify-content:flex-end;flex-wrap:wrap">
                    <button type="button" onclick="closeModal('dropbox-modal')" style="background:#f3f4f6;border:1px solid var(--ln);color:var(--t);padding:9px 14px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer">Tutup</button>
                    <button type="submit" style="background:#153223;color:#fff;border:none;padding:9px 16px;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer"><x-icon name="check"/> Verifikasi Semua</button>
                </div>
            </form>
        @else
            <div style="background:#ecfdf5;border:1px solid #a7f3d0;border-radius:8px;padding:14px;font-size:12px;color:#065f46;margin-bottom:14px">Antrean Drop Box kosong — semua eksemplar sudah terverifikasi.</div>
            <div class="modal-footer" style="display:flex;justify-content:flex-end">
                <button type="button" onclick="closeModal('dropbox-modal')" style="background:#153223;color:#fff;border:none;padding:9px 16px;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer">Tutup</button>
            </div>
        @endif

        <div style="border-top:1px solid var(--ln);margin-top:16px;padding-top:14px">
            <div style="font-size:11.5px;font-weight:700;color:var(--t);margin-bottom:8px">TITIPKAN EKSPEKTAR KE DROP BOX</div>
            <form method="POST" action="{{ route('circ.dropbox') }}" style="display:grid;gap:8px">
                @csrf
                <select class="modal-select" name="w" required>
                    <option value="">-- Pilih anggota yang mengembalikan --</option>
                    @foreach($members as $m)
                        @if($m['loans'] > 0)
                            <option value="{{ $m['name'] }}">{{ $m['name'] }} ({{ $m['loans'] }} buku dipinjam)</option>
                        @endif
                    @endforeach
                </select>
                <select class="modal-select" name="b" required>
                    <option value="">-- Pilih judul yang dikembalikan --</option>
                    @foreach($collection as $cb)
                        @if($cb['borrowed'] > 0)
                            <option value="{{ $cb['id'] }}">{{ $cb['t'] }} ({{ $cb['borrowed'] }} sedang dipinjam)</option>
                        @endif
                    @endforeach                </select>
                <input class="modal-input" type="text" name="note" value="Drop Box Lobi B1" maxlength="80" placeholder="Lokasi drop box">
                <button type="submit" style="background:#f3f4f6;border:1px solid var(--ln);color:var(--t);padding:9px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer"><x-icon name="package"/> Masukkan ke Antrean</button>
            </form>
        </div>
    </div>
</div>

{{-- Modal: Transaksi Peminjaman Baru --}}
<div class="modal" id="trx-modal" role="dialog" aria-modal="true" onclick="if(event.target === this) closeModal('trx-modal')">
    <div class="modal-box">
        <button class="modal-close" type="button" onclick="closeModal('trx-modal')"><x-icon name="x"/></button>
        <div class="lbl">LOKET SIRKULASI &mdash; TRANSAKSI BARU</div>
        <h2 style="margin:4px 0 6px">Transaksi Peminjaman Baru</h2>
        <p style="font-size:12px;color:var(--m);margin:0 0 14px">Catat peminjaman eksemplar baru. Kuota maksimal {{ $lib->quota('x')['limit'] }} eksemplar per anggota, durasi {{ $lib->cfg['dur'] }} hari.</p>
        <form method="POST" action="{{ route('lend') }}">
            @csrf
            <div class="modal-field">
                <label class="modal-label" for="trx-member">Anggota Peminjam</label>
                <select class="modal-select" name="w" id="trx-member" required>
                    <option value="">-- Pilih anggota --</option>
                    @foreach($members as $m)
                        <option value="{{ $m['name'] }}" {{ $m['loans'] >= 3 ? 'disabled' : '' }}>{{ $m['name'] }} — kuota {{ $m['loans'] }}/3{{ $m['loans'] >= 3 ? ' (penuh)' : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="modal-field">
                <label class="modal-label" for="trx-book">Eksemplar Buku</label>
                <select class="modal-select" name="b" id="trx-book" required>
                    <option value="">-- Pilih judul yang tersedia --</option>
                    @foreach($availableBooks as $cb)
                        <option value="{{ $cb['id'] }}">{{ $cb['t'] }} — {{ $cb['available'] }} eksemplar di rak</option>
                    @endforeach
                </select>
            </div>
            <div style="background:#f9fafb;border:1px solid var(--ln);border-radius:8px;padding:10px;font-size:11.5px;color:var(--m);margin-bottom:14px">
                Jatuh tempo otomatis: <b style="color:var(--t)">{{ \Carbon\Carbon::today()->addDays((int) $lib->cfg['dur'])->translatedFormat('d M Y') }}</b> ({{ $lib->cfg['dur'] }} hari) &bull; Denda keterlambatan {{ $lib->rp((int) $lib->cfg['fine']) }}/hari.
            </div>
            <div class="modal-footer" style="display:flex;gap:8px;justify-content:flex-end">
                <button type="button" onclick="closeModal('trx-modal')" style="background:#f3f4f6;border:1px solid var(--ln);color:var(--t);padding:9px 14px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer">Batal</button>
                <button type="submit" style="background:#153223;color:#fff;border:none;padding:9px 16px;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer"><x-icon name="check"/> Catat Peminjaman</button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        const rowList = () => [...document.querySelectorAll('.circ-row')];
        let activeTab = 'semua';

        window.circTab = function (btn) {
            document.querySelectorAll('.circ-tab').forEach(t => {
                const on = t === btn;
                t.style.background = on ? '#153223' : '#f3f4f6';
                t.style.color = on ? '#fff' : 'var(--m)';
                t.style.fontWeight = on ? '700' : '600';
            });
            activeTab = btn.dataset.tab;
            window.circFilter();
        };

        window.circFilter = function () {
            const q = (document.getElementById('circ-search')?.value || '').toLowerCase().trim();
            const kind = document.getElementById('circ-kind')?.value || '';
            const sort = document.getElementById('circ-sort')?.value || 'trx';
            const rows = rowList();

            const matchesTab = r => {
                if (activeTab === 'pinjam') return r.dataset.kind === 'pinjam';
                if (activeTab === 'dropbox') return r.dataset.kind === 'dropbox';
                if (activeTab === 'denda') return r.dataset.kind === 'denda';
                if (activeTab === 'terlambat') return r.dataset.kind === 'pinjam' && r.dataset.late === '1';
                return true;
            };

            let shown = 0;
            rows.forEach(r => {
                const ok = matchesTab(r)
                    && (kind === '' || r.dataset.kind === kind)
                    && (q === '' || r.dataset.search.includes(q));
                r.style.display = ok ? '' : 'none';
                if (ok) shown++;
            });

            const sorted = rows.slice().sort((a, b) => {
                if (sort === 'due') return a.dataset.due.localeCompare(b.dataset.due);
                if (sort === 'fine') return Number(b.dataset.fine) - Number(a.dataset.fine);
                if (sort === 'name') return a.dataset.name.localeCompare(b.dataset.name);
                // 'trx': pertahankan urutan asli (indeks baris)
                return Number(a.dataset.index) - Number(b.dataset.index);
            });
            const tbody = document.getElementById('circ-tbody');
            if (tbody) sorted.forEach(r => tbody.appendChild(r));

            const count = document.getElementById('circ-count');
            if (count) count.textContent = shown;
            const empty = document.getElementById('circ-empty');
            if (empty) empty.style.display = shown === 0 ? 'block' : 'none';
        };

        window.circDetail = function (i) {
            document.querySelectorAll('.circ-detail-pane').forEach(p => { p.style.display = 'none'; });
            const pane = document.getElementById('circ-detail-' + i);
            if (pane) pane.style.display = 'block';
        };

        // Kiosk: tampilkan kuota anggota terpilih supaya petugas tahu sisa jatahnya.
        const kioskMember = document.getElementById('kiosk-member');
        if (kioskMember) {
            kioskMember.addEventListener('change', () => {
                const opt = kioskMember.selectedOptions[0];
                const note = document.getElementById('kiosk-note');
                if (!note) return;
                if (!opt || !opt.value) {
                    note.textContent = 'Pilih anggota untuk melihat kuota peminjaman.';
                    return;
                }
                const loans = Number(opt.dataset.loans || 0);
                const fines = Number(opt.dataset.fines || 0);
                const left = Math.max(0, 3 - loans);
                note.innerHTML = '<b>' + opt.value + '</b> &bull; kuota terpakai ' + loans + '/3'
                    + ' &bull; sisa ' + left + ' eksemplar'
                    + (fines > 0 ? ' &bull; <span style="color:#dc2626">denda Rp' + fines.toLocaleString('id-ID') + '</span>' : '')
                    + (left <= 0 ? '<br><span style="color:#dc2626">Kuota penuh — anggota tidak bisa meminjam lagi.</span>' : '');
            });

            // Deep link dari dashboard: /dashboard/circ_return?kiosk=1&w=<anggota>&b=<buku>
            // dipakai tombol "Kembalikan" pada kartu Antrean Sirkulasi.
            // Dijalankan pada DOMContentLoaded: @yield('content') dirender sebelum
            // js/app.js, jadi toast()/openModal() belum tersedia sekarang.
            const params = new URLSearchParams(location.search);
            if (params.get('kiosk') === '1') {
                document.addEventListener('DOMContentLoaded', function () {
                    // Ada flash dari POST sebelumnya? Berarti kita baru kembali dari
                    // aksi loket — jangan buka ulang dan jangan timpa pesan hasilnya.
                    if (window.TOAST) return;

                    const w = params.get('w') || '';
                    const b = params.get('b') || '';
                    let matchedMember = false;
                    let matchedBook = false;

                    for (const opt of kioskMember.options) {
                        if (!matchedMember && w && opt.value === w) { kioskMember.value = w; matchedMember = true; }
                    }
                    if (matchedMember) kioskMember.dispatchEvent(new Event('change'));

                    const bookSel = document.getElementById('kiosk-book');
                    if (b && bookSel) {
                        for (const opt of bookSel.options) {
                            if (!matchedBook && opt.value === b) { bookSel.value = b; matchedBook = true; }
                        }
                    }

                    const action = params.get('action') === 'return' ? 'return' : 'scan';
                    const actionField = document.getElementById('kiosk-action');
                    if (actionField) actionField.value = action;
                    const label = action === 'return' ? 'pengembalian' : 'peminjaman';
                    toast('Loket cepat: ' + (matchedMember ? w : 'anggota tidak ditemukan')
                        + (b ? (matchedBook ? ' — eksemplar siap' : ' — eksemplar tidak tersedia') : '')
                        + ' (' + label + ')');
                    openModal('kiosk-modal');
                });
            }
        }

        // Hasil "Scan Barcode" tiba sebagai ?q= — isi kotak cari sebelum penyaringan awal.
        const seeded = new URLSearchParams(location.search).get('q');
        const searchBox = document.getElementById('circ-search');
        if (seeded && searchBox) searchBox.value = seeded;
        window.circFilter();
    }());
</script>
