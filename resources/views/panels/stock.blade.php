{{--
    Admin Sirkulasi: Kelola Koleksi Buku & Eksemplar
    Data bersumber dari App\Support\Library (session), bukan contoh statis.
--}}
@php
    $collection = $lib->collection();
    $totalTitles = count($collection);
    $totalCopies = array_sum(array_column($collection, 'copies'));
    $totalBorrowed = array_sum(array_column($collection, 'borrowed'));
    $totalAvailable = array_sum(array_column($collection, 'available'));
    $availablePct = $totalCopies > 0 ? round($totalAvailable / $totalCopies * 100, 1) : 0;
    $categories = array_values(array_unique(array_map(fn ($b) => $b['c'], $collection)));
    $bookImport = session(\App\Support\BookImport::SESSION_KEY);
    $bookImportResult = session(\App\Support\BookImport::SESSION_KEY.'_result');
@endphp

<div class="collection-management-page" style="display:grid;grid-template-columns:1fr 340px;gap:20px;max-width:1450px;margin:0 auto">
    <div class="member-management-main" style="min-width:0">
        <div class="member-management-heading" style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:16px">
            <div>
                <div style="font-size:10px;color:var(--m);font-weight:700;letter-spacing:.05em;margin-bottom:3px">DASHBOARD ADMIN SIRKULASI &rsaquo; KELOLA KOLEKSI BUKU &amp; EKSEMPLAR</div>
                <h2 style="font-size:22px;font-weight:800;color:var(--t);margin:0;display:flex;align-items:center;gap:10px">
                    Kelola Koleksi Buku &amp; Eksemplar
                    <span style="font-size:9.5px;background:#e5e7eb;color:var(--t);padding:2px 8px;border-radius:4px;font-weight:600">Modul Master Koleksi &amp; Inventaris</span>
                </h2>
                <p style="font-size:11.5px;color:var(--m);margin:3px 0 0">Pusat kendali data bibliografi, eksemplar fisik &amp; digital. Registrasi barcode RFID, klasifikasi DDC, kontrol ketersediaan rak, serta opname stok eksemplar secara real-time.</p>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end">
                <a href="{{ route('stock.labels.print') }}" target="_blank" rel="noopener" style="background:#fff;border:1px solid var(--ln);color:var(--t);padding:7px 12px;border-radius:8px;font-size:11.5px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px;text-decoration:none"><x-icon name="printer"/> Cetak Barcode &amp; Label Massal</a>
                <button type="button" onclick="openModal('book-import-modal')" style="background:#fff;border:1px solid var(--ln);color:var(--t);padding:7px 12px;border-radius:8px;font-size:11.5px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px"><x-icon name="download"/> Import Katalog MARC/Excel</button>
                <button type="button" style="background:#153223;color:#fff;border:none;padding:7px 14px;border-radius:8px;font-size:11.5px;font-weight:700;cursor:pointer" onclick="openModal('add-book-modal')">+ Tambah Judul / Eksemplar Baru</button>
            </div>
        </div>

        <!-- Top Stats Grid -->
        <div class="member-management-stats" style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:18px">
            <div style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:14px">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px">
                    <span style="font-size:10px;color:var(--m);font-weight:700">TOTAL KOLEKSI / JUDUL TERDAFTAR</span>
                    <span style="color:#059669"><x-icon name="package"/></span>
                </div>
                <div style="font-size:22px;font-weight:800;color:var(--t)">{{ number_format($totalTitles, 0, ',', '.') }} <span style="font-size:11px;font-weight:normal;color:var(--m)">Judul</span></div>
                <span style="font-size:10px;color:#059669;font-weight:600;background:#ecfdf5;padding:2px 6px;border-radius:4px;display:inline-block;margin-top:6px">{{ count($categories) }} kategori berbeda</span>
            </div>

            <div style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:14px">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px">
                    <span style="font-size:10px;color:var(--m);font-weight:700">EKSEMPLAR FISIK TERSEDIA</span>
                    <span style="color:#2563eb"><x-icon name="landmark"/></span>
                </div>
                <div style="font-size:22px;font-weight:800;color:var(--t)">{{ number_format($totalCopies, 0, ',', '.') }} <span style="font-size:11px;font-weight:normal;color:var(--m)">Buku</span></div>
                <span style="font-size:10px;color:var(--m);display:block;margin-top:6px">● Tersedia di rak: {{ number_format($totalAvailable, 0, ',', '.') }} ({{ $availablePct }}%)</span>
            </div>

            <div style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:14px">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px">
                    <span style="font-size:10px;color:var(--m);font-weight:700">EKSEMPLAR SEDANG DIPINJAM</span>
                    <span style="color:#d97706"><x-icon name="book-open"/></span>
                </div>
                <div style="font-size:22px;font-weight:800;color:var(--t)">{{ number_format($totalBorrowed, 0, ',', '.') }} <span style="font-size:11px;font-weight:normal;color:var(--m)">Buku</span></div>
                <span style="font-size:10px;color:#d97706;font-weight:600;background:#fef3c7;padding:2px 6px;border-radius:4px;display:inline-block;margin-top:6px"><x-icon name="triangle-alert"/> {{ count($lib->outstandingFines()) }} transaksi menunggak denda</span>
            </div>

            <div style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:14px">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px">
                    <span style="font-size:10px;color:var(--m);font-weight:700">STOK HABIS / KRITIS</span>
                    <span style="font-size:14px"><x-icon name="triangle-alert"/></span>
                </div>
                @php
                    $critical = array_values(array_filter($collection, fn ($b) => $b['available'] <= 0));
                    $low = array_values(array_filter($collection, fn ($b) => $b['available'] > 0 && $b['available'] <= 1));
                @endphp
                <div style="font-size:22px;font-weight:800;color:var(--t)">{{ count($critical) }} <span style="font-size:11px;font-weight:normal;color:var(--m)">Judul</span></div>
                <span style="font-size:10px;color:#dc2626;font-weight:600;background:#fee2e2;padding:2px 6px;border-radius:4px;display:inline-block;margin-top:6px"><x-icon name="zap"/> {{ count($low) }} judul sisa 1 eksemplar</span>
            </div>
        </div>

        <!-- Search & Filters -->
        <div class="member-management-toolbar" style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:12px;margin-bottom:14px;display:flex;gap:10px;align-items:center;flex-wrap:wrap">
            <div style="flex:1;min-width:200px;position:relative">
                <span style="position:absolute;left:12px;top:9px;color:var(--m);font-size:12px"><x-icon name="search"/></span>
                <input type="text" id="stock-search" oninput="stockFilter()" placeholder="Cari ISBN, Judul Buku, Barcode, Pengarang, DDC..." style="width:100%;padding:8px 30px 8px 34px;border:1px solid var(--ln);border-radius:6px;font-size:12px">
                <span style="position:absolute;right:10px;top:8px;background:#f3f4f6;color:var(--m);font-size:10px;padding:2px 5px;border-radius:4px">ESC</span>
            </div>
            <select id="stock-category" onchange="stockFilter()" style="padding:8px 12px;border:1px solid var(--ln);border-radius:6px;font-size:12px;background:#fff">
                <option value="">Semua Klasifikasi / Kategori</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat }}">{{ $cat }}</option>
                @endforeach
            </select>
            <select id="stock-sort" onchange="stockFilter()" style="padding:8px 12px;border:1px solid var(--ln);border-radius:6px;font-size:12px;background:#fff">
                <option value="newest">Paling Baru Ditambahkan</option>
                <option value="title">Judul A-Z</option>
                <option value="available">Ketersediaan Terbanyak</option>
                <option value="borrowed">Paling Sering Dipinjam</option>
            </select>
            <a href="{{ route('stock.export') }}" title="Ekspor katalog ke CSV" style="background:#fff;border:1px solid var(--ln);padding:8px 10px;border-radius:6px;font-size:12px;cursor:pointer;color:var(--t);text-decoration:none;display:inline-flex;align-items:center"><x-icon name="download"/></a>
        </div>

        <!-- Sub Tabs -->
        <div class="collection-tabs" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;flex-wrap:wrap;gap:8px">
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <button type="button" class="stock-tab" data-status="" onclick="stockTab(this)" style="background:#153223;color:#fff;border:none;padding:5px 12px;border-radius:20px;font-size:11.5px;font-weight:700;cursor:pointer">Semua ({{ $totalTitles }})</button>
                <button type="button" class="stock-tab" data-status="tersedia" onclick="stockTab(this)" style="background:#f3f4f6;color:var(--m);border:none;padding:5px 12px;border-radius:20px;font-size:11.5px;font-weight:600;cursor:pointer">Tersedia di Rak ({{ $totalTitles - count($critical) }})</button>
                <button type="button" class="stock-tab" data-status="dipinjam" onclick="stockTab(this)" style="background:#f3f4f6;color:var(--m);border:none;padding:5px 12px;border-radius:20px;font-size:11.5px;font-weight:600;cursor:pointer">Sedang Dipinjam ({{ count(array_filter($collection, fn ($b) => $b['borrowed'] > 0)) }})</button>
                <button type="button" class="stock-tab" data-status="habis" onclick="stockTab(this)" style="background:#f3f4f6;color:var(--m);border:none;padding:5px 12px;border-radius:20px;font-size:11.5px;font-weight:600;cursor:pointer">Stok Habis ({{ count($critical) }})</button>
            </div>
        </div>
        <div style="font-size:11.5px;color:var(--m);margin-bottom:10px">Menampilkan <b id="stock-count">{{ $totalTitles }}</b> judul koleksi</div>

        <!-- Main Table -->
        <div class="member-management-table" style="background:#fff;border:1px solid var(--ln);border-radius:10px;overflow:hidden">
            <table style="width:100%;border-collapse:collapse;text-align:left;font-size:12px">
                <thead>
                    <tr style="background:#f9fafb;border-bottom:1px solid var(--ln);color:var(--m);font-size:10.5px;font-weight:700">
                        <th style="padding:12px">KOLEKSI &amp; BIBLIOGRAFI</th>
                        <th style="padding:12px">KATEGORI &amp; RAK</th>
                        <th style="padding:12px">STOK EKSEMPLAR</th>
                        <th style="padding:12px">STATUS</th>
                        <th style="padding:12px;text-align:right">AKSI</th>
                    </tr>
                </thead>
                <tbody id="stock-tbody">
                    @forelse($collection as $b)
                        @php
                            $criticalRow = $b['available'] <= 0;
                            $lowRow = ! $criticalRow && $b['available'] <= 1;
                            $stateKey = $criticalRow ? 'habis' : 'tersedia';
                        @endphp
                        <tr class="stock-row" data-index="{{ $loop->index }}" data-code="{{ mb_strtolower($lib->copyCode($b['id'])) }}" data-title="{{ mb_strtolower($b['t']) }}" data-author="{{ mb_strtolower($b['a']) }}" data-isbn="{{ mb_strtolower($b['isbn'] ?? '') }}" data-ddc="{{ mb_strtolower($b['ddc'] ?? '') }}" data-category="{{ $b['c'] }}" data-available="{{ $b['available'] }}" data-borrowed="{{ $b['borrowed'] }}" data-state="{{ $stateKey }}" data-hasloan="{{ $b['borrowed'] > 0 ? '1' : '0' }}" style="border-bottom:1px solid var(--ln)">
                            <td style="padding:12px">
                                <div style="display:flex;gap:10px;align-items:flex-start">
                                    <div style="width:38px;height:52px;background:#f3f4f6;border-radius:4px;flex-shrink:0;display:grid;place-items:center;color:var(--m);font-size:9px;font-weight:700">B{{ $b['id'] }}</div>
                                    <div style="min-width:0">
                                        <b style="font-size:13px;color:var(--t);display:block">{{ $b['t'] }}</b>
                                        <small style="color:var(--m);display:block">DDC: {{ ($b['ddc'] ?? '') !== '' ? $b['ddc'] : '—' }} • {{ $b['a'] }}</small>
                                        @if(($b['publisher'] ?? '') !== '')
                                            <small style="color:var(--m)">{{ $b['publisher'] }} ({{ ($b['year'] ?? 0) > 0 ? $b['year'] : '—' }})</small><br>
                                        @endif
                                        @if(($b['isbn'] ?? '') !== '')
                                            <small style="color:#0284c7">ISBN: {{ $b['isbn'] }}</small>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td style="padding:12px">
                                <b style="color:var(--t)">{{ $b['c'] }}</b><br>
                                <small style="color:var(--m)">{{ $b['s'] }}</small>
                            </td>
                            <td style="padding:12px">
                                <b style="color:var(--t)">{{ $b['copies'] }} Eksemplar</b><br>
                                @if($criticalRow)
                                    <span style="color:#dc2626;font-size:10.5px;background:#fee2e2;padding:1px 6px;border-radius:4px;display:inline-block;margin-top:3px"><x-icon name="triangle-alert"/> Stok Habis</span>
                                @elseif($lowRow)
                                    <span style="color:#b45309;font-size:10.5px;background:#fef3c7;padding:1px 6px;border-radius:4px;display:inline-block;margin-top:3px"><x-icon name="triangle-alert"/> Sisa {{ $b['available'] }} di Rak</span>
                                @else
                                    <span style="color:#059669;font-size:10.5px;background:#d1fae5;padding:1px 6px;border-radius:4px;display:inline-block;margin-top:3px">● Tersedia {{ $b['available'] }} di Rak</span>
                                @endif
                                <br>
                                <small style="color:var(--m)">{{ $b['borrowed'] }} Sedang Dipinjam</small>
                            </td>
                            <td style="padding:12px">
                                @if($criticalRow)
                                    <span style="background:#fee2e2;color:#b91c1c;font-size:10.5px;font-weight:700;padding:2px 8px;border-radius:4px">Habis Terpinjam</span>
                                @else
                                    <span style="background:#d1fae5;color:#065f46;font-size:10.5px;font-weight:700;padding:2px 8px;border-radius:4px">● Aktif Terbit</span>
                                @endif
                            </td>
                            <td style="padding:12px;text-align:right;white-space:nowrap">
                                <button type="button" title="Ubah jumlah eksemplar" onclick="stockEditCopies({{ $b['id'] }}, {{ $b['copies'] }}, {{ $b['borrowed'] }})" style="background:none;border:none;cursor:pointer;font-size:14px;margin-right:6px"><x-icon name="pencil"/></button>
                                <button type="button" title="Lihat detail" onclick="stockDetail({{ $loop->index }})" style="background:none;border:none;cursor:pointer;font-size:14px"><x-icon name="eye"/></button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="padding:24px;text-align:center;color:var(--m)">Katalog masih kosong.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div id="stock-empty" style="display:none;padding:24px;text-align:center;color:var(--m);font-size:12px">Tidak ada koleksi yang cocok dengan filter.</div>
            <div style="padding:12px 16px;display:flex;justify-content:space-between;align-items:center;background:#f9fafb;font-size:11.5px;color:var(--m)">
                <span>Menampilkan <b id="stock-count-foot">{{ $totalTitles }}</b> dari <b>{{ $totalTitles }}</b> judul koleksi</span>
                <span>{{ number_format($totalCopies, 0, ',', '.') }} eksemplar total</span>
            </div>
        </div>
    </div>

    <!-- Right Sidebar Detail Koleksi -->
    <div class="member-management-detail" style="height:fit-content">
        @forelse($collection as $b)
            <div class="stock-detail-pane" id="stock-detail-{{ $loop->index }}" style="display:{{ $loop->first ? 'block' : 'none' }};background:#fff;border:1px solid var(--ln);border-radius:12px;padding:16px">
                @include('panels.partials.book-detail', ['b' => $b, 'lib' => $lib])
            </div>
        @empty
            <p style="color:var(--m);font-size:12px;margin:0">Belum ada koleksi.</p>
        @endforelse
    </div>
</div>

{{-- Modal: Tambah Judul / Eksemplar --}}
<div class="modal" id="add-book-modal" role="dialog" aria-modal="true" onclick="if(event.target===this)closeModal('add-book-modal')">
    <div class="modal-box" style="max-width:560px">
        <button class="modal-close" type="button" onclick="closeModal('add-book-modal')"><x-icon name="x"/></button>
        <div class="lbl">MASTER BIBLIOGRAFI • KATALOG</div>
        <h2 style="margin:4px 0 6px">Tambah Judul / Eksemplar Baru</h2>
        <p style="color:var(--m);font-size:12px;line-height:1.5;margin:0 0 16px">Judul baru langsung tersedia untuk dipinjam sesuai jumlah eksemplar yang diisi.</p>
        <form method="POST" action="{{ route('stock.add') }}">
            @csrf
            <div class="modal-field">
                <label>Judul Buku <span style="color:#dc2626">*</span></label>
                <input class="modal-input" type="text" name="t" placeholder="Masukkan judul lengkap..." required>
            </div>
            <div class="modal-field" style="margin-top:12px">
                <label>Pengarang <span style="color:#dc2626">*</span></label>
                <input class="modal-input" type="text" name="a" placeholder="Nama pengarang utama..." required>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:12px">
                <div class="modal-field">
                    <label>Kategori</label>
                    <input class="modal-input" type="text" name="c" placeholder="mis. Fiksi & Sastra" list="stock-cats">
                    <datalist id="stock-cats">
                        @foreach($categories as $cat)<option value="{{ $cat }}">@endforeach
                    </datalist>
                </div>
                <div class="modal-field">
                    <label>Lokasi Rak</label>
                    <input class="modal-input" type="text" name="s" placeholder="mis. Rak Fiksi 02">
                </div>
                <div class="modal-field">
                    <label>Klasifikasi DDC</label>
                    <input class="modal-input" type="text" name="ddc" placeholder="mis. 899.221">
                </div>
                <div class="modal-field">
                    <label>ISBN</label>
                    <input class="modal-input" type="text" name="isbn" placeholder="978-xxx-xxx-xxx-x">
                </div>
                <div class="modal-field">
                    <label>Penerbit</label>
                    <input class="modal-input" type="text" name="publisher" placeholder="Nama penerbit">
                </div>
                <div class="modal-field">
                    <label>Tahun Terbit</label>
                    <input class="modal-input" type="number" name="year" placeholder="{{ date('Y') }}" min="0" max="2100">
                </div>
            </div>
            <div class="modal-field" style="margin-top:12px">
                <label>Jumlah Eksemplar <span style="color:#dc2626">*</span></label>
                <input class="modal-input" type="number" name="copies" value="1" min="1" max="999" required>
            </div>
            <div class="super-modal-footer">
                <button class="btn ghost" type="button" onclick="closeModal('add-book-modal')">Batal</button>
                <button class="btn" type="submit" style="background:#153223">Daftarkan ke Katalog</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal: Ubah Eksemplar --}}
<div class="modal" id="copies-modal" role="dialog" aria-modal="true" onclick="if(event.target===this)closeModal('copies-modal')">
    <div class="modal-box">
        <button class="modal-close" type="button" onclick="closeModal('copies-modal')"><x-icon name="x"/></button>
        <div class="lbl">MASTER KOLEKSI • EKSEMPLAR</div>
        <h2 style="margin:4px 0 6px">Ubah Jumlah Eksemplar</h2>
        <p id="copies-note" style="color:var(--m);font-size:12px;line-height:1.5;margin:0 0 16px"></p>
        <form method="POST" action="" id="copies-form">
            @csrf
            <div class="modal-field">
                <label>Jumlah Eksemplar <span style="color:#dc2626">*</span></label>
                <input class="modal-input" type="number" name="copies" id="copies-input" min="1" max="999" required>
            </div>
            <div class="super-modal-footer">
                <button class="btn ghost" type="button" onclick="closeModal('copies-modal')">Batal</button>
                <button class="btn" type="submit" style="background:#153223">Simpan</button>
            </div>
        </form>
    </div>
</div>

@include('panels.partials.book-import-modal')

<script>
    (function () {
        const rows = [...document.querySelectorAll('.stock-row')];
        const tbody = document.getElementById('stock-tbody');
        const empty = document.getElementById('stock-empty');
        const count = document.getElementById('stock-count');
        const countFoot = document.getElementById('stock-count-foot');
        let activeStatus = '';

        window.stockFilter = function () {
            const q = (document.getElementById('stock-search')?.value || '').trim().toLowerCase();
            const category = document.getElementById('stock-category')?.value || '';
            const sort = document.getElementById('stock-sort')?.value || 'newest';

            const visible = rows.filter(row => {
                const hay = row.dataset.code + ' ' + row.dataset.title + ' ' + row.dataset.author + ' ' + row.dataset.isbn + ' ' + row.dataset.ddc;
                const matchQ = q === '' || hay.includes(q);
                const matchCat = category === '' || row.dataset.category === category;
                let matchStatus = true;
                if (activeStatus === 'tersedia') matchStatus = row.dataset.state === 'tersedia';
                else if (activeStatus === 'habis') matchStatus = row.dataset.state === 'habis';
                else if (activeStatus === 'dipinjam') matchStatus = row.dataset.hasloan === '1';
                return matchQ && matchCat && matchStatus;
            });

            rows.forEach(r => r.style.display = 'none');
            visible.sort((a, b) => {
                if (sort === 'title') return a.dataset.title.localeCompare(b.dataset.title);
                if (sort === 'available') return Number(b.dataset.available) - Number(a.dataset.available);
                if (sort === 'borrowed') return Number(b.dataset.borrowed) - Number(a.dataset.borrowed);
                return Number(a.dataset.index) - Number(b.dataset.index);
            });
            visible.forEach(r => { r.style.display = ''; tbody.appendChild(r); });

            if (count) count.textContent = visible.length;
            if (countFoot) countFoot.textContent = visible.length;
            if (empty) empty.style.display = visible.length ? 'none' : 'block';
        };

        window.stockTab = function (button) {
            activeStatus = button.dataset.status || '';
            document.querySelectorAll('.stock-tab').forEach(t => {
                const on = t === button;
                t.style.background = on ? '#153223' : '#f3f4f6';
                t.style.color = on ? '#fff' : 'var(--m)';
                t.style.fontWeight = on ? '700' : '600';
            });
            window.stockFilter();
        };

        window.stockDetail = function (index) {
            document.querySelectorAll('.stock-detail-pane').forEach(p => { p.style.display = 'none'; });
            const pane = document.getElementById('stock-detail-' + index);
            if (pane) pane.style.display = 'block';
        };

        window.stockEditCopies = function (id, copies, borrowed) {
            const form = document.getElementById('copies-form');
            form.action = '{{ url('/stok') }}/' + id + '/eksemplar';
            const input = document.getElementById('copies-input');
            input.value = copies;
            input.min = Math.max(1, borrowed);
            document.getElementById('copies-note').textContent = borrowed > 0
                ? borrowed + ' eksemplar sedang dipinjam — jumlah tidak boleh kurang dari itu.'
                : 'Tidak ada eksemplar yang sedang dipinjam.';
            openModal('copies-modal');
        };

        const search = document.getElementById('stock-search');
        if (search) search.addEventListener('keydown', e => { if (e.key === 'Escape') { search.value = ''; window.stockFilter(); } });

        // Hasil "Scan Barcode" tiba sebagai ?q= — isi kotak cari sebelum penyaringan awal.
        const seeded = new URLSearchParams(location.search).get('q');
        if (seeded && search) search.value = seeded;

        window.stockFilter();
    })();
</script>

@include('panels.partials.book-import-script')
