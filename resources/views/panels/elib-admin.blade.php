@php
    $uploadedDigitalCollections = array_reverse($lib->digitalCollections ?? []);
    $recentBroadcasts = array_slice($lib->broadcasts ?? [], 0, 2);
@endphp

<div class="elib-admin-page">
    <header class="elib-admin-heading">
        <div>
            <div>ADMIN SIRKULASI / E-LIBRARY &amp; NOTIFIKASI</div>
            <h2>Kelola E-Library &amp; Notifikasi</h2>
            <p>Unggah materi, sertakan pratinjau e-book, jurnal ilmiah, lisensi digital, validasi unggahan pemustaka, serta konfigurasi siaran notifikasi otomatis.</p>
        </div>
        <div>
            <button type="button" onclick="openModal('digital-import-modal')">Impor Koleksi Digital</button>
            <button type="button" onclick="openModal('broadcast-modal')">Broadcast Pesan</button>
            <button type="button" class="dark" onclick="openModal('digital-upload-modal')">+ Unggah E-Book / Jurnal</button>
        </div>
    </header>

    <section class="elib-admin-stats">
        <article><span>TOTAL KOLEKSI DIGITAL</span><b>{{ number_format(8450 + count($uploadedDigitalCollections), 0, ',', '.') }}</b><small>Judul aktif</small></article>
        <article><span>AKUN TERDAFTAR</span><b>3.240</b><small>Sinkronisasi hari ini</small></article>
        <article><span>RUANG PENYIMPANAN</span><b>89%</b><small>Terpakai 1.8 TB</small></article>
        <article><span>LAYANAN AKSES</span><b>99.8%</b><small>Status normal</small></article>
    </section>

    @if(session('elib_error'))
        <div class="elib-admin-alert elib-admin-alert-error"><x-icon name="triangle-alert"/> {{ session('elib_error') }}</div>
    @endif
    @if($errors->any())
        <div class="elib-admin-alert elib-admin-alert-error"><x-icon name="triangle-alert"/> {{ $errors->first() }}</div>
    @endif

    <section class="elib-admin-layout">
        <div class="elib-admin-main">
            <div class="elib-admin-filter">
                <input id="digital-collection-search" type="search" placeholder="Cari judul e-book, penulis, ISBN, atau kode koleksi..." oninput="filterDigitalCollections()">
                <select id="digital-collection-format" onchange="filterDigitalCollections()">
                    <option value="all">Semua Format &amp; Kategori</option>
                    <option value="PDF">PDF</option>
                    <option value="EPUB">EPUB</option>
                    <option value="PERLU VALIDASI">Perlu Validasi</option>
                </select>
                <select id="digital-collection-sort" onchange="sortDigitalCollections()">
                    <option value="newest">Terbaru Ditambahkan</option>
                    <option value="title">Judul A–Z</option>
                </select>
                <button type="button" onclick="filterDigitalCollections()">Filter</button>
            </div>
            <div class="elib-admin-tabs"><b>Semua Koleksi ({{ number_format(8450 + count($uploadedDigitalCollections), 0, ',', '.') }})</b><span>Perlu Validasi (8)</span><span>Lisensi Akan Berakhir</span><span>Pengaturan Distribusi</span></div>
            <div class="elib-admin-table">
                <table>
                    <thead><tr><th><input type="checkbox" aria-label="Pilih semua koleksi"></th><th>JUDUL &amp; INFORMASI</th><th>FORMAT / LISENSI</th><th>UKURAN / AKSES</th><th>STATUS</th></tr></thead>
                    <tbody id="digital-collections-table">
                        @foreach($uploadedDigitalCollections as $collection)
                            <tr class="digital-collection-row" data-title="{{ strtolower($collection['title']) }}" data-author="{{ strtolower($collection['author']) }}" data-format="{{ $collection['format'] }}" data-status="{{ $collection['status'] }}">
                                <td><input type="checkbox"></td>
                                <td><span class="digital-collection-placeholder"><x-icon name="file-text"/></span><b>{{ $collection['title'] }}</b><small>{{ $collection['author'] }} · {{ $collection['category'] }}</small></td>
                                <td>{{ $collection['format'] }} / {{ $collection['license'] }}</td>
                                <td>{{ $collection['size'] ?: '—' }}<br><small>{{ number_format($collection['readers'], 0, ',', '.') }} pembaca</small></td>
                                <td>{!! $collection['status'] === 'AKTIF' ? '<em>AKTIF</em>' : '<i>PERLU VALIDASI</i>' !!}</td>
                            </tr>
                        @endforeach
                        <tr class="digital-collection-row" data-title="filosofi teras panduan stoikisme" data-author="henry manampiring" data-format="EPUB" data-status="AKTIF"><td><input type="checkbox"></td><td><img src="{{ asset('foto/Filosofi Teras.jpeg') }}" alt=""><b>Filosofi Teras: Panduan Stoikisme</b><small>Henry Manampiring · E-book</small></td><td>EPUB / DRM</td><td>12.4 MB<br><small>2.340 pembaca</small></td><td><em>AKTIF</em></td></tr>
                        <tr class="digital-collection-row" data-title="atomic habits" data-author="james clear" data-format="EPUB" data-status="AKTIF"><td><input type="checkbox"></td><td><img src="{{ asset('foto/Atomic Habits.jpeg') }}" alt=""><b>Atomic Habits</b><small>James Clear · Gramedia</small></td><td>EPUB / Audiobook</td><td>8.7 MB<br><small>1.820 pembaca</small></td><td><em>AKTIF</em></td></tr>
                        <tr class="digital-collection-row" data-title="jurnal riset kecerdasan buatan" data-author="brin" data-format="PDF" data-status="PERLU VALIDASI"><td><input type="checkbox"></td><td><img src="{{ asset('foto/Metodologi Penelitian Kualitatif.jpeg') }}" alt=""><b>Jurnal Riset Kecerdasan Buatan Vol. 14</b><small>BRIN · Repositori Ilmiah</small></td><td>PDF / Akses Terbuka</td><td>4.9 MB<br><small>860 pembaca</small></td><td><i>PERLU VALIDASI</i></td></tr>
                        <tr class="digital-collection-row" data-title="bumi manusia" data-author="pramoedya ananta toer" data-format="EPUB" data-status="AKTIF"><td><input type="checkbox"></td><td><img src="{{ asset('foto/Bumi Manusia.jpeg') }}" alt=""><b>Bumi Manusia</b><small>Pramoedya Ananta Toer</small></td><td>EPUB / DRM</td><td>10.3 MB<br><small>1.340 pembaca</small></td><td><em>AKTIF</em></td></tr>
                    </tbody>
                </table>
                <footer>Menampilkan {{ 4 + count($uploadedDigitalCollections) }} dari {{ number_format(8450 + count($uploadedDigitalCollections), 0, ',', '.') }} koleksi digital <b>1</b> 2 3 ... 2.113</footer>
            </div>
            <div class="elib-admin-guide"><b>Pedoman Tata Kelola Repository Digital</b><p>Pastikan metadata, lisensi, dan hak distribusi sudah tervalidasi sebelum koleksi diterbitkan kepada seluruh pemustaka.</p></div>
        </div>

        <aside class="elib-admin-side">
            <section><div class="side-title"><b>Status Gateway Notifikasi</b><em>AKTIF</em></div><p>WhatsApp, email, dan push notification</p><div class="channel"><span>WhatsApp Gateway</span><b>ON</b></div><div class="channel"><span>Email Transactional</span><b>ON</b></div><div class="channel"><span>Push Notification</span><b>ON</b></div></section>
            <section><b>Notifikasi Terbaru</b><div class="notice">Lisensi e-book <strong>Filosofi Teras</strong> akan berakhir dalam 14 hari.</div><div class="notice">8 unggahan pemustaka menunggu validasi pustakawan.</div>@foreach($recentBroadcasts as $broadcast)<div class="notice"><strong>{{ $broadcast['title'] }}</strong><br><small>{{ $broadcast['channel'] }} · {{ $broadcast['recipient'] }}</small></div>@endforeach<button type="button" class="dark wide" onclick="openModal('broadcast-modal')">Buka Pusat Notifikasi</button></section>
            <section><b>Lisensi &amp; Server</b><div class="side-metric"><span>Penyimpanan terpakai</span><strong>1.8 TB / 2 TB</strong></div><div class="progress"><i></i></div><div class="side-metric"><span>Lisensi e-book aktif</span><strong>3.240 judul</strong></div></section>
        </aside>
    </section>
</div>

<div class="super-modal-overlay" id="digital-upload-modal" role="dialog" aria-modal="true" aria-labelledby="digital-upload-title" onclick="if(event.target === this) closeModal('digital-upload-modal')">
    <div class="super-modal-content">
        <div class="super-modal-header"><div><h3 class="super-modal-title" id="digital-upload-title">Unggah E-Book / Jurnal</h3><p class="super-modal-sub">Simpan berkas PDF atau EPUB beserta metadata dan lisensi distribusinya.</p></div><button type="button" class="super-modal-close" aria-label="Tutup" onclick="closeModal('digital-upload-modal')">&times;</button></div>
        <form action="{{ route('digital-collections.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="modal-form-grid">
                <div class="modal-field modal-form-full"><label>Judul Koleksi</label><input name="title" class="modal-input" maxlength="160" required placeholder="Contoh: Pengantar Literasi Digital"></div>
                <div class="modal-field"><label>Penulis / Institusi</label><input name="author" class="modal-input" maxlength="120" required placeholder="Nama penulis atau penerbit"></div>
                <div class="modal-field"><label>Kategori</label><input name="category" class="modal-input" maxlength="80" required placeholder="Contoh: Teknologi Informasi"></div>
                <div class="modal-field"><label>Format Berkas</label><select name="format" class="modal-select"><option value="PDF">PDF</option><option value="EPUB">EPUB</option></select></div>
                <div class="modal-field"><label>Lisensi Distribusi</label><select name="license" class="modal-select"><option>Akses Terbuka</option><option>DRM</option><option>Terbatas Internal</option></select></div>
                <div class="modal-field modal-form-full"><label>Berkas E-Book / Jurnal (PDF atau EPUB, maks. 20 MB)</label><input name="file" class="modal-input" type="file" accept=".pdf,.epub,application/pdf,application/epub+zip" required></div>
            </div>
            <div class="super-modal-footer"><button type="button" class="btn-member-outline" onclick="closeModal('digital-upload-modal')">Batal</button><button class="btn-member-primary" type="submit"><x-icon name="upload"/> Unggah &amp; Terbitkan</button></div>
        </form>
    </div>
</div>

<div class="super-modal-overlay" id="digital-import-modal" role="dialog" aria-modal="true" aria-labelledby="digital-import-title" onclick="if(event.target === this) closeModal('digital-import-modal')">
    <div class="super-modal-content">
        <div class="super-modal-header"><div><h3 class="super-modal-title" id="digital-import-title">Impor Koleksi Digital</h3><p class="super-modal-sub">Impor metadata dari CSV untuk dilanjutkan ke proses validasi pustakawan.</p></div><button type="button" class="super-modal-close" aria-label="Tutup" onclick="closeModal('digital-import-modal')">&times;</button></div>
        <form action="{{ route('digital-collections.import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="elib-import-hint"><x-icon name="file-text"/><span>CSV wajib memiliki kolom: <b>judul, penulis, kategori, format, lisensi</b>. Format hanya PDF atau EPUB; maksimal 500 baris.</span></div>
            <div class="modal-field"><label>Pilih CSV Metadata</label><input name="file" class="modal-input" type="file" accept=".csv,text/csv" required></div>
            <div class="super-modal-footer"><button type="button" class="btn-member-outline" onclick="closeModal('digital-import-modal')">Batal</button><button class="btn-member-primary" type="submit"><x-icon name="upload"/> Impor Metadata</button></div>
        </form>
    </div>
</div>

<div class="super-modal-overlay" id="broadcast-modal" role="dialog" aria-modal="true" aria-labelledby="broadcast-title" onclick="if(event.target === this) closeModal('broadcast-modal')">
    <div class="super-modal-content">
        <div class="super-modal-header"><div><h3 class="super-modal-title" id="broadcast-title">Broadcast Pesan</h3><p class="super-modal-sub">Kirim informasi layanan dan koleksi baru kepada kelompok anggota terpilih.</p></div><button type="button" class="super-modal-close" aria-label="Tutup" onclick="closeModal('broadcast-modal')">&times;</button></div>
        <form action="{{ route('notifications.broadcast') }}" method="POST">
            @csrf
            <div class="modal-form-grid">
                <div class="modal-field modal-form-full"><label>Judul Pesan</label><input name="title" class="modal-input" maxlength="100" required placeholder="Contoh: Koleksi E-Book Baru Tersedia"></div>
                <div class="modal-field"><label>Tujuan Penerima</label><select name="recipient" class="modal-select"><option>Semua Anggota</option><option>Anggota Aktif</option><option>Anggota Dengan Tagihan</option></select></div>
                <div class="modal-field"><label>Kanal Pengiriman</label><select name="channel" class="modal-select"><option>Semua Kanal</option><option>WhatsApp</option><option>Email</option><option>Push Notification</option></select></div>
                <div class="modal-field modal-form-full"><label>Isi Pesan</label><textarea name="message" class="modal-input" rows="5" maxlength="500" required placeholder="Tuliskan informasi yang ingin dikirim kepada anggota..."></textarea></div>
            </div>
            <div class="super-modal-footer"><button type="button" class="btn-member-outline" onclick="closeModal('broadcast-modal')">Batal</button><button class="btn-member-primary" type="submit"><x-icon name="send"/> Kirim Broadcast</button></div>
        </form>
    </div>
</div>

<script>
    function filterDigitalCollections() {
        const query = document.getElementById('digital-collection-search').value.toLowerCase().trim();
        const filter = document.getElementById('digital-collection-format').value;
        document.querySelectorAll('.digital-collection-row').forEach(row => {
            const text = (row.dataset.title + ' ' + row.dataset.author).toLowerCase();
            const matchesFilter = filter === 'all' || row.dataset.format === filter || row.dataset.status === filter;
            row.hidden = !(text.includes(query) && matchesFilter);
        });
    }
    function sortDigitalCollections() {
        const mode = document.getElementById('digital-collection-sort').value;
        if (mode !== 'title') return;
        const body = document.getElementById('digital-collections-table');
        [...body.querySelectorAll('.digital-collection-row')].sort((a, b) => a.dataset.title.localeCompare(b.dataset.title, 'id')).forEach(row => body.appendChild(row));
    }
    @if(session('elib_error') || $errors->any())
        window.addEventListener('DOMContentLoaded', () => openModal('digital-upload-modal'), { once: true });
    @endif
</script>
