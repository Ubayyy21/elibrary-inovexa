<div class="notif-page-header" style="margin-bottom:24px;">
    <div style="font-size:11px;color:var(--m);margin-bottom:2px;">Portal Anggota › <span style="color:var(--t);font-weight:600;">Notifikasi</span></div>
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">
        <div>
            <h1 style="font-size:26px;font-weight:800;margin:0;color:var(--t);letter-spacing:-0.02em;">Notifikasi &amp; Pemberitahuan</h1>
            <p style="color:var(--m);margin:4px 0 0;font-size:13px">Pantau status pengembalian, pengambilan di loker pintar, dan aktivitas sirkulasi Anda.</p>
        </div>
        <div style="display:flex;gap:8px;align-items:center;">
            <button type="button" class="btn ghost" onclick="markAllRead(this)" style="font-size:12px;padding:8px 14px;display:flex;align-items:center;gap:6px;background:#fff;border:1px solid var(--ln);border-radius:8px;font-weight:600;box-shadow:0 1px 2px rgba(0,0,0,0.02);">
                <span>(ok)</span> Tandai Sudah Dibaca
            </button>
            <button type="button" class="btn ghost" onclick="document.querySelector('.notif-tab[data-filter=\'tindakan\']').click();toast('Menampilkan notifikasi yang perlu tindakan.')" style="font-size:12px;padding:8px 14px;display:flex;align-items:center;gap:6px;background:#fff;border:1px solid var(--ln);border-radius:8px;font-weight:600;box-shadow:0 1px 2px rgba(0,0,0,0.02);">
                <span>(opt)</span> Filter Notifikasi <span>▾</span>
            </button>
        </div>
    </div>
</div>

{{-- 3 KARTU ATAS (SUMMARY CARDS) PERSIS GAMBAR --}}
<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px;margin-bottom:24px;">
    
    {{-- Kartu 1: Perlu Tindakan Segera --}}
    <div class="card" style="background:#fff;border:1px solid #fde047;border-radius:12px;padding:20px;position:relative;box-shadow:0 1px 3px rgba(0,0,0,0.02)">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px;">
            <div style="display:flex;align-items:center;gap:6px;">
                <span style="width:7px;height:7px;background:#f59e0b;border-radius:50%;display:inline-block;"></span>
                <span style="font-size:10px;font-weight:800;color:#b45309;letter-spacing:0.06em;">PERLU TINDAKAN SEGERA</span>
            </div>
            <div style="text-align:right;">
                <span id="dueSisa" data-sisa="3" style="font-size:11px;font-weight:700;color:#b45309;">Sisa 3 Hari</span>
            </div>
        </div>
        <div style="margin-bottom:16px;">
            <h3 style="font-size:16px;font-weight:700;margin:0 0 4px;color:var(--t);">1 Buku Jatuh Tempo</h3>
            <p style="font-size:12px;color:var(--m);margin:0;">Laskar Pelangi • BUK-8994 - LP</p>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;padding-top:14px;border-top:1px solid #f3f4f6;font-size:12px;">
            <span id="dueBatas" data-due="2026-10-19" style="color:var(--m);font-size:11px;">Batas: 19 Okt 2026</span>
            <button type="button" class="btn" onclick="extendLoan(this)" style="padding:6px 12px;font-size:11px;background:#153223;border-radius:6px;display:flex;align-items:center;gap:6px;font-weight:600;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg> Perpanjang (+7 Hari)
            </button>
        </div>
    </div>

    {{-- Kartu 2: Siap Diambil --}}
    <div class="card" style="background:#fff;border:1px solid #86efac;border-radius:12px;padding:20px;position:relative;box-shadow:0 1px 3px rgba(0,0,0,0.02)">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px;">
            <div>
                <span style="font-size:10px;font-weight:800;color:#15803d;letter-spacing:0.06em;">SIAP DIAMBIL</span>
            </div>
            <div style="text-align:right;">
                <span style="font-size:11px;font-weight:700;color:#15803d;">Sisa 36 Jam</span>
            </div>
        </div>
        <div style="margin-bottom:16px;">
            <h3 style="font-size:16px;font-weight:700;margin:0 0 4px;color:var(--t);">Smart Locker #08 Gate B</h3>
            <div style="display:flex;align-items:center;gap:8px;margin-top:6px;">
                <span style="font-size:11px;color:var(--m);">PIN Akses:</span>
                <span style="background:#dcfce7;color:#166534;font-family:monospace;font-weight:700;padding:2px 8px;border-radius:4px;font-size:12px;">492-918</span>
            </div>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;padding-top:14px;border-top:1px solid #f3f4f6;font-size:12px;">
            <span style="font-size:11px;color:var(--m);">Atomic Habits</span>
            <button type="button" class="btn ghost" onclick="showLockerQR()" style="padding:6px 12px;font-size:11px;background:#fff;border:1px solid var(--ln);border-radius:6px;display:flex;align-items:center;gap:6px;font-weight:600;color:var(--t);">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg> Lihat QR Loker
            </button>
        </div>
    </div>

    {{-- Kartu 3: Status Akun Aktif --}}
    <div class="card" style="background:#fff;border:1px solid var(--ln);border-radius:12px;padding:20px;position:relative;box-shadow:0 1px 3px rgba(0,0,0,0.02)">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:12px;">
            <div>
                <span style="font-size:10px;font-weight:800;color:var(--m);letter-spacing:0.06em;">STATUS AKUN AKTIF</span>
            </div>
            <div style="text-align:right;display:flex;align-items:center;gap:4px;">
                <span style="width:7px;height:7px;background:#22c55e;border-radius:50%;"></span>
                <span style="font-size:11px;font-weight:700;color:#15803d;">Normal</span>
            </div>
        </div>
        <div style="margin-bottom:16px;">
            <h3 style="font-size:16px;font-weight:700;margin:0 0 4px;color:var(--t);">Bebas Sanksi Sirkulasi</h3>
            <p style="font-size:12px;color:var(--m);margin:0;">Tanggungan Denda: <b style="color:var(--ok)">Rp 0</b></p>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;padding-top:14px;border-top:1px solid #f3f4f6;font-size:12px;">
            <span style="color:var(--m);font-size:11px;">Sisa Kuota: 2 dari 3 Buku</span>
            <span style="font-weight:700;color:var(--g);font-size:11px;">Hak Akses Penuh</span>
        </div>
    </div>

</div>

{{-- GRID UTAMA (KIRI: TIMELINE NOTIFIKASI, KANAN: WIDGET PENGATURAN & BANTUAN) --}}
<div style="display:grid;grid-template-columns:1fr 340px;gap:24px;align-items:start;">
    
    {{-- KOLOM KIRI: DAFTAR NOTIFIKASI --}}
    <div>
        {{-- Filter Tabs --}}
        <div style="display:flex;gap:6px;margin-bottom:16px;align-items:center;flex-wrap:wrap;">
            <button type="button" class="btn notif-tab" data-filter="semua" onclick="filterNotif('semua', this)" style="padding:6px 14px;font-size:12px;border-radius:99px;font-weight:600;background:#153223;color:#fff;border:1px solid #153223;">Semua <span style="background:rgba(255,255,255,0.25);padding:1px 6px;border-radius:99px;font-size:10px;margin-left:4px;">4 Baru</span></button>
            <button type="button" class="btn notif-tab" data-filter="tindakan" onclick="filterNotif('tindakan', this)" style="padding:6px 14px;font-size:12px;border-radius:99px;font-weight:500;background:#fff;color:var(--t);border:1px solid var(--ln);">Perlu Tindakan <span style="background:#fee2e2;color:#b91c1c;padding:1px 6px;border-radius:99px;font-size:10px;margin-left:4px;font-weight:700;">2</span></button>
            <button type="button" class="btn notif-tab" data-filter="peminjaman" onclick="filterNotif('peminjaman', this)" style="padding:6px 14px;font-size:12px;border-radius:99px;font-weight:500;background:#fff;color:var(--t);border:1px solid var(--ln);">Peminjaman &amp; Loker</button>
            <button type="button" class="btn notif-tab" data-filter="riwayat" onclick="filterNotif('riwayat', this)" style="padding:6px 14px;font-size:12px;border-radius:99px;font-weight:500;background:#fff;color:var(--t);border:1px solid var(--ln);">Riwayat &amp; Info</button>
        </div>

        {{-- Daftar Item Notifikasi --}}
        <div style="display:grid;gap:16px;">
            
            {{-- Item 1: Peringatan Jatuh Tempo --}}
            <div class="card notif-item" data-category="tindakan" style="background:#fff;padding:20px;border-radius:12px;border:1px solid var(--ln);box-shadow:0 1px 3px rgba(0,0,0,0.02);display:flex;gap:16px;align-items:flex-start;">
                <div style="width:44px;height:44px;border-radius:10px;background:#fef3c7;border:1px solid #fde047;display:grid;place-items:center;flex-shrink:0;color:#b45309;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                </div>
                <div style="flex:1;">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:6px;">
                        <div style="display:flex;align-items:center;gap:8px;">
                            <span style="font-size:12px;font-weight:700;color:#b45309;">Peringatan Jatuh Tempo</span>
                            <span style="font-size:11px;color:var(--m);font-family:monospace;">• BUK-8994 - LP</span>
                        </div>
                        <span style="font-size:11px;color:var(--m);">Kemarin, 16:40 WIB</span>
                    </div>
                    <h4 style="font-size:16px;font-weight:700;margin:0 0 6px;color:var(--t);">Segera Kembalikan atau Perpanjang: Laskar Pelangi</h4>
                    <p style="font-size:13px;color:var(--m);margin:0 0 16px;line-height:1.5;">Buku fisik karya Andrea Hirata memiliki batas akhir pengembalian pada <b id="dueDetail" style="color:var(--t)">19 Oktober 2026 (Sisa 3 Hari)</b>. Denda Rp 1.000/hari berlaku jika melebihi batas waktu.</p>
                    <div style="display:flex;gap:10px;flex-wrap:wrap;">
                        <button type="button" class="btn" onclick="extendLoan(this)" style="padding:7px 16px;font-size:12px;background:#153223;border-radius:8px;font-weight:600;">Perpanjang 7 Hari</button>
                        <button type="button" class="btn ghost" onclick="toast('Petunjuk: masukkan buku ke Drop Box di Gate II, lalu tunjukkan bukti di meja sirkulasi.')" style="padding:7px 16px;font-size:12px;background:#fff;border:1px solid var(--ln);border-radius:8px;color:var(--t);font-weight:600;">Petunjuk Drop Box</button>
                    </div>
                </div>
            </div>

            {{-- Item 2: Smart Locker --}}
            <div class="card notif-item" data-category="tindakan peminjaman" style="background:#fff;padding:20px;border-radius:12px;border:1px solid var(--ln);box-shadow:0 1px 3px rgba(0,0,0,0.02);display:flex;gap:16px;align-items:flex-start;">
                <div style="width:44px;height:44px;border-radius:10px;background:#dcfce7;border:1px solid #86efac;display:grid;place-items:center;flex-shrink:0;color:#15803d;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                </div>
                <div style="flex:1;">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:6px;">
                        <div style="display:flex;align-items:center;gap:8px;">
                            <span style="font-size:12px;font-weight:700;color:#15803d;">Siap Diambil di Smart Locker</span>
                            <span style="font-size:11px;color:var(--m);font-family:monospace;">• LKR-2026-9041</span>
                        </div>
                        <span style="font-size:11px;color:#15803d;font-weight:700;">Sisa 36 Jam</span>
                    </div>
                    <h4 style="font-size:16px;font-weight:700;margin:0 0 6px;color:var(--t);">Paket Buku Siap Diambil di Smart Locker #08</h4>
                    <p style="font-size:13px;color:var(--m);margin:0 0 14px;line-height:1.5;">Reservasi Anda untuk buku <b style="color:var(--t)">Atomic Habits (James Clear)</b> telah dimasukkan ke dalam unit loker otomatis mandiri di <b style="color:var(--t)">Gedung A Lantai 1 (Gate B)</b>. Gunakan PIN atau pindai QR sebelum kedaluwarsa.</p>
                    
                    <div style="display:flex;justify-content:space-between;align-items:center;background:#fcfbf9;padding:12px 16px;border-radius:8px;border:1px solid var(--ln);margin-bottom:14px;flex-wrap:wrap;gap:10px;">
                        <div>
                            <div style="font-size:10px;color:var(--m);font-weight:700;letter-spacing:0.04em;">PIN KOMPARTEMEN:</div>
                            <div style="font-family:monospace;font-size:16px;font-weight:700;color:var(--t)">492-918</div>
                        </div>
                        <div>
                            <div style="font-size:10px;color:var(--m);font-weight:700;letter-spacing:0.04em;">LOKASI:</div>
                            <div style="font-size:13px;font-weight:600;color:var(--t)">Box #08 Gate B Lt. 1</div>
                        </div>
                    </div>

                    <div>
                        <button type="button" class="btn" style="padding:7px 16px;font-size:12px;background:#153223;border-radius:8px;display:flex;align-items:center;gap:6px;font-weight:600;" onclick="toast('QR code loker siap dipindai')">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg> Tampilkan QR Barcode Loker
                        </button>
                    </div>
                </div>
            </div>

            {{-- Item 3: Presensi Gerbang --}}
            <div class="card notif-item" data-category="riwayat" style="background:#fff;padding:20px;border-radius:12px;border:1px solid var(--ln);box-shadow:0 1px 3px rgba(0,0,0,0.02);display:flex;gap:16px;align-items:flex-start;">
                <div style="width:44px;height:44px;border-radius:10px;background:#e0f2fe;border:1px solid #7dd3fc;display:grid;place-items:center;flex-shrink:0;color:#0369a1;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                </div>
                <div style="flex:1;">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:6px;">
                        <div style="display:flex;align-items:center;gap:8px;">
                            <span style="font-size:12px;font-weight:700;color:#0369a1;">Presensi Gerbang Masuk</span>
                        </div>
                        <span style="font-size:11px;color:var(--m);">14 Okt 2026, 14:30 WIB</span>
                    </div>
                    <h4 style="font-size:16px;font-weight:700;margin:0 0 6px;color:var(--t);">Presensi Otomatis Turnstile Berhasil</h4>
                    <p style="font-size:13px;color:var(--m);margin:0 0 12px;line-height:1.5;">Kartu Digital SmartPass Herdman (NIK = 2026-88932) sukses terverifikasi pada Gerbang Turnstile B-02 Gate Utama Lt. 1. Akses Ruang Baca Terbuka dicatat aktif.</p>
                    <div style="font-size:11px;color:var(--m);display:flex;gap:12px;align-items:center;">
                        <span>RFID UID: <code style="font-family:monospace;background:#f3f4f6;padding:2px 6px;border-radius:4px;">RFID-NL9-9941A</code></span>
                        <span style="color:var(--ok);font-weight:700;display:flex;align-items:center;gap:4px;"><span style="width:6px;height:6px;background:var(--ok);border-radius:50%;"></span> Status: Valid</span>
                    </div>
                </div>
            </div>

            {{-- Item 4: Pengembalian Selesai --}}
            <div class="card notif-item" data-category="peminjaman riwayat" style="background:#fff;padding:20px;border-radius:12px;border:1px solid var(--ln);box-shadow:0 1px 3px rgba(0,0,0,0.02);display:flex;gap:16px;align-items:flex-start;">
                <div style="width:44px;height:44px;border-radius:10px;background:#dcfce7;border:1px solid #86efac;display:grid;place-items:center;flex-shrink:0;color:#15803d;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                </div>
                <div style="flex:1;">
                    <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:6px;">
                        <div style="display:flex;align-items:center;gap:8px;">
                            <span style="font-size:12px;font-weight:700;color:#15803d;">Pengembalian Selesai</span>
                        </div>
                        <span style="font-size:11px;color:var(--m);">13 Okt 2026, 09:12 WIB</span>
                    </div>
                    <h4 style="font-size:16px;font-weight:700;margin:0 0 6px;color:var(--t);">Pengembalian Buku Terverifikasi: Filosofi Teras</h4>
                    <p style="font-size:13px;color:var(--m);margin:0 0 12px;line-height:1.5;">Buku yang dikembalikan melalui Drop Box Gate II telah diperiksa oleh staf sirkulasi. Kondisi koleksi: <b style="color:var(--t)">Sangat Baik</b>. Tanggungan denda: <b style="color:var(--ok)">Rp 0</b>. Kuota pinjaman Anda kembali bertambah.</p>
                    <div style="display:flex;justify-content:space-between;align-items:center;font-size:12px;color:var(--m);flex-wrap:wrap;gap:10px;">
                        <span>Pemeriksa: Staf Ratna.</span>
                        <a href="#" onclick="toast('Mengunduh tanda terima pengembalian...');return false;" style="color:var(--g);font-weight:700;display:flex;align-items:center;gap:6px;text-decoration:none;">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg> Unduh Bukti Pengembalian (PDF)
                        </a>
                    </div>
                </div>
            </div>

            <div id="notifEmpty" class="card" style="display:none;background:#fff;padding:32px 20px;border-radius:12px;border:1px dashed var(--ln);text-align:center;color:var(--m);">
                <div style="font-size:28px;margin-bottom:6px;">🔔</div>
                <b style="color:var(--t)">Tidak ada notifikasi pada kategori ini</b>
                <p style="font-size:12px;margin:6px 0 0;">Pilih tab lain untuk melihat pemberitahuan lainnya.</p>
</div>

</div>

<script>
    function filterNotif(category, clicked) {
        var items = document.querySelectorAll('.notif-item');
        var visible = 0;

        items.forEach(function (item) {
            var categories = (item.getAttribute('data-category') || '').split(' ');
            var show = category === 'semua' || categories.indexOf(category) !== -1;
            item.style.display = show ? '' : 'none';
            if (show) {
                visible++;
            }
        });

        var empty = document.getElementById('notifEmpty');
        if (empty) {
            empty.style.display = visible === 0 ? '' : 'none';
        }

        document.querySelectorAll('.notif-tab').forEach(function (tab) {
            var active = tab === clicked;
            tab.style.background = active ? '#153223' : '#fff';
            tab.style.color = active ? '#fff' : 'var(--t)';
            tab.style.borderColor = active ? '#153223' : 'var(--ln)';
            tab.style.fontWeight = active ? '600' : '500';
        });
    }

    function markAllRead(button) {
        document.querySelectorAll('.notif-item').forEach(function (item) {
            item.style.borderColor = 'var(--ln)';
        });

        var badge = document.querySelector('.notif-tab[data-filter="semua"] span');
        if (badge) {
            badge.textContent = '0 Baru';
        }

        if (button) {
            button.querySelector('span').textContent = '(ok)';
        }

        if (typeof toast === 'function') {
            toast('Semua notifikasi ditandai sudah dibaca.');
        }
    }

    function extendLoan(button) {
        var sisa = document.getElementById('dueSisa');
        var batas = document.getElementById('dueBatas');
        var detail = document.getElementById('dueDetail');

        if (!batas || batas.dataset.extended === '1') {
            return;
        }

        var bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        var due = new Date(batas.dataset.due + 'T00:00:00');
        due.setDate(due.getDate() + 7);

        var dueLabel = due.getDate() + ' ' + bulan[due.getMonth()] + ' ' + due.getFullYear();
        var currentSisa = parseInt((sisa && sisa.dataset.sisa) ? sisa.dataset.sisa : '3', 10);
        var newSisa = currentSisa + 7;

        if (sisa) {
            sisa.dataset.sisa = newSisa;
            sisa.textContent = 'Sisa ' + newSisa + ' Hari';
        }

        batas.textContent = 'Batas: ' + dueLabel;
        batas.dataset.extended = '1';

        if (detail) {
            detail.textContent = dueLabel + ' (Sisa ' + newSisa + ' Hari)';
        }

        document.querySelectorAll('button[onclick^="extendLoan"]').forEach(function (btn) {
            btn.textContent = 'Diperpanjang';
            btn.disabled = true;
            btn.style.opacity = '0.6';
            btn.style.cursor = 'default';
        });

        if (typeof toast === 'function') {
            toast('Masa pinjam Laskar Pelangi diperpanjang 7 hari. Jatuh tempo baru: ' + dueLabel + '.');
        }
    }

    function showLockerQR() {
        if (typeof toast === 'function') {
            toast('QR Loker #08 Gate B ditampilkan. Pindai pada pemindai loker.');
        }
    }
</script>
    </div>

    {{-- KOLOM KANAN: WIDGET PENGATURAN NOTIFIKASI & BANTUAN --}}
    <div style="display:grid;gap:20px;">
        
        {{-- Widget 1: Pengaturan Notifikasi --}}
        <div class="card" style="background:#fff;padding:20px;border-radius:12px;border:1px solid var(--ln);box-shadow:0 1px 3px rgba(0,0,0,0.02)">
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
                <span style="font-size:16px;">⚙</span>
                <h3 style="font-size:15px;font-weight:700;margin:0;">Pengaturan Notifikasi</h3>
            </div>
            <p style="font-size:12px;color:var(--m);margin:0 0 18px;line-height:1.5;">Atur kanal pengingat otomatis untuk batas tempo peminjaman dan kode loker.</p>
            
            <div style="display:grid;gap:16px;margin-bottom:20px;">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <div>
                        <div style="font-size:13px;font-weight:600;color:var(--t);display:flex;align-items:center;gap:6px;">
                            <span>💬</span> WhatsApp Alert
                        </div>
                        <div style="font-size:11px;color:var(--m);margin-top:2px;">+62 812-3456-7890</div>
                    </div>
                    <label style="position:relative;display:inline-block;width:40px;height:22px;cursor:pointer;">
                        <input type="checkbox" checked style="opacity:0;width:0;height:0;">
                        <span style="position:absolute;cursor:pointer;top:0;left:0;right:0;bottom:0;background-color:#153223;transition:.2s;border-radius:22px;"></span>
                        <span style="position:absolute;content:'';height:16px;width:16px;left:3px;bottom:3px;background-color:white;transition:.2s;border-radius:50%;transform:translateX(18px);"></span>
                    </label>
                </div>

                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <div>
                        <div style="font-size:13px;font-weight:600;color:var(--t);display:flex;align-items:center;gap:6px;">
                            <span>✉</span> Surel / Email
                        </div>
                        <div style="font-size:11px;color:var(--m);margin-top:2px;">{{ strtolower(str_replace(' ', '', $userName)) }}@gmail.com</div>
                    </div>
                    <label style="position:relative;display:inline-block;width:40px;height:22px;cursor:pointer;">
                        <input type="checkbox" checked style="opacity:0;width:0;height:0;">
                        <span style="position:absolute;cursor:pointer;top:0;left:0;right:0;bottom:0;background-color:#153223;transition:.2s;border-radius:22px;"></span>
                        <span style="position:absolute;content:'';height:16px;width:16px;left:3px;bottom:3px;background-color:white;transition:.2s;border-radius:50%;transform:translateX(18px);"></span>
                    </label>
                </div>
            </div>

            <button type="button" class="btn" style="width:100%;font-size:12px;padding:9px;background:#f3f4f6;color:var(--t);border:1px solid var(--ln);border-radius:8px;font-weight:600;" onclick="alert('Pengaturan notifikasi berhasil disimpan!')">Simpan Perubahan</button>
        </div>

        {{-- Widget 2: Butuh Bantuan Sirkulasi --}}
        <div class="card" style="background:#153223;color:#fff;padding:20px;border-radius:12px;box-shadow:0 4px 12px rgba(21,50,35,0.15)">
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:10px;">
                <span style="font-size:18px;">🛟</span>
                <h3 style="font-size:15px;font-weight:700;margin:0;color:#fff;">Butuh Bantuan Sirkulasi?</h3>
            </div>
            <p style="font-size:12px;color:#cbd5e1;margin:0 0 16px;line-height:1.5;">Mengalami kendala saat buka Smart Locker, presensi gate RFID, atau perpanjangan buku? Hubungi pustakawan bertugas.</p>
            
            <a href="https://wa.me/6281120804459" target="_blank" style="display:flex;justify-content:space-between;align-items:center;background:rgba(255,255,255,0.08);padding:10px 14px;border-radius:8px;border:1px solid rgba(255,255,255,0.12);margin-bottom:14px;color:#fff;text-decoration:none;">
                <div>
                    <div style="font-size:9.5px;color:#94a3b8;font-weight:700;letter-spacing:0.04em;">WHATSAPP HELPDESK</div>
                    <div style="font-size:13px;font-weight:700;font-family:monospace;margin-top:2px;">+62 811-2080-4459</div>
                </div>
                <span style="font-size:14px;color:#94a3b8;">↗</span>
            </a>

            <div style="display:flex;justify-content:space-between;align-items:center;font-size:11px;color:#94a3b8;border-top:1px solid rgba(255,255,255,0.12);padding-top:12px;">
                <span>Jam Operasional Loker:</span>
                <b style="color:#fff;">08:00 - 20:00 WIB</b>
            </div>
        </div>

    </div>

</div>
