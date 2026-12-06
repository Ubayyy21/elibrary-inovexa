{{--
    Kelola Reservasi Buku & Antrean (petugas sirkulasi).
    Seluruh baris & angka diambil dari data nyata App\Support\Library:
    daftar reservasi, ketersediaan eksemplar, dan penempatan Smart Locker.
--}}
@php
    $board = $lib->reservationsBoard();
    $stats = $lib->reservationSummary();
    $members = $lib->borrowers();
    $collection = $lib->collection();

    $tabs = [
        'semua' => ['label' => 'Semua Reservasi', 'fn' => fn ($r) => true],
        'siapkan' => ['label' => 'Perlu Disiapkan', 'fn' => fn ($r) => $r['status'] === 'siapkan'],
        'antrean' => ['label' => 'Masih Antrean', 'fn' => fn ($r) => $r['status'] === 'antrean'],
        'siap' => ['label' => 'Siap Diambil', 'fn' => fn ($r) => $r['status'] === 'siap'],
    ];
    $counts = [];
    foreach ($tabs as $key => $tab) {
        $counts[$key] = count(array_filter($board, $tab['fn']));
    }

    // Peta unit Smart Locker: unit terpakai ditandai, sisanya kosong.
    $occupiedUnits = [];
    foreach ($lib->resvMeta as $meta) {
        if (preg_match('/(\d+)$/', (string) ($meta['locker'] ?? ''), $m)) {
            $occupiedUnits[] = (int) $m[1];
        }
    }
@endphp

<div class="member-management-page reservation-management-page" style="display:grid;grid-template-columns:1fr 320px;gap:16px;max-width:1450px;margin:0 auto">
    <div class="member-management-main" style="min-width:0">
        <div class="member-management-heading" style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:14px;gap:10px;flex-wrap:wrap">
            <div style="min-width:0">
                <div style="font-size:10px;color:var(--m);font-weight:700;letter-spacing:.05em;margin-bottom:3px">DASHBOARD ADMIN SIRKULASI &rsaquo; KELOLA RESERVASI BUKU</div>
                <h2 style="font-size:20px;font-weight:800;color:var(--t);margin:0">Kelola Reservasi Buku &amp; Antrean</h2>
                <p style="font-size:10px;color:var(--m);margin:4px 0 0">Pantau antrean pemustaka, validasi buku siap ambil, dan atur penempatan Smart Locker secara real-time.</p>
            </div>
            <div class="resv-heading-actions" style="display:flex;gap:6px;flex-wrap:wrap;justify-content:flex-end">
                <a href="{{ route('reservations.picks.print') }}" target="_blank" rel="noopener" style="background:#fff;border:1px solid var(--ln);padding:7px 9px;border-radius:7px;font-size:9px;font-weight:600;text-decoration:none;color:var(--t);display:inline-flex;align-items:center;gap:5px"><x-icon name="printer"/> Cetak Daftar Ambil</a>
                <button type="button" onclick="openModal('resv-create-modal')" style="background:#153223;color:#fff;border:0;padding:7px 10px;border-radius:7px;font-size:9px;font-weight:700;cursor:pointer">+ Buat Reservasi Petugas</button>
            </div>
        </div>

        <div class="member-management-stats" style="display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-bottom:10px">
            <div style="background:#fff;border:1px solid var(--ln);border-radius:8px;padding:10px">
                <span style="font-size:8px;color:var(--m);font-weight:700">TOTAL RESERVASI AKTIF</span>
                <div style="font-size:17px;font-weight:800;margin:4px 0">{{ $stats['total'] }} <span style="font-size:8px;color:var(--m);font-weight:400">antrean</span></div>
                <small style="font-size:7px;color:#059669">{{ $stats['members'] }} anggota menunggu</small>
            </div>
            <div style="background:#fff;border:1px solid var(--ln);border-radius:8px;padding:10px">
                <span style="font-size:8px;color:var(--m);font-weight:700">PERLU PENYIAPAN</span>
                <div style="font-size:17px;font-weight:800;margin:4px 0">{{ $stats['siapkan'] }} <span style="font-size:8px;color:var(--m);font-weight:400">buku</span></div>
                <small style="font-size:7px;color:#b45309">{{ $stats['antrean'] }} masih menunggu buku kembali</small>
            </div>
            <div style="background:#fff;border:1px solid var(--ln);border-radius:8px;padding:10px">
                <span style="font-size:8px;color:var(--m);font-weight:700">SIAP DIAMBIL / LOKER</span>
                <div style="font-size:17px;font-weight:800;margin:4px 0">{{ $stats['siap'] }} <span style="font-size:8px;color:var(--m);font-weight:400">reservasi</span></div>
                <small style="font-size:7px;color:#059669">{{ $stats['lockerFree'] }} loker tersedia</small>
            </div>
            <div style="background:#fff;border:1px solid var(--ln);border-radius:8px;padding:10px">
                <span style="font-size:8px;color:var(--m);font-weight:700">KAPASITAS SMART LOCKER</span>
                <div style="font-size:17px;font-weight:800;margin:4px 0">{{ $stats['lockerOccupied'] }} / {{ $stats['lockerUnits'] }}</div>
                <small style="font-size:7px;color:{{ $stats['lockerOccupied'] >= $stats['lockerUnits'] ? '#dc2626' : '#059669' }}">{{ $stats['lockerFree'] }} unit kosong</small>
            </div>
        </div>

        <div class="member-management-toolbar" style="display:grid;grid-template-columns:1.5fr 1fr 1fr auto;gap:6px;background:#fff;border:1px solid var(--ln);border-radius:8px;padding:7px;margin-bottom:8px">
            <input type="text" id="resv-search" oninput="resvFilter()" placeholder="Cari anggota, judul buku, atau kode reservasi..." style="border:1px solid var(--ln);border-radius:5px;padding:6px;font-size:8px">
            <select id="resv-status" onchange="resvFilter()" style="border:1px solid var(--ln);border-radius:5px;padding:6px;font-size:8px">
                <option value="">Semua Status Reservasi</option>
                <option value="siapkan">Perlu Disiapkan</option>
                <option value="antrean">Masih Antrean</option>
                <option value="siap">Siap Diambil</option>
            </select>
            <select id="resv-sort" onchange="resvFilter()" style="border:1px solid var(--ln);border-radius:5px;padding:6px;font-size:8px">
                <option value="urgent">Urutkan Paling Mendesak</option>
                <option value="name">Nama Pemohon (A-Z)</option>
                <option value="title">Judul Buku (A-Z)</option>
            </select>
            <button type="button" onclick="resvFilter()" style="border:1px solid var(--ln);border-radius:5px;background:#fff;padding:6px;font-size:8px;cursor:pointer">Filter</button>
        </div>

        <div class="collection-tabs" style="margin-bottom:8px">
            <div style="display:flex;gap:5px;flex-wrap:wrap">
                @foreach($tabs as $key => $tab)
                    <button type="button" class="resv-tab" data-tab="{{ $key }}" onclick="resvTab(this)" style="background:{{ $loop->first ? '#153223' : '#f3f4f6' }};color:{{ $loop->first ? '#fff' : 'var(--t)' }};border:0;border-radius:14px;padding:5px 8px;font-size:8px;font-weight:{{ $loop->first ? '700' : '400' }};cursor:pointer">{{ $tab['label'] }} ({{ $counts[$key] }})</button>
                @endforeach
            </div>
        </div>

        <div class="member-management-table" style="background:#fff;border:1px solid var(--ln);border-radius:8px;overflow:hidden">
            <div style="overflow-x:auto">
                <table style="width:100%;border-collapse:collapse;text-align:left;font-size:8px">
                    <thead>
                        <tr style="background:#f8fafc;color:var(--m);font-size:7px">
                            <th style="padding:8px">PEMUSTAKA</th>
                            <th style="padding:8px">KOLEKSI &amp; LOKASI</th>
                            <th style="padding:8px">STATUS ANTREAN</th>
                            <th style="padding:8px">BATAS AMBIL</th>
                            <th style="padding:8px;text-align:right">AKSI</th>
                        </tr>
                    </thead>
                    <tbody id="resv-tbody">
                        @forelse($board as $i => $r)
                            @php
                                $b = $r['book'];
                                $initials = mb_strtoupper(mb_substr($r['who'], 0, 1).(mb_strpos($r['who'], ' ') ? mb_substr($r['who'], mb_strpos($r['who'], ' ') + 1, 1) : ''));
                                $rowBg = $r['status'] === 'siap' ? '#f0fdf4' : ($r['status'] === 'siapkan' ? '' : '#fff7ed');
                            @endphp
                            <tr class="resv-row"
                                data-index="{{ $i }}"
                                data-status="{{ $r['status'] }}"
                                data-name="{{ mb_strtolower($r['who']) }}"
                                data-title="{{ mb_strtolower($b['t']) }}"
                                data-search="{{ mb_strtolower($r['code'].' '.$r['who'].' '.$b['t'].' '.$b['a']) }}"
                                data-locker="{{ $r['locker'] }}"
                                style="border-top:1px solid var(--ln);{{ $rowBg !== '' ? 'background:'.$rowBg : '' }}">
                                <td style="padding:8px">
                                    <div style="display:flex;align-items:center;gap:7px">
                                        <div style="width:22px;height:22px;border-radius:50%;background:#153223;color:#fff;display:grid;place-items:center;font-size:8px;font-weight:700;flex-shrink:0">{{ $initials }}</div>
                                        <div style="min-width:0">
                                            <b>{{ $r['who'] }}</b><br>
                                            <small style="color:var(--m)">NIA: {{ $r['memberId'] }}</small><br>
                                            <small style="color:var(--m)">{{ $r['code'] }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td style="padding:8px">
                                    <b>{{ mb_strimwidth($b['t'], 0, 30, '…') }}</b><br>
                                    <small style="color:var(--m)">{{ $b['s'] }}</small><br>
                                    <small style="color:var(--m)">{{ $r['availableCopies'] }} / {{ $r['copies'] }} eksemplar di rak</small>
                                </td>
                                <td style="padding:8px">
                                    @if($r['status'] === 'siap')
                                        <span style="background:#d1fae5;color:#065f46;padding:2px 5px;border-radius:9px">Siap Diambil</span><br>
                                        <small>Smart Locker {{ $r['locker'] }}</small>
                                    @elseif($r['status'] === 'siapkan')
                                        <span style="background:#fef3c7;color:#b45309;padding:2px 5px;border-radius:9px">Perlu Disiapkan</span><br>
                                        <small>Buku sudah di rak</small>
                                    @else
                                        <span style="background:#f3f4f6;color:#475569;padding:2px 5px;border-radius:9px">Menunggu Kembali</span><br>
                                        <small>{{ $r['waitingAhead'] }} pemohon lain di antrean</small>
                                    @endif
                                </td>
                                <td style="padding:8px">
                                    @if($r['deadline'] !== '' && $r['deadline'] !== 'Belum ditentukan')
                                        <b style="color:#b45309">{{ $r['deadline'] }}</b><br>
                                        <small style="color:var(--m)">Dipinjam sejak {{ $r['requested'] }}</small>
                                    @else
                                        <b>Belum ditentukan</b><br>
                                        <small style="color:var(--m)">Tunggu petugas</small>
                                    @endif
                                </td>
                                <td style="padding:8px;text-align:right;white-space:nowrap">
                                    <button type="button" title="Lihat detail reservasi" onclick="resvDetail({{ $i }})" style="background:none;border:none;cursor:pointer;color:var(--t);vertical-align:middle"><x-icon name="eye"/></button>
                                    @if($r['status'] === 'siapkan')
                                        <form method="POST" action="{{ route('reservations.ready') }}" style="display:inline">
                                            @csrf
                                            <input type="hidden" name="b" value="{{ $b['id'] }}">
                                            <input type="hidden" name="w" value="{{ $r['who'] }}">
                                            <button type="submit" title="Tandai siap diambil & tempatkan loker" style="background:none;border:none;cursor:pointer;color:var(--t);vertical-align:middle"><x-icon name="check"/></button>
                                        </form>
                                    @elseif($r['status'] === 'siap')
                                        <form method="POST" action="{{ route('reservations.handover') }}" style="display:inline">
                                            @csrf
                                            <input type="hidden" name="b" value="{{ $b['id'] }}">
                                            <input type="hidden" name="w" value="{{ $r['who'] }}">
                                            <button type="submit" title="Serahkan buku &amp; catat peminjaman" style="background:none;border:none;cursor:pointer;color:#065f46;vertical-align:middle"><x-icon name="package"/></button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('reservations.remind') }}" style="display:inline">
                                            @csrf
                                            <input type="hidden" name="b" value="{{ $b['id'] }}">
                                            <input type="hidden" name="w" value="{{ $r['who'] }}">
                                            <input type="hidden" name="channel" value="WhatsApp">
                                            <button type="submit" title="Kirim pengingat WhatsApp" style="background:none;border:none;cursor:pointer;color:var(--t);vertical-align:middle"><x-icon name="message-circle"/></button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" style="padding:18px;text-align:center;color:var(--m)">Belum ada reservasi aktif.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div id="resv-empty" style="display:none;padding:18px;text-align:center;color:var(--m);font-size:8px">Tidak ada reservasi yang cocok dengan filter.</div>
            <div style="padding:7px 9px;background:#f8fafc;font-size:7px;color:var(--m)">Menampilkan <b id="resv-count">{{ count($board) }}</b> dari {{ count($board) }} reservasi aktif</div>
        </div>
        <div style="margin-top:10px;background:#fff;border:1px solid var(--ln);border-left:3px solid #f59e0b;border-radius:7px;padding:9px;font-size:8px;color:var(--m)"><b style="color:var(--t)">Pedoman Reservasi &amp; Smart Locker</b><br>Reservasi yang tidak diambil dalam 2 x 24 jam akan dibatalkan otomatis dan buku kembali ke antrean berikutnya.</div>
    </div>

    <aside class="member-management-detail reservation-detail-panel" style="height:fit-content">
        @forelse($board as $i => $r)
            @php
                $b = $r['book'];
                $initials = mb_strtoupper(mb_substr($r['who'], 0, 1).(mb_strpos($r['who'], ' ') ? mb_substr($r['who'], mb_strpos($r['who'], ' ') + 1, 1) : ''));
            @endphp
            <div class="resv-detail-pane" id="resv-detail-{{ $i }}" style="display:{{ $loop->first ? 'block' : 'none' }}">
                <div class="reservation-selected-card">
                    <div class="reservation-selected-top">
                        <b>{{ $r['code'] }}</b>
                        <span>{{ $r['status'] === 'siap' ? 'SIAP DIAMBIL' : ($r['status'] === 'siapkan' ? 'PERLU DISIAPKAN' : 'ANTREAN') }}</span>
                    </div>
                    <div class="reservation-member"><i>{{ $initials }}</i><div><b>{{ $r['who'] }}</b><small>NIA: {{ $r['memberId'] }}</small></div></div>
                    <div class="reservation-book">
                        <span>{{ mb_strtoupper(mb_strimwidth($b['t'], 0, 28, '…')) }}</span>
                        <b>{{ $b['t'] }}</b>
                        <small>{{ $b['s'] }} &bull; {{ $r['availableCopies'] }} eksemplar di rak</small>
                    </div>
                    <div class="reservation-locker-allocation">
                        @if($r['locker'] !== '')
                            <div><b>ALOKASI LOKER OTOMATIS</b><small>SMART LOCKER GATE B</small></div>
                            <strong>{{ $r['locker'] }}</strong><span>PIN: {{ $r['pin'] }}</span>
                            <small>Diambil sebelum: {{ $r['deadline'] }}</small>
                        @else
                            <div><b>BELUM DITEMPATKAN</b><small>SMART LOCKER GATE B</small></div>
                            <small>{{ $r['available'] ? 'Buku sudah di rak — siap ditempatkan.' : 'Menunggu eksemplar kembali dari peminjam.' }}</small>
                        @endif
                    </div>
                </div>

                <h4 class="reservation-actions-title">Tindakan Petugas</h4>
                <div style="display:grid;gap:6px">
                    @if($r['locker'] === '')
                        <form method="POST" action="{{ route('reservations.locker') }}">
                            @csrf
                            <input type="hidden" name="b" value="{{ $b['id'] }}">
                            <input type="hidden" name="w" value="{{ $r['who'] }}">
                            <input type="hidden" name="deadline" value="Hari ini, {{ \Carbon\Carbon::now()->addDay()->format('H:i') }} WIB">
                            <button type="submit" class="reservation-primary-action" {{ $r['available'] ? '' : 'disabled' }} title="{{ $r['available'] ? '' : 'Buku belum kembali ke rak' }}" style="{{ $r['available'] ? '' : 'opacity:.5;cursor:not-allowed' }}">Konfirmasi Penempatan Smart Locker</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('reservations.handover') }}">
                            @csrf
                            <input type="hidden" name="b" value="{{ $b['id'] }}">
                            <input type="hidden" name="w" value="{{ $r['who'] }}">
                            <button type="submit" class="reservation-primary-action" {{ $r['available'] ? '' : 'disabled' }} style="{{ $r['available'] ? '' : 'opacity:.5;cursor:not-allowed' }}">Serahkan Buku &amp; Catat Peminjaman</button>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('reservations.remind') }}">
                        @csrf
                        <input type="hidden" name="b" value="{{ $b['id'] }}">
                        <input type="hidden" name="w" value="{{ $r['who'] }}">
                        <input type="hidden" name="channel" value="WhatsApp">
                        <button type="submit" class="reservation-secondary-action">Kirim Ulang Notifikasi WhatsApp &amp; Email</button>
                    </form>

                    <form method="POST" action="{{ route('reservations.cancel-admin') }}" onsubmit="return confirm('Batalkan reservasi {{ $r['who'] }} untuk &quot;{{ $b['t'] }}&quot;?')">
                        @csrf
                        <input type="hidden" name="b" value="{{ $b['id'] }}">
                        <input type="hidden" name="w" value="{{ $r['who'] }}">
                        <button type="submit" class="reservation-danger-action">Batalkan Reservasi</button>
                    </form>
                </div>
            </div>
        @empty
            <p style="color:var(--m);font-size:9px;margin:0">Belum ada reservasi aktif.</p>
        @endforelse

        {{-- Kapasitas & peta loker bersifat global, jadi berada di luar @forelse — --}}
        {{-- kalau di dalam, blok ini ter-render sekali per reservasi. --}}
        <div style="margin-top:12px">
            <b style="font-size:9px">Kapasitas Smart Locker</b>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:7px;margin-top:7px;background:#f8fafc;padding:8px;border-radius:6px;font-size:7px">
                <span>TERISI<br><b style="font-size:12px;color:#b45309">{{ $stats['lockerOccupied'] }} / {{ $stats['lockerUnits'] }}</b></span>
                <span>TERSEDIA<br><b style="font-size:12px;color:#059669">{{ $stats['lockerFree'] }} Unit</b></span>
            </div>
        </div>

        <div class="reservation-locker-map">
            <div><b>Peta Smart Locker</b><small>Gate B - Lantai 1</small></div>
            <div class="reservation-locker-cells">
                @for($unit = 1; $unit <= $stats['lockerUnits']; $unit++)
                    <i class="{{ in_array($unit, $occupiedUnits, true) ? 'occupied' : '' }}" title="Unit {{ str_pad((string) $unit, 3, '0', STR_PAD_LEFT) }}"></i>
                @endfor
            </div>
            <small><span></span> Tersedia ({{ $stats['lockerFree'] }} unit) &nbsp; <span class="occupied"></span> Terisi ({{ $stats['lockerOccupied'] }} unit)</small>
        </div>
    </aside>
</div>

{{-- Modal: Buat Reservasi Petugas --}}
<div class="modal" id="resv-create-modal" role="dialog" aria-modal="true" onclick="if(event.target === this) closeModal('resv-create-modal')">
    <div class="modal-box">
        <button class="modal-close" type="button" onclick="closeModal('resv-create-modal')"><x-icon name="x"/></button>
        <div class="lbl">MEJA SIRKULASI &mdash; RESERVASI PETUGAS</div>
        <h2 style="margin:4px 0 6px">Buat Reservasi Petugas</h2>
        <p style="font-size:12px;color:var(--m);margin:0 0 14px">Catat pemesanan yang masuk lewat telepon, WhatsApp, atau loket.</p>
        <form method="POST" action="{{ route('reservations.store') }}">
            @csrf
            <div class="modal-field">
                <label class="modal-label" for="resv-member">Anggota Pemohon</label>
                <select class="modal-select" name="w" id="resv-member" required>
                    <option value="">-- Pilih anggota --</option>
                    @foreach($members as $m)
                        <option value="{{ $m['name'] }}">{{ $m['name'] }} — {{ $m['id'] }} (kuota {{ $m['loans'] }}/3)</option>
                    @endforeach
                </select>
            </div>
            <div class="modal-field">
                <label class="modal-label" for="resv-book">Judul yang Direservasi</label>
                <select class="modal-select" name="b" id="resv-book" required>
                    <option value="">-- Pilih judul --</option>
                    @foreach($collection as $cb)
                        <option value="{{ $cb['id'] }}">{{ $cb['t'] }} — {{ $cb['available'] == 0 ? 'antrean (stok habis)' : $cb['available'].' eksemplar di rak' }}</option>
                    @endforeach
                </select>
            </div>
            <div style="background:#f9fafb;border:1px solid var(--ln);border-radius:8px;padding:10px;font-size:11.5px;color:var(--m);margin-bottom:14px">
                Bila buku tersedia, reservasi langsung bisa disiapkan ke Smart Locker. Bila stok habis, pemohon masuk antrean.
            </div>
            <div class="modal-footer" style="display:flex;gap:8px;justify-content:flex-end">
                <button type="button" onclick="closeModal('resv-create-modal')" style="background:#f3f4f6;border:1px solid var(--ln);color:var(--t);padding:9px 14px;border-radius:8px;font-size:12px;font-weight:600;cursor:pointer">Batal</button>
                <button type="submit" style="background:#153223;color:#fff;border:none;padding:9px 16px;border-radius:8px;font-size:12px;font-weight:700;cursor:pointer"><x-icon name="check"/> Catat Reservasi</button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        let activeTab = 'semua';

        window.resvTab = function (btn) {
            document.querySelectorAll('.resv-tab').forEach(t => {
                const on = t === btn;
                t.style.background = on ? '#153223' : '#f3f4f6';
                t.style.color = on ? '#fff' : 'var(--t)';
                t.style.fontWeight = on ? '700' : '400';
            });
            activeTab = btn.dataset.tab;
            window.resvFilter();
        };

        window.resvFilter = function () {
            const q = (document.getElementById('resv-search')?.value || '').toLowerCase().trim();
            const status = document.getElementById('resv-status')?.value || '';
            const sort = document.getElementById('resv-sort')?.value || 'urgent';
            const rows = [...document.querySelectorAll('.resv-row')];

            let shown = 0;
            rows.forEach(r => {
                const ok = (activeTab === 'semua' || r.dataset.status === activeTab)
                    && (status === '' || r.dataset.status === status)
                    && (q === '' || r.dataset.search.includes(q));
                r.style.display = ok ? '' : 'none';
                if (ok) shown++;
            });

            // Urutan mendesak: perlu disiapkan dulu, lalu antrean, lalu siap.
            const rank = { siapkan: 0, antrean: 1, siap: 2 };
            const sorted = rows.slice().sort((a, b) => {
                if (sort === 'name') return a.dataset.name.localeCompare(b.dataset.name);
                if (sort === 'title') return a.dataset.title.localeCompare(b.dataset.title);
                return rank[a.dataset.status] - rank[b.dataset.status]
                    || a.dataset.name.localeCompare(b.dataset.name);
            });
            const tbody = document.getElementById('resv-tbody');
            if (tbody) sorted.forEach(r => tbody.appendChild(r));

            const count = document.getElementById('resv-count');
            if (count) count.textContent = shown;
            const empty = document.getElementById('resv-empty');
            if (empty) empty.style.display = shown === 0 ? 'block' : 'none';
        };

        window.resvDetail = function (i) {
            document.querySelectorAll('.resv-detail-pane').forEach(p => { p.style.display = 'none'; });
            const pane = document.getElementById('resv-detail-' + i);
            if (pane) pane.style.display = 'block';
        };

        // Hasil "Scan Barcode" tiba sebagai ?q= — isi kotak cari sebelum penyaringan awal.
        const seeded = new URLSearchParams(location.search).get('q');
        const box = document.getElementById('resv-search');
        if (seeded && box) box.value = seeded;
        window.resvFilter();
    }());
</script>
