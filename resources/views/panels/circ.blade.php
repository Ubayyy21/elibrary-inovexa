{{--
    Admin Sirkulasi: Kelola Data Anggota Perpustakaan
    Data bersumber dari App\Support\Library (session), bukan contoh statis.
--}}
@php
    $members = $lib->membersDirectory();
    $total = count($members);
    $byStatus = fn (string $s): array => array_values(array_filter($members, fn ($m) => $m['status'] === $s));
    $aktif = $byStatus('Aktif');
    $perluVerifikasi = $byStatus('Perlu Verifikasi');
    $ditangguhkan = $byStatus('Ditangguhkan');
    $kedaluwarsa = $byStatus('Kedaluwarsa');
@endphp

<div class="circ-members-page" style="display:grid;grid-template-columns:1fr 340px;gap:20px;max-width:1450px;margin:0 auto">
    <div style="min-width:0">
        <!-- Top Title & Buttons -->
        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:16px">
            <div>
                <div style="font-size:10px;color:var(--m);font-weight:700;letter-spacing:.05em;margin-bottom:3px">Dashboard Admin Sirkulasi &rsaquo; Kelola Data Anggota</div>
                <h2 style="font-size:22px;font-weight:800;color:var(--t);margin:0;display:flex;align-items:center;gap:10px">
                    Kelola Data Anggota Perpustakaan
                    <span style="font-size:9.5px;background:#e5e7eb;color:var(--t);padding:2px 8px;border-radius:4px;font-weight:600">Modul Master Sirkulasi</span>
                </h2>
                <p style="font-size:11.5px;color:var(--m);margin:4px 0 0">Pusat kendali basis data anggota terpadu. Verifikasi berkas KTM/KTP, pantau batas kuota peminjaman, perpanjangan smart card, serta audit kepatuhan sirkulasi pemustaka secara real-time.</p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end">
                <a href="{{ route('members.cards.print') }}" target="_blank" rel="noopener" style="background:#fff;border:1px solid var(--ln);color:var(--t);padding:7px 12px;border-radius:8px;font-size:11.5px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px;text-decoration:none"><x-icon name="printer"/> Cetak Kartu Massal</a>
                <button type="button" onclick="openModal('member-import-modal')" style="background:#fff;border:1px solid var(--ln);color:var(--t);padding:7px 12px;border-radius:8px;font-size:11.5px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px"><x-icon name="download"/> Import CSV/Excel</button>
                <button type="button" onclick="openModal('member-add-modal')" style="background:#153223;color:#fff;border:none;padding:7px 14px;border-radius:8px;font-size:11.5px;font-weight:700;cursor:pointer">+ Tambah Anggota Baru</button>
            </div>
        </div>

        <!-- Top Stats Grid -->
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:18px">
            <div style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:14px;position:relative">
                <span style="font-size:10px;color:var(--m);font-weight:700;display:block;margin-bottom:6px">TOTAL ANGGOTA TERDAFTAR</span>
                <div style="font-size:22px;font-weight:800;color:var(--t)">{{ number_format($total, 0, ',', '.') }} <span style="font-size:11px;font-weight:normal;color:var(--m)">Orang</span></div>
                <span style="font-size:10px;color:#059669;font-weight:600;background:#ecfdf5;padding:2px 6px;border-radius:4px;display:inline-block;margin-top:6px">{{ count($aktif) }} berstatus aktif</span>
                <span style="position:absolute;right:14px;top:14px;color:#10b981"><x-icon name="users"/></span>
            </div>

            <div style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:14px;position:relative">
                <span style="font-size:10px;color:var(--m);font-weight:700;display:block;margin-bottom:6px">ANGGOTA AKTIF SIRKULASI</span>
                <div style="font-size:22px;font-weight:800;color:var(--t)">{{ number_format(count($aktif), 0, ',', '.') }} <span style="font-size:11px;font-weight:normal;color:var(--m)">Anggota</span></div>
                <span style="font-size:10px;color:#059669;font-weight:600;background:#ecfdf5;padding:2px 6px;border-radius:4px;display:inline-block;margin-top:6px">● Status valid bebas sanksi{{ $total > 0 ? ' ('.round(count($aktif) / $total * 100, 1).'%)' : '' }}</span>
                <span style="position:absolute;right:14px;top:14px;color:#059669"><x-icon name="scroll-text"/></span>
            </div>

            <div style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:14px;position:relative">
                <span style="font-size:10px;color:var(--m);font-weight:700;display:block;margin-bottom:6px">VERIFIKASI KTM / BERKAS</span>
                <div style="font-size:22px;font-weight:800;color:var(--t)">{{ count($perluVerifikasi) }} <span style="font-size:11px;font-weight:normal;color:var(--m)">Orang</span></div>
                <span style="font-size:10px;color:#d97706;font-weight:600;background:#fef3c7;padding:2px 6px;border-radius:4px;display:inline-block;margin-top:6px"><x-icon name="triangle-alert"/> Butuh validasi loket</span>
                <span style="position:absolute;right:14px;top:14px;color:#f59e0b"><x-icon name="clipboard-list"/></span>
            </div>

            <div style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:14px;position:relative">
                <span style="font-size:10px;color:var(--m);font-weight:700;display:block;margin-bottom:6px">MASA BERLAKU HABIS</span>
                <div style="font-size:22px;font-weight:800;color:var(--t)">{{ count($kedaluwarsa) }} <span style="font-size:11px;font-weight:normal;color:var(--m)">Orang</span></div>
                <span style="font-size:10px;color:#dc2626;font-weight:600;background:#fee2e2;padding:2px 6px;border-radius:4px;display:inline-block;margin-top:6px"><x-icon name="zap"/> Perlu perpanjangan masa aktif</span>
                <span style="position:absolute;right:14px;top:14px;color:#ef4444"><x-icon name="calendar"/></span>
            </div>
        </div>

        <!-- Search & Filters -->
        <div style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:12px;margin-bottom:14px;display:flex;gap:10px;align-items:center;flex-wrap:wrap">
            <div style="flex:1;min-width:200px;position:relative">
                <span style="position:absolute;left:12px;top:9px;color:var(--m);font-size:12px"><x-icon name="search"/></span>
                <input type="text" id="circ-search" oninput="circFilter()" placeholder="Cari NIA (INX-...), nama lengkap, NIK..." style="width:100%;padding:8px 30px 8px 34px;border:1px solid var(--ln);border-radius:6px;font-size:12px">
                <span style="position:absolute;right:10px;top:8px;background:#f3f4f6;color:var(--m);font-size:10px;padding:2px 5px;border-radius:4px">ESC</span>
            </div>
            <select id="circ-category" onchange="circFilter()" style="padding:8px 12px;border:1px solid var(--ln);border-radius:6px;font-size:12px;background:#fff">
                <option value="">Semua Kategori Pemustaka</option>
                @foreach(array_values(array_unique(array_map(fn ($m) => $m['category'], $members))) as $cat)
                    @if($cat !== '')
                        <option value="{{ $cat }}">{{ $cat }}</option>
                    @endif
                @endforeach
            </select>
            <select id="circ-sort" onchange="circFilter()" style="padding:8px 12px;border:1px solid var(--ln);border-radius:6px;font-size:12px;background:#fff">
                <option value="newest">Paling Baru Terdaftar</option>
                <option value="name">Nama A-Z</option>
                <option value="loans">Pinjaman Terbanyak</option>
                <option value="fines">Denda Tertinggi</option>
            </select>
            <a href="{{ route('members.export') }}" title="Ekspor direktori ke CSV" style="background:#fff;border:1px solid var(--ln);padding:8px 10px;border-radius:6px;font-size:12px;cursor:pointer;color:var(--t);text-decoration:none;display:inline-flex;align-items:center"><x-icon name="download"/></a>
        </div>

        <!-- Sub Tabs -->
        <div style="display:flex;gap:8px;margin-bottom:12px;align-items:center;flex-wrap:wrap">
            <button type="button" class="circ-tab" data-status="" onclick="circTab(this)" style="background:#153223;color:#fff;border:none;padding:5px 12px;border-radius:20px;font-size:11.5px;font-weight:700;cursor:pointer">Semua ({{ $total }})</button>
            <button type="button" class="circ-tab" data-status="Aktif" onclick="circTab(this)" style="background:#f3f4f6;color:var(--m);border:none;padding:5px 12px;border-radius:20px;font-size:11.5px;font-weight:600;cursor:pointer">Aktif ({{ count($aktif) }})</button>
            <button type="button" class="circ-tab" data-status="Perlu Verifikasi" onclick="circTab(this)" style="background:#f3f4f6;color:var(--m);border:none;padding:5px 12px;border-radius:20px;font-size:11.5px;font-weight:600;cursor:pointer">Menunggu Verifikasi ({{ count($perluVerifikasi) }})</button>
            <button type="button" class="circ-tab" data-status="Ditangguhkan" onclick="circTab(this)" style="background:#f3f4f6;color:var(--m);border:none;padding:5px 12px;border-radius:20px;font-size:11.5px;font-weight:600;cursor:pointer">Ditangguhkan ({{ count($ditangguhkan) }})</button>
            <button type="button" class="circ-tab" data-status="Kedaluwarsa" onclick="circTab(this)" style="background:#f3f4f6;color:var(--m);border:none;padding:5px 12px;border-radius:20px;font-size:11.5px;font-weight:600;cursor:pointer">Kedaluwarsa ({{ count($kedaluwarsa) }})</button>
        </div>
        <div style="font-size:11.5px;color:var(--m);margin-bottom:10px">Menampilkan <b id="circ-count">{{ $total }}</b> data anggota relevan</div>

        <!-- Main Table -->
        <div style="background:#fff;border:1px solid var(--ln);border-radius:10px;overflow:hidden">
            <table style="width:100%;border-collapse:collapse;text-align:left;font-size:12px">
                <thead>
                    <tr style="background:#f9fafb;border-bottom:1px solid var(--ln);color:var(--m);font-size:10.5px;font-weight:700">
                        <th style="padding:12px">ANGGOTA &amp; IDENTITAS</th>
                        <th style="padding:12px">KONTAK &amp; KATEGORI</th>
                        <th style="padding:12px">PINJAMAN AKTIF</th>
                        <th style="padding:12px">STATUS AKUN</th>
                        <th style="padding:12px;text-align:right">AKSI</th>
                    </tr>
                </thead>
                <tbody id="circ-tbody">
                    @forelse($members as $m)
                        @php
                            $initials = mb_strtoupper(mb_substr($m['name'], 0, 2));
                            $statusStyle = match ($m['status']) {
                                'Aktif' => 'background:#d1fae5;color:#065f46',
                                'Perlu Verifikasi' => 'background:#fed7aa;color:#c2410c',
                                'Ditangguhkan' => 'background:#e5e7eb;color:#374151',
                                'Kedaluwarsa' => 'background:#fee2e2;color:#b91c1c',
                                default => 'background:#e5e7eb;color:#374151',
                            };
                        @endphp
                        <tr class="circ-row" data-name="{{ mb_strtolower($m['name']) }}" data-id="{{ mb_strtolower($m['id']) }}" data-nik="{{ $m['nik'] }}" data-category="{{ $m['category'] }}" data-status="{{ $m['status'] }}" data-loans="{{ $m['loans'] }}" data-fines="{{ $m['fines'] }}" data-index="{{ $loop->index }}" style="border-bottom:1px solid var(--ln)">
                            <td style="padding:12px">
                                <div style="display:flex;align-items:center;gap:10px">
                                    <div style="width:28px;height:28px;border-radius:50%;background:#b45309;color:#fff;display:grid;place-items:center;font-size:11px;font-weight:700">{{ $initials }}</div>
                                    <div>
                                        <b style="color:var(--t)">{{ $m['name'] }} <span style="font-size:9px;background:#f3f4f6;color:#374151;padding:1px 6px;border-radius:4px;font-weight:600">{{ $m['category'] }}</span></b><br>
                                        <small style="color:var(--m)">NIA : {{ $m['id'] }}</small><br>
                                        <small style="color:var(--m)">NIK: {{ $m['nik'] !== '' ? $m['nik'] : '—' }}</small>
                                    </div>
                                </div>
                            </td>
                            <td style="padding:12px">
                                <b style="color:var(--t);font-size:11.5px">{{ $m['email'] !== '' ? $m['email'] : 'Tanpa email' }}</b><br>
                                <small style="color:var(--m)">{{ $m['phone'] !== '' ? $m['phone'] : 'Tanpa telepon' }}</small><br>
                                <small style="color:var(--m)">{{ $m['address'] !== '' ? $m['address'] : ($m['source'] !== '' ? $m['source'] : 'Alamat belum diisi') }}</small>
                            </td>
                            <td style="padding:12px">
                                <b style="color:var(--t)">{{ $m['loans'] }} Buku</b><br>
                                <small style="color:var(--m)">Kuota: {{ $m['loans'] }}/3 Terpakai</small><br>
                                <small style="color:{{ $m['fines'] > 0 ? '#dc2626' : 'var(--m)' }}">Denda : {{ $lib->rp($m['fines']) }}</small>
                            </td>
                            <td style="padding:12px">
                                <span style="{{ $statusStyle }};font-size:10.5px;font-weight:700;padding:2px 8px;border-radius:12px">● {{ $m['status'] }}</span>
                            </td>
                            <td style="padding:12px;text-align:right;white-space:nowrap">
                                @if($m['status'] === 'Perlu Verifikasi')
                                    <form method="POST" action="{{ route('members.verify') }}" style="display:inline;margin:0">
                                        @csrf
                                        <input type="hidden" name="id" value="{{ $m['id'] }}">
                                        <button type="submit" title="Verifikasi berkas identitas" style="background:none;border:none;cursor:pointer;font-size:14px;color:#059669"><x-icon name="circle-check"/></button>
                                    </form>
                                @endif
                                <form method="POST" action="{{ route('members.extend') }}" style="display:inline;margin:0">
                                    @csrf
                                    <input type="hidden" name="id" value="{{ $m['id'] }}">
                                    <input type="hidden" name="years" value="1">
                                    <button type="submit" title="Perpanjang masa berlaku 1 tahun" style="background:none;border:none;cursor:pointer;font-size:14px;color:var(--t)"><x-icon name="clock"/></button>
                                </form>
                                <button type="button" title="Lihat detail" onclick="circDetail({{ $loop->index }})" style="background:none;border:none;cursor:pointer;font-size:14px;color:var(--t)"><x-icon name="eye"/></button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="padding:24px;text-align:center;color:var(--m)">Belum ada anggota terdaftar.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div id="circ-empty" style="display:none;padding:24px;text-align:center;color:var(--m);font-size:12px">Tidak ada anggota yang cocok dengan filter.</div>
        </div>
    </div>

    <!-- Right Sidebar Detail Anggota -->
    <div style="background:#fff;border:1px solid var(--ln);border-radius:12px;padding:16px;height:fit-content">
        <div id="circ-detail-empty" style="display:none;color:var(--m);font-size:12px">Pilih anggota pada tabel untuk melihat detail.</div>
        @forelse($members as $m)
            {{-- Setiap detail di-render server-side; JS hanya menyembunyikan/menampilkan,
                 supaya markup kartu tetap satu sumber (partial). --}}
            <div class="circ-detail-pane" id="circ-detail-{{ $loop->index }}" style="display:{{ $loop->first ? 'block' : 'none' }}">
                @include('panels.partials.member-detail', ['m' => $m, 'lib' => $lib])
            </div>
        @empty
            <p style="color:var(--m);font-size:12px;margin:0">Belum ada anggota terdaftar.</p>
        @endforelse
    </div>
</div>

{{-- Modal: Tambah Anggota Baru --}}
<div class="modal" id="member-add-modal" role="dialog" aria-modal="true" onclick="if(event.target===this)closeModal('member-add-modal')">
    <div class="modal-box">
        <button class="modal-close" type="button" onclick="closeModal('member-add-modal')"><x-icon name="x"/></button>
        <div class="lbl">DIREKTORI ANGGOTA • PENDAFTARAN</div>
        <h2 style="margin:4px 0 6px">Tambah Anggota Baru</h2>
        <p style="color:var(--m);font-size:12px;line-height:1.5;margin:0 0 16px">NIA dibuat otomatis. NIK dan NIA sama-sama bisa dipakai untuk login anggota.</p>
        <form method="POST" action="{{ route('members.store') }}">
            @csrf
            <div class="modal-field">
                <label>Nama Lengkap <span style="color:#dc2626">*</span></label>
                <input class="modal-input" type="text" name="name" placeholder="Misal: Eka Bayu Prasetio" required maxlength="120">
            </div>
            <div class="modal-field" style="margin-top:12px">
                <label>NIK (angka) <span style="color:#dc2626">*</span></label>
                <input class="modal-input" type="text" name="nik" placeholder="16 digit NIK" required maxlength="32">
            </div>
            <div class="modal-field" style="margin-top:12px">
                <label>Kategori Pemustaka</label>
                <select class="modal-select" name="category">
                    <option value="Umum">Masyarakat Umum</option>
                    <option value="Mahasiswa">Mahasiswa</option>
                    <option value="Dosen / Peneliti">Dosen / Peneliti</option>
                    <option value="Pelajar">Pelajar</option>
                </select>
            </div>
            <div class="modal-field" style="margin-top:12px">
                <label>Kata Sandi Awal <span style="color:#dc2626">*</span></label>
                {{-- Jangan diisi otomatis: form ini membuat akun nyata, dan nilai
                     bawaan akan menyalin kata sandi yang sama ke semua akun baru. --}}
                <input class="modal-input" type="text" name="password" placeholder="Minimal 6 karakter" required minlength="6" maxlength="60">
            </div>
            <div class="super-modal-footer">
                <button class="btn ghost" type="button" onclick="closeModal('member-add-modal')">Batal</button>
                <button class="btn" type="submit" style="background:#153223">Daftarkan Anggota</button>
            </div>
        </form>
    </div>
</div>

@include('panels.partials.member-import-modal')

<script>
    (function () {
        const rows = [...document.querySelectorAll('.circ-row')];
        const tbody = document.getElementById('circ-tbody');
        const empty = document.getElementById('circ-empty');
        const count = document.getElementById('circ-count');
        let activeStatus = '';

        window.circFilter = function () {
            const q = (document.getElementById('circ-search')?.value || '').trim().toLowerCase();
            const category = document.getElementById('circ-category')?.value || '';
            const sort = document.getElementById('circ-sort')?.value || 'newest';

            const visible = rows.filter(row => {
                const matchesStatus = activeStatus === '' || row.dataset.status === activeStatus;
                const haystack = row.dataset.name + ' ' + row.dataset.id + ' ' + row.dataset.nik;
                const matchesQuery = q === '' || haystack.includes(q);
                const matchesCategory = category === '' || row.dataset.category === category;
                return matchesStatus && matchesQuery && matchesCategory;
            });

            rows.forEach(r => r.style.display = 'none');

            visible.sort((a, b) => {
                if (sort === 'name') return a.dataset.name.localeCompare(b.dataset.name);
                if (sort === 'loans') return Number(b.dataset.loans) - Number(a.dataset.loans);
                if (sort === 'fines') return Number(b.dataset.fines) - Number(a.dataset.fines);
                return Number(a.dataset.index) - Number(b.dataset.index);
            });
            visible.forEach(r => { r.style.display = ''; tbody.appendChild(r); });

            if (count) count.textContent = visible.length;
            if (empty) empty.style.display = visible.length ? 'none' : 'block';
        };

        window.circTab = function (button) {
            activeStatus = button.dataset.status || '';
            document.querySelectorAll('.circ-tab').forEach(tab => {
                const on = tab === button;
                tab.style.background = on ? '#153223' : '#f3f4f6';
                tab.style.color = on ? '#fff' : 'var(--m)';
                tab.style.fontWeight = on ? '700' : '600';
            });
            window.circFilter();
        };

        window.circDetail = function (index) {
            document.querySelectorAll('.circ-detail-pane').forEach(p => { p.style.display = 'none'; });
            const pane = document.getElementById('circ-detail-' + index);
            const emptyPane = document.getElementById('circ-detail-empty');
            if (pane) { pane.style.display = 'block'; if (emptyPane) emptyPane.style.display = 'none'; }
            else if (emptyPane) emptyPane.style.display = 'block';
        };

        // ESC membersihkan kotak pencarian.
        const search = document.getElementById('circ-search');
        if (search) {
            search.addEventListener('keydown', e => {
                if (e.key === 'Escape') { search.value = ''; window.circFilter(); }
            });
        }

        // Hasil "Scan Barcode" tiba sebagai ?q= — isi kotak cari sebelum penyaringan awal.
        const seeded = new URLSearchParams(location.search).get('q');
        if (seeded && search) search.value = seeded;

        window.circFilter();
    })();
</script>

@include('panels.partials.member-import-script')

