<div class="circulation-management-page fines-management-page" style="display:grid;grid-template-columns:1fr 340px;gap:20px;max-width:1450px;margin:0 auto">
    <div class="circulation-management-main" style="min-width:0">
        <!-- Banner Rekonsiliasi Kas -->
        <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:12px 18px;margin-bottom:16px;display:flex;justify-content:space-between;align-items:center;font-size:12px;color:#166534">
            <div style="display:flex;align-items:center;gap:10px">
                <span style="font-size:16px"><x-icon name="circle"/></span>
                <span><b>Rekonsiliasi Kas Daerah Terbuka otomatis hari ini:</b> 18 transaksi QRIS &amp; Tunai terverifikasi. Selisih kas fisik: <b>Rp 0 (Sesuai)</b></span>
            </div>
            <span style="font-weight:700;font-size:11px;background:#dcfce7;padding:4px 10px;border-radius:6px">Terminal 13: T-LOKET-02</span>
        </div>

        <!-- Top Title & Buttons -->
        <div class="circulation-management-heading" style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:16px">
            <div>
                <div style="font-size:10px;color:var(--m);font-weight:700;letter-spacing:.05em;margin-bottom:3px">Dashboard Admin Sirkulasi &rsaquo; Kelola Denda &amp; Pembayaran</div>
                <h2 style="font-size:22px;font-weight:800;color:var(--t);margin:0;display:flex;align-items:center;gap:10px">
                    Kelola Denda &amp; Rekonsiliasi Finansial
                    <span style="font-size:9.5px;background:#e5e7eb;color:var(--t);padding:2px 8px;border-radius:4px;font-weight:600">Modul Kas &amp; Keuangan</span>
                </h2>
                <p style="font-size:11.5px;color:var(--m);margin:4px 0 0">Pusat verifikasi pelunasan denda keterlambatan, ganti rugi buku hilang/rusak, cetak kuitansi resmi, dan integrasi QRIS Kas Daerah secara real-time.</p>
            </div>
            <div style="display:flex;gap:8px">
                <button type="button" onclick="printFinesRecap()" style="background:#fff;border:1px solid var(--ln);color:var(--t);padding:7px 12px;border-radius:8px;font-size:11.5px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px"><x-icon name="printer"/> Cetak Rekap Kas Harian</button>
                <button type="button" onclick="exportFinesCsv()" style="background:#fff;border:1px solid var(--ln);color:var(--t);padding:7px 12px;border-radius:8px;font-size:11.5px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px"><x-icon name="download"/> Export Laporan Finansial</button>
                <button type="button" onclick="openFinesPaymentModal()" style="background:#153223;color:#fff;border:none;padding:7px 14px;border-radius:8px;font-size:11.5px;font-weight:700;cursor:pointer">+ Terima Pembayaran Kasir</button>
            </div>
        </div>

        <!-- Top Stats Grid -->
        <div class="circulation-management-stats" style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:18px">
            <div style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:14px;position:relative">
                <span style="font-size:10px;color:var(--m);font-weight:700;display:block;margin-bottom:6px">TOTAL DENDA HARI INI</span>
                <div style="font-size:22px;font-weight:800;color:var(--t)">Rp 1.450.000</div>
                <span style="font-size:10px;color:#059669;font-weight:600;background:#ecfdf5;padding:2px 6px;border-radius:4px;display:inline-block;margin-top:6px"><x-icon name="trending-up"/> +12% dibanding kemarin</span>
                <span style="position:absolute;right:14px;top:14px;color:#059669"><x-icon name="banknote"/></span>
            </div>

            <div style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:14px;position:relative">
                <span style="font-size:10px;color:var(--m);font-weight:700;display:block;margin-bottom:6px">TAGIHAN TERTUNDA</span>
                <div style="font-size:22px;font-weight:800;color:var(--t)">Rp 365.000</div>
                <span style="font-size:10px;color:#d97706;font-weight:600;background:#fef3c7;padding:2px 6px;border-radius:4px;display:inline-block;margin-top:6px"><x-icon name="triangle-alert"/> 14 anggota terblokir sirkulasinya</span>
                <span style="position:absolute;right:14px;top:14px;color:#f59e0b"><x-icon name="hourglass"/></span>
            </div>

            <div style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:14px;position:relative">
                <span style="font-size:10px;color:var(--m);font-weight:700;display:block;margin-bottom:6px">PEMBAYARAN QRIS / NON-TUNAI</span>
                <div style="font-size:22px;font-weight:800;color:var(--t)">82% <span style="font-size:11px;font-weight:normal;color:var(--m)">transaksi</span></div>
                <span style="font-size:10px;color:#059669;font-weight:600;background:#ecfdf5;padding:2px 6px;border-radius:4px;display:inline-block;margin-top:6px">Rp 1.189.000 masuk kas daerah otomatis</span>
                <span style="position:absolute;right:14px;top:14px;color:#0284c7"><x-icon name="smartphone"/></span>
            </div>

            <div style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:14px;position:relative">
                <span style="font-size:10px;color:var(--m);font-weight:700;display:block;margin-bottom:6px">GANTI BUKU HILANG / RUSAK</span>
                <div style="font-size:22px;font-weight:800;color:var(--t)">3 <span style="font-size:11px;font-weight:normal;color:var(--m)">Kasus</span></div>
                <span style="font-size:10px;color:#dc2626;font-weight:600;background:#fee2e2;padding:2px 6px;border-radius:4px;display:inline-block;margin-top:6px"><x-icon name="zap"/> 2 perlu verifikasi pengadaan</span>
                <span style="position:absolute;right:14px;top:14px;font-size:16px"><x-icon name="library"/></span>
            </div>
        </div>

        <!-- Search & Filters -->
        <div class="circulation-management-toolbar fines-flow-toolbar" style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:12px;margin-bottom:14px;display:flex;gap:10px;align-items:center">
            <div style="flex:1;position:relative">
                <span style="position:absolute;left:12px;top:9px;color:var(--m);font-size:12px"><x-icon name="search"/></span>
                <input id="fines-search" type="search" placeholder="Cari nomor kuitansi (TR-FIN-...), NIA anggota..." oninput="filterFines()" style="width:100%;padding:8px 30px 8px 34px;border:1px solid var(--ln);border-radius:6px;font-size:12px">
                <button type="button" aria-label="Bersihkan pencarian" onclick="clearFinesSearch()" style="position:absolute;right:8px;top:6px;background:#f3f4f6;color:var(--m);font-size:10px;padding:3px 6px;border:0;border-radius:4px;cursor:pointer">ESC</button>
            </div>
            <select id="fines-method-filter" onchange="filterFines()" style="padding:8px 12px;border:1px solid var(--ln);border-radius:6px;font-size:12px;background:#fff">
                <option value="all">Semua Metode Pembayaran</option>
                <option value="tunai">Tunai Kasir</option>
                <option value="qris">QRIS / Non-Tunai</option>
                <option value="pending">Belum Dibayar</option>
            </select>
            <select id="fines-sort" onchange="sortFines()" style="padding:8px 12px;border:1px solid var(--ln);border-radius:6px;font-size:12px;background:#fff">
                <option value="newest">Urutkan Paling Baru</option>
                <option value="amount-desc">Nominal Tertinggi</option>
                <option value="amount-asc">Nominal Terendah</option>
                <option value="name">Nama Anggota A–Z</option>
            </select>
            <button type="button" onclick="toggleFinesAdvancedFilter()" aria-expanded="false" aria-controls="fines-advanced-filter" style="background:#fff;border:1px solid #a855f7;box-shadow:0 0 0 3px rgba(168,85,247,0.15);padding:8px 12px;border-radius:6px;font-size:12px;font-weight:600;cursor:pointer;color:#1e293b;display:inline-flex;align-items:center;gap:6px"><x-icon name="settings"/> Filter Lanjutan</button>
            <button type="button" aria-label="Unduh data tagihan yang terlihat" onclick="exportFinesCsv(true)" style="background:#fff;border:1px solid var(--ln);padding:8px 10px;border-radius:6px;font-size:12px;cursor:pointer"><x-icon name="download"/></button>
        </div>

        <div id="fines-advanced-filter" hidden style="background:#f8fafc;border:1px solid var(--ln);border-radius:10px;padding:11px 12px;margin:-5px 0 14px;display:flex;align-items:end;gap:10px">
            <label style="display:flex;flex-direction:column;gap:5px;font-size:10.5px;font-weight:700;color:var(--m)">Status Tagihan
                <select id="fines-status-filter" onchange="filterFines()" style="padding:7px 10px;border:1px solid var(--ln);border-radius:6px;background:#fff;font-size:11.5px">
                    <option value="all">Semua status</option>
                    <option value="pending">Menunggu pembayaran</option>
                    <option value="paid">Lunas</option>
                    <option value="replacement">Ganti buku</option>
                </select>
            </label>
            <label style="display:flex;flex-direction:column;gap:5px;font-size:10.5px;font-weight:700;color:var(--m)">Nominal minimum
                <input id="fines-minimum-filter" type="number" min="0" placeholder="Rp 0" oninput="filterFines()" style="width:110px;padding:7px 10px;border:1px solid var(--ln);border-radius:6px;background:#fff;font-size:11.5px">
            </label>
            <button type="button" onclick="resetFinesFilters()" style="padding:7px 10px;border:1px solid var(--ln);border-radius:6px;background:#fff;font-size:11px;font-weight:700;cursor:pointer">Reset Filter</button>
        </div>

        <!-- Sub Tabs -->
        <div class="circulation-management-tabs" id="fines-tabs" style="display:flex;gap:8px;margin-bottom:12px;align-items:center">
            <button type="button" class="fines-tab is-active" data-fines-tab="all" onclick="setFinesTab('all', this)">Semua Tagihan (26)</button>
            <button type="button" class="fines-tab" data-fines-tab="pending" onclick="setFinesTab('pending', this)">Menunggu Pembayaran 14</button>
            <button type="button" class="fines-tab" data-fines-tab="paid" onclick="setFinesTab('paid', this)">Lunas Hari Ini 18</button>
            <button type="button" class="fines-tab" data-fines-tab="replacement" onclick="setFinesTab('replacement', this)">Ganti Buku Hilang/Rusak 3</button>
            <button type="button" class="fines-tab" data-fines-tab="verified" onclick="setFinesTab('verified', this)">Selesai / Terverifikasi</button>
        </div>

        <!-- Bulk Bar -->
        <div class="circulation-management-bulkbar" style="background:#153223;color:#fff;padding:8px 14px;border-radius:8px;display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;font-size:12px">
            <div style="display:flex;align-items:center;gap:10px">
                <input id="fines-select-all" type="checkbox" style="accent-color:#059669;width:15px;height:15px" onchange="toggleAllFines(this.checked)">
                <span><b id="fines-selected-label">Pilih tagihan untuk tindakan massal</b></span>
            </div>
            <div style="display:flex;gap:8px">
                <button type="button" onclick="sendSelectedFinesReminder()" style="background:#1f4e2d;color:#fff;border:none;padding:4px 10px;border-radius:6px;font-size:11px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px">Kirim Tagihan WhatsApp</button>
                <button type="button" onclick="printSelectedFinesReceipts()" style="background:#1f4e2d;color:#fff;border:none;padding:4px 10px;border-radius:6px;font-size:11px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px">Cetak Kuitansi Terpilih</button>
                <button type="button" onclick="clearFinesSelection()" style="background:none;border:none;color:#cbd5e1;font-size:11px;cursor:pointer">Batal</button>
            </div>
        </div>

        <!-- Main Table -->
        <div class="circulation-management-table" style="background:#fff;border:1px solid var(--ln);border-radius:10px;overflow:hidden;margin-bottom:12px">
            <table style="width:100%;border-collapse:collapse;text-align:left;font-size:12px">
                <thead>
                    <tr style="background:#f9fafb;border-bottom:1px solid var(--ln);color:var(--m);font-size:10.5px;font-weight:700">
                        <th style="padding:12px;width:30px"><input type="checkbox" aria-label="Pilih semua tagihan yang tampil" onchange="toggleAllFines(this.checked)"></th>
                        <th style="padding:12px">ANGGOTA &amp; IDENTITAS</th>
                        <th style="padding:12px">KASUS &amp; BUKU</th>
                        <th style="padding:12px">RINCIAN TARIF &amp; DENDA</th>
                        <th style="padding:12px">METODE &amp; STATUS</th>
                        <th style="padding:12px;text-align:right">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Row 1 -->
                    <tr class="fines-row" data-name="Ahmad Fauzi" data-nia="INX-2026-04118" data-book="Metodologi" data-amount="4000" data-status="pending" data-method="pending" data-receipt="KR-2026-1025-844" style="border-bottom:1px solid var(--ln)">
                        <td style="padding:12px"><input class="fines-row-check" type="checkbox" onchange="updateFinesSelection()"></td>
                        <td style="padding:12px">
                            <div style="display:flex;align-items:center;gap:10px">
                                <div style="width:28px;height:28px;border-radius:50%;background:#b45309;color:#fff;display:grid;place-items:center;font-size:11px;font-weight:700">AF</div>
                                <div>
                                    <b style="color:var(--t)">Ahmad Fauzi <span style="font-size:9px;background:#e0f2fe;color:#0369a1;padding:1px 6px;border-radius:4px;font-weight:600">Mahasiswa</span></b><br>
                                    <small style="color:var(--m)">NIA : INX-2026-04118</small>
                                </div>
                            </div>
                        </td>
                        <td style="padding:12px">
                            <b style="color:var(--t)">Metodologi</b><br>
                            <small style="color:var(--m)">Barcode: BK-2023-0837</small><br>
                            <small style="color:#dc2626">Telat 4 hari (Tempo 21 Okt 2026)</small>
                        </td>
                        <td style="padding:12px">
                            <b style="color:#dc2626;font-size:13px">Rp 4.000</b><br>
                            <small style="color:var(--m)">4 Hari x Rp 1.000 / hari keterlambatan</small>
                        </td>
                        <td style="padding:12px">
                            <span style="background:#fef3c7;color:#b45309;font-size:10px;font-weight:700;padding:3px 8px;border-radius:12px">Menunggu Pembayaran</span><br>
                            <small style="color:var(--m)">Konfirmasi Kasir Loket-02</small>
                        </td>
                        <td style="padding:12px;text-align:right">
                            <button type="button" aria-label="Lihat tagihan Ahmad Fauzi" onclick="viewFine(this)" style="background:none;border:none;cursor:pointer;font-size:14px;margin-right:4px"><x-icon name="eye"/></button>
                            <button type="button" aria-label="Salin nomor kuitansi Ahmad Fauzi" onclick="copyFineReceipt(this)" style="background:none;border:none;cursor:pointer;font-size:14px;margin-right:4px"><x-icon name="clipboard-list"/></button>
                            <button type="button" aria-label="Terima pembayaran Ahmad Fauzi" onclick="openFinesPaymentModal(this)" style="background:none;border:none;cursor:pointer;font-size:14px"><x-icon name="banknote"/></button>
                        </td>
                    </tr>

                    <!-- Row 2 -->
                    <tr class="fines-row" data-name="Kevin Wijaya" data-nia="MBR-2026-84321" data-book="Sapiens" data-amount="125000" data-status="replacement" data-method="pending" data-receipt="TR-FIN-2026-84321" style="border-bottom:1px solid var(--ln)">
                        <td style="padding:12px"><input class="fines-row-check" type="checkbox" onchange="updateFinesSelection()"></td>
                        <td style="padding:12px">
                            <div style="display:flex;align-items:center;gap:10px">
                                <div style="width:28px;height:28px;border-radius:50%;background:#b45309;color:#fff;display:grid;place-items:center;font-size:11px;font-weight:700">KW</div>
                                <div>
                                    <b style="color:var(--t)">Kevin Wijaya <span style="font-size:9px;background:#e0f2fe;color:#0369a1;padding:1px 6px;border-radius:4px;font-weight:600">Mahasiswa</span></b><br>
                                    <small style="color:var(--m)">NIA : MBR-2026-84321</small>
                                </div>
                            </div>
                        </td>
                        <td style="padding:12px">
                            <b style="color:#dc2626">Buku Hilang</b><br>
                            <small style="color:var(--m)">Sapiens:...<br>ISBN: 978-602-424-416-3</small>
                        </td>
                        <td style="padding:12px">
                            <b style="color:#dc2626;font-size:13px">Rp 125.000</b><br>
                            <small style="color:var(--m)">Nilai Buku + Denda Administrasi Pengadaan</small>
                        </td>
                        <td style="padding:12px">
                            <span style="background:#fee2e2;color:#dc2626;font-size:10px;font-weight:700;padding:3px 8px;border-radius:12px">Menunggu Verifikasi</span><br>
                            <small style="color:var(--m)">Konfirmasi Kasir PUSAT</small>
                        </td>
                        <td style="padding:12px;text-align:right">
                            <button type="button" aria-label="Lihat tagihan Kevin Wijaya" onclick="viewFine(this)" style="background:none;border:none;cursor:pointer;font-size:14px;margin-right:4px"><x-icon name="eye"/></button>
                            <button type="button" aria-label="Salin nomor kuitansi Kevin Wijaya" onclick="copyFineReceipt(this)" style="background:none;border:none;cursor:pointer;font-size:14px;margin-right:4px"><x-icon name="clipboard-list"/></button>
                            <button type="button" aria-label="Verifikasi ganti buku Kevin Wijaya" onclick="verifyFineReplacement(this)" style="background:none;border:none;cursor:pointer;font-size:14px"><x-icon name="check"/></button>
                        </td>
                    </tr>

                    <!-- Row 3 -->
                    <tr class="fines-row" data-name="Siti Rahmawati" data-nia="INX-2026-02911" data-book="Algoritma" data-amount="2000" data-status="paid" data-method="qris" data-receipt="KR-2026-1025-842" style="border-bottom:1px solid var(--ln)">
                        <td style="padding:12px"><input class="fines-row-check" type="checkbox" onchange="updateFinesSelection()"></td>
                        <td style="padding:12px">
                            <div style="display:flex;align-items:center;gap:10px">
                                <div style="width:28px;height:28px;border-radius:50%;background:#166534;color:#fff;display:grid;place-items:center;font-size:11px;font-weight:700">SR</div>
                                <div>
                                    <b style="color:var(--t)">Siti Rahmawati <span style="font-size:9px;background:#dcfce7;color:#166534;padding:1px 6px;border-radius:4px;font-weight:600">Dosen</span></b><br>
                                    <small style="color:var(--m)">NIA : INX-2026-02911</small>
                                </div>
                            </div>
                        </td>
                        <td style="padding:12px">
                            <b style="color:var(--t)">Algoritma &amp;</b><br>
                            <small style="color:var(--m)">Barcode: BK-2024-9912<br>Telat 2 hari (Bayar ke Kasir)</small>
                        </td>
                        <td style="padding:12px">
                            <b style="color:var(--t);font-size:13px">Rp 2.000</b><br>
                            <small style="color:var(--m)">2 Hari x Rp 1.000 / hari</small>
                        </td>
                        <td style="padding:12px">
                            <span style="background:#d1fae5;color:#065f46;font-size:10px;font-weight:700;padding:3px 8px;border-radius:12px">Lunas (QRIS Mandiri)</span><br>
                            <small style="color:var(--m)">Kuitansi: KR-2026-1025-842</small>
                        </td>
                        <td style="padding:12px;text-align:right">
                            <button type="button" aria-label="Lihat kuitansi Siti Rahmawati" onclick="viewFine(this)" style="background:none;border:none;cursor:pointer;font-size:14px;margin-right:4px"><x-icon name="eye"/></button>
                            <button type="button" aria-label="Salin nomor kuitansi Siti Rahmawati" onclick="copyFineReceipt(this)" style="background:none;border:none;cursor:pointer;font-size:14px;margin-right:4px"><x-icon name="clipboard-list"/></button>
                            <button type="button" aria-label="Cetak kuitansi Siti Rahmawati" onclick="printFineReceipt(this)" style="background:none;border:none;cursor:pointer;font-size:14px"><x-icon name="printer"/></button>
                        </td>
                    </tr>

                    <!-- Row 4 -->
                    <tr class="fines-row" data-name="Dimas Arya" data-nia="INX-2026-07734" data-book="Bumi Manusia" data-amount="1000" data-status="verified" data-method="tunai" data-receipt="KR-2026-1025-841" style="border-bottom:1px solid var(--ln)">
                        <td style="padding:12px"><input class="fines-row-check" type="checkbox" onchange="updateFinesSelection()"></td>
                        <td style="padding:12px">
                            <div style="display:flex;align-items:center;gap:10px">
                                <div style="width:28px;height:28px;border-radius:50%;background:#1e3a8a;color:#fff;display:grid;place-items:center;font-size:11px;font-weight:700">DA</div>
                                <div>
                                    <b style="color:var(--t)">Dimas Arya <span style="font-size:9px;background:#f3f4f6;color:#374151;padding:1px 6px;border-radius:4px;font-weight:600">Umum</span></b><br>
                                    <small style="color:var(--m)">NIA : INX-2026-07734</small>
                                </div>
                            </div>
                        </td>
                        <td style="padding:12px">
                            <b style="color:var(--t)">Bumi...</b><br>
                            <small style="color:var(--m)">Barcode: BK-2023-4411<br>Total denda pelunasan (pengembalian)</small>
                        </td>
                        <td style="padding:12px">
                            <b style="color:var(--t);font-size:13px">Rp 1.000</b><br>
                            <small style="color:var(--m)">1 Hari x Rp 1.000</small>
                        </td>
                        <td style="padding:12px">
                            <span style="background:#d1fae5;color:#065f46;font-size:10px;font-weight:700;padding:3px 8px;border-radius:12px">Lunas (Tunai Kasir)</span><br>
                            <small style="color:var(--m)">Kuitansi: KR-2026-1025-841</small>
                        </td>
                        <td style="padding:12px;text-align:right">
                            <button type="button" aria-label="Lihat kuitansi Dimas Arya" onclick="viewFine(this)" style="background:none;border:none;cursor:pointer;font-size:14px;margin-right:4px"><x-icon name="eye"/></button>
                            <button type="button" aria-label="Salin nomor kuitansi Dimas Arya" onclick="copyFineReceipt(this)" style="background:none;border:none;cursor:pointer;font-size:14px;margin-right:4px"><x-icon name="clipboard-list"/></button>
                            <button type="button" aria-label="Cetak kuitansi Dimas Arya" onclick="printFineReceipt(this)" style="background:none;border:none;cursor:pointer;font-size:14px"><x-icon name="printer"/></button>
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- Pagination -->
            <div style="padding:12px 16px;display:flex;justify-content:space-between;align-items:center;background:#f9fafb;font-size:11.5px;color:var(--m)">
                <span>Menampilkan <b>4 dari 26</b> transaksi denda sirkulasi</span>
                <div style="display:flex;gap:4px;align-items:center">
                    <span><x-icon name="chevron-left"/></span>
                    <button style="background:#153223;color:#fff;border:none;width:24px;height:24px;border-radius:4px;font-weight:700">1</button>
                    <button style="background:#fff;border:1px solid var(--ln);width:24px;height:24px;border-radius:4px">2</button>
                    <button style="background:#fff;border:1px solid var(--ln);width:24px;height:24px;border-radius:4px">3</button>
                    <span>...</span>
                    <button style="background:#fff;border:1px solid var(--ln);padding:0 6px;height:24px;border-radius:4px">7</button>
                    <span><x-icon name="chevron-right"/></span>
                </div>
            </div>
        </div>

        <!-- Pedoman Sirkulasi Keuangan -->
        <div style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:14px;font-size:11.5px;color:var(--m)">
            <b style="color:var(--t)"><x-icon name="scale"/> Pedoman Sirkulasi Keuangan (Perda Perpustakaan Daerah No. 14/2024)</b>
            <p style="margin:4px 0 0">Denda regular keterlambatan buku kurikulum adalah Rp 1.000 / hari kerja / eksemplar. Pemustaka dengan denda aktif &gt; Rp 0 otomatis dibekukan hak peminjaman mandirinya hingga kasir/lantai kasir diterbitkan dan status terrekapitulasi ke gerbang/NFC.</p>
        </div>
    </div>

    <!-- Right Sidebar Kuitansi & Kasir -->
    <div class="fines-management-detail" style="display:flex;flex-direction:column;gap:16px">
        <!-- Top Kuitansi Card -->
        <div class="fines-payment-card" style="background:#153223;color:#fff;border-radius:12px;padding:16px;position:relative">
            <div class="fines-payment-card-head"><span class="fines-payment-brand"><img src="{{ asset('foto/logo.jpeg') }}" alt="Logo Inovexa"><b>INOVEXA LIBRARY<br><small>CIRCULATION &amp; FINE PAYMENT</small></b></span><span class="fines-payment-status">TAGIHAN AKTIF</span></div>
            <div class="fines-payment-reference">NO. KUITANSI / PEMBAYARAN</div>
            <div class="fines-payment-number">KR-2026-1025-844</div>
            <div class="fines-payment-person"><span><b>Ahmad Fauzi</b><small>NIA: INX-2026-04118 &bull; Loket Utama 1</small></span><i>AF</i></div>

            <div style="background:rgba(0,0,0,.2);padding:10px;border-radius:8px;font-size:11px;margin-bottom:12px">
                <div style="display:flex;justify-content:space-between;margin-bottom:4px">
                    <span style="color:#cbd5e1">Keterlambatan Pengembalian (4 Hari)</span>
                    <b>Rp 4.000</b>
                </div>
                <div style="display:flex;justify-content:space-between;margin-bottom:4px">
                    <span style="color:#cbd5e1">Ganti Buku Hilang/Rusak (Sirkulasi)</span>
                    <b>Rp 0 (GRATIS)</b>
                </div>
                <div style="display:flex;justify-content:space-between;border-top:1px solid rgba(255,255,255,.15);padding-top:6px;margin-top:6px">
                    <b style="color:#a9cbb7">Total Tagihan Denda</b>
                    <b style="font-size:13px;color:#fff">Rp 4.000</b>
                </div>
            </div>

            <div style="background:#fff;color:#000;padding:8px;border-radius:6px;display:flex;justify-content:space-between;align-items:center">
                <div style="font-size:10px">
                    <b>QRIS KASDA/KAS DAERAH:</b><br>
                    Scan via mobile banking / e-wallet untuk pembayaran instan.
                </div>
                <div class="fines-payment-qr" aria-label="Kode QR pembayaran"><i></i><b>QRIS</b></div>
            </div>
        </div>

        <!-- Tindakan Kasir Loket -->
        <div style="background:#fff;border:1px solid var(--ln);border-radius:12px;padding:16px">
            <h4 style="font-size:13.5px;font-weight:800;color:var(--t);margin:0 0 10px">Tindakan Kasir Loket</h4>
            <div style="display:flex;flex-direction:column;gap:8px">
                <button type="button" onclick="openFinesPaymentModal()" style="background:#153223;color:#fff;border:none;padding:10px;border-radius:8px;font-size:11.5px;font-weight:700;text-align:left;cursor:pointer"><x-icon name="banknote"/> Terima Pembayaran Tunai (Lunas)</button>
                <button type="button" onclick="verifyQrisPayment()" style="background:#f9fafb;border:1px solid var(--ln);color:var(--t);padding:10px;border-radius:8px;font-size:11.5px;font-weight:600;text-align:left;cursor:pointer"><x-icon name="smartphone"/> Cek Status / Verifikasi QRIS</button>
                <button type="button" onclick="printActiveFineReceipt()" style="background:#f9fafb;border:1px solid var(--ln);color:var(--t);padding:10px;border-radius:8px;font-size:11.5px;font-weight:600;text-align:left;cursor:pointer"><x-icon name="printer"/> Cetak Kuitansi &amp; Buka Kunci</button>
                <button type="button" onclick="sendActiveFineReceipt()" style="background:#f9fafb;border:1px solid var(--ln);color:var(--t);padding:10px;border-radius:8px;font-size:11.5px;font-weight:600;text-align:left;cursor:pointer"><x-icon name="message-circle"/> Kirim Tanda Terima via WhatsApp</button>
            </div>
        </div>

        <!-- Rekap Kasir Sesi Ini -->
        <div style="background:#fff;border:1px solid var(--ln);border-radius:12px;padding:16px">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
                <h4 style="font-size:13.5px;font-weight:800;color:var(--t);margin:0">Rekap Kasir Sesi Ini</h4>
                <span style="font-size:10px;background:#f3f4f6;padding:2px 6px;border-radius:4px;font-weight:700">Shift Pagi</span>
            </div>
            <div style="font-size:11.5px;display:flex;flex-direction:column;gap:6px">
                <div style="display:flex;justify-content:space-between;color:var(--m)">
                    <span>Uang Tunai di Laci Loket</span>
                    <b style="color:var(--t)">Rp 361.000</b>
                </div>
                <div style="display:flex;justify-content:space-between;color:var(--m)">
                    <span>Settlement QRIS / BPD</span>
                    <b style="color:var(--t)">Rp 1.189.000</b>
                </div>
                <div style="display:flex;justify-content:space-between;border-top:1px solid var(--ln);padding-top:8px;margin-top:4px">
                    <b style="color:var(--t)">Total Kas Terkumpul</b>
                    <b style="color:#059669;font-size:13px">Rp 1.450.000</b>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="super-modal-overlay" id="fines-payment-modal" role="dialog" aria-modal="true" aria-labelledby="fines-payment-title" onclick="if(event.target === this) closeModal('fines-payment-modal')">
    <div class="super-modal-content">
        <div class="super-modal-header">
            <div>
                <h3 class="super-modal-title" id="fines-payment-title">Terima Pembayaran Tagihan</h3>
                <p class="super-modal-sub" id="fines-payment-subtitle">Konfirmasi pembayaran di loket kasir.</p>
            </div>
            <button type="button" class="super-modal-close" aria-label="Tutup" onclick="closeModal('fines-payment-modal')">&times;</button>
        </div>
        <form onsubmit="submitFinePayment(event)">
            <div class="modal-form-grid">
                <div class="modal-field modal-form-full">
                    <label>Anggota &amp; Nomor Kuitansi</label>
                    <input id="fines-payment-member" class="modal-input" type="text" readonly>
                </div>
                <div class="modal-field">
                    <label>Nominal Pembayaran</label>
                    <input id="fines-payment-amount" class="modal-input" type="text" readonly>
                </div>
                <div class="modal-field">
                    <label>Metode Pembayaran</label>
                    <select id="fines-payment-method" class="modal-select">
                        <option value="Tunai Kasir">Tunai Kasir</option>
                        <option value="QRIS">QRIS</option>
                        <option value="Transfer Bank">Transfer Bank</option>
                    </select>
                </div>
                <div class="modal-field modal-form-full">
                    <label>Catatan Kasir (opsional)</label>
                    <input id="fines-payment-note" class="modal-input" type="text" maxlength="150" placeholder="Contoh: pembayaran diterima di Loket 02">
                </div>
            </div>
            <div class="super-modal-footer">
                <button type="button" class="btn-member-outline" onclick="closeModal('fines-payment-modal')">Batal</button>
                <button type="submit" class="btn-member-primary"><x-icon name="check"/> Tandai Lunas &amp; Cetak</button>
            </div>
        </form>
    </div>
</div>

<script>
    let activeFinesTab = 'all';
    let activeFine = { name: 'Ahmad Fauzi', nia: 'INX-2026-04118', book: 'Metodologi', amount: 4000, receipt: 'KR-2026-1025-844', status: 'pending', method: 'pending' };

    function rupiah(value) {
        return 'Rp ' + Number(value || 0).toLocaleString('id-ID');
    }

    function getFineRow(button) {
        return button && button.closest ? button.closest('.fines-row') : null;
    }

    function fineFromRow(row) {
        if (!row) return activeFine;
        return {
            name: row.dataset.name,
            nia: row.dataset.nia,
            book: row.dataset.book,
            amount: Number(row.dataset.amount),
            receipt: row.dataset.receipt,
            status: row.dataset.status,
            method: row.dataset.method,
        };
    }

    function setActiveFine(fine) {
        activeFine = fine;
        document.querySelector('.fines-payment-number').textContent = fine.receipt;
        document.querySelector('.fines-payment-person b').textContent = fine.name;
        document.querySelector('.fines-payment-person small').textContent = 'NIA: ' + fine.nia + ' • Loket Utama 1';
        document.querySelector('.fines-payment-person i').textContent = fine.name.split(' ').map(word => word[0]).slice(0, 2).join('').toUpperCase();
        document.querySelector('.fines-payment-card [style*="font-size:13px;color:#fff"]').textContent = rupiah(fine.amount);
    }

    function viewFine(button) {
        const fine = fineFromRow(getFineRow(button));
        setActiveFine(fine);
        toast('Detail tagihan ' + fine.name + ' ditampilkan pada panel kasir.');
        document.querySelector('.fines-management-detail').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function openFinesPaymentModal(button) {
        const fine = fineFromRow(getFineRow(button));
        setActiveFine(fine);
        document.getElementById('fines-payment-member').value = fine.name + ' • ' + fine.receipt;
        document.getElementById('fines-payment-amount').value = rupiah(fine.amount);
        document.getElementById('fines-payment-note').value = '';
        openModal('fines-payment-modal');
    }

    function submitFinePayment(event) {
        event.preventDefault();
        const method = document.getElementById('fines-payment-method').value;
        const row = [...document.querySelectorAll('.fines-row')].find(item => item.dataset.receipt === activeFine.receipt);
        if (row) {
            row.dataset.status = 'paid';
            row.dataset.method = method === 'QRIS' ? 'qris' : 'tunai';
            const status = row.querySelector('td:nth-child(5) span');
            const note = row.querySelector('td:nth-child(5) small');
            status.textContent = 'Lunas (' + method + ')';
            status.style.background = '#d1fae5';
            status.style.color = '#065f46';
            note.textContent = 'Pembayaran kasir dikonfirmasi';
        }
        activeFine.status = 'paid';
        activeFine.method = method === 'QRIS' ? 'qris' : 'tunai';
        closeModal('fines-payment-modal');
        filterFines();
        toast('Pembayaran ' + activeFine.name + ' berhasil dilunasi via ' + method + '.');
        printActiveFineReceipt();
    }

    function toggleFinesAdvancedFilter() {
        const panel = document.getElementById('fines-advanced-filter');
        const button = document.querySelector('[aria-controls="fines-advanced-filter"]');
        panel.hidden = !panel.hidden;
        button.setAttribute('aria-expanded', String(!panel.hidden));
    }

    function resetFinesFilters() {
        document.getElementById('fines-search').value = '';
        document.getElementById('fines-method-filter').value = 'all';
        document.getElementById('fines-status-filter').value = 'all';
        document.getElementById('fines-minimum-filter').value = '';
        document.getElementById('fines-sort').value = 'newest';
        activeFinesTab = 'all';
        const allButton = document.querySelector('.fines-tab[data-fines-tab="all"]');
        if (allButton) setFinesTab('all', allButton);
        filterFines();
    }

    function clearFinesSearch() {
        document.getElementById('fines-search').value = '';
        filterFines();
    }

    function setFinesTab(tab, button) {
        activeFinesTab = tab;
        document.querySelectorAll('.fines-tab').forEach(item => {
            const active = item === button;
            item.classList.toggle('is-active', active);
            item.style.background = active ? '#153223' : '#f3f4f6';
            item.style.color = active ? '#fff' : '#64748b';
            item.style.fontWeight = active ? '700' : '600';
        });
        filterFines();
    }

    function filterFines() {
        const query = document.getElementById('fines-search').value.trim().toLowerCase();
        const method = document.getElementById('fines-method-filter').value;
        const advancedStatus = document.getElementById('fines-status-filter').value;
        const minimum = Number(document.getElementById('fines-minimum-filter').value || 0);
        document.querySelectorAll('.fines-row').forEach(row => {
            const text = (row.dataset.name + ' ' + row.dataset.nia + ' ' + row.dataset.book + ' ' + row.dataset.receipt).toLowerCase();
            const status = row.dataset.status;
            const statusMatch = activeFinesTab === 'all' || (activeFinesTab === 'verified' ? ['paid', 'verified'].includes(status) : status === activeFinesTab);
            const advancedMatch = advancedStatus === 'all' || status === advancedStatus;
            const methodMatch = method === 'all' || row.dataset.method === method;
            row.hidden = !(text.includes(query) && statusMatch && advancedMatch && methodMatch && Number(row.dataset.amount) >= minimum);
        });
        updateFinesSelection();
    }

    function sortFines() {
        const sort = document.getElementById('fines-sort').value;
        const body = document.querySelector('.fines-management-table tbody');
        const rows = [...body.querySelectorAll('.fines-row')];
        rows.sort((a, b) => {
            if (sort === 'amount-desc') return Number(b.dataset.amount) - Number(a.dataset.amount);
            if (sort === 'amount-asc') return Number(a.dataset.amount) - Number(b.dataset.amount);
            if (sort === 'name') return a.dataset.name.localeCompare(b.dataset.name, 'id');
            return 0;
        });
        rows.forEach(row => body.appendChild(row));
    }

    function visibleFineChecks() {
        return [...document.querySelectorAll('.fines-row:not([hidden]) .fines-row-check')];
    }

    function toggleAllFines(checked) {
        visibleFineChecks().forEach(check => { check.checked = checked; });
        updateFinesSelection();
    }

    function updateFinesSelection() {
        const all = [...document.querySelectorAll('.fines-row-check')];
        const selected = all.filter(check => check.checked);
        document.getElementById('fines-selected-label').textContent = selected.length ? selected.length + ' Tagihan Dipilih' : 'Pilih tagihan untuk tindakan massal';
        const selectAll = document.getElementById('fines-select-all');
        const visible = visibleFineChecks();
        selectAll.checked = visible.length > 0 && visible.every(check => check.checked);
        const tableSelectAll = document.querySelector('.fines-management-table thead input[type="checkbox"]');
        if (tableSelectAll) tableSelectAll.checked = selectAll.checked;
    }

    function clearFinesSelection() {
        document.querySelectorAll('.fines-row-check').forEach(check => { check.checked = false; });
        updateFinesSelection();
        toast('Pilihan tagihan dibatalkan.');
    }

    function selectedFineRows() {
        return [...document.querySelectorAll('.fines-row')].filter(row => row.querySelector('.fines-row-check').checked);
    }

    function sendSelectedFinesReminder() {
        const rows = selectedFineRows();
        toast(rows.length ? 'Pengingat WhatsApp disiapkan untuk ' + rows.length + ' tagihan.' : 'Pilih minimal satu tagihan terlebih dahulu.');
    }

    function printSelectedFinesReceipts() {
        const rows = selectedFineRows();
        if (!rows.length) { toast('Pilih minimal satu tagihan terlebih dahulu.'); return; }
        const receipts = rows.map(row => fineFromRow(row).receipt).join(', ');
        const receiptWindow = window.open('', '_blank', 'width=720,height=620');
        if (!receiptWindow) { toast('Izinkan pop-up browser untuk mencetak kuitansi.'); return; }
        receiptWindow.document.write('<title>Kuitansi Terpilih</title><h1>Inovexa Library — Kuitansi Tagihan</h1><p>' + receipts + '</p><p>Total kuitansi: ' + rows.length + '</p>');
        receiptWindow.document.close();
        receiptWindow.print();
    }

    function buildCsv(rows) {
        const escape = value => '"' + String(value).replaceAll('"', '""') + '"';
        return '﻿' + [['Kuitansi', 'Anggota', 'NIA', 'Buku', 'Nominal', 'Status', 'Metode']].concat(rows.map(row => {
            const fine = fineFromRow(row);
            return [fine.receipt, fine.name, fine.nia, fine.book, fine.amount, fine.status, fine.method];
        })).map(row => row.map(escape).join(',')).join('\n');
    }

    function exportFinesCsv(visibleOnly = false) {
        const rows = [...document.querySelectorAll('.fines-row')].filter(row => !visibleOnly || !row.hidden);
        const blob = new Blob([buildCsv(rows)], { type: 'text/csv;charset=utf-8' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'laporan-finansial-inovexa-' + new Date().toISOString().slice(0, 10) + '.csv';
        link.click();
        URL.revokeObjectURL(link.href);
        toast('Laporan finansial CSV berhasil diunduh.');
    }

    function printFinesRecap() {
        const printWindow = window.open('', '_blank', 'width=760,height=650');
        if (!printWindow) { toast('Izinkan pop-up browser untuk mencetak rekap.'); return; }
        printWindow.document.write('<title>Rekap Kas Harian</title><h1>Inovexa Library — Rekap Kas Harian</h1><p>Shift Pagi</p><ul><li>Uang tunai: Rp 361.000</li><li>Settlement QRIS: Rp 1.189.000</li><li><b>Total kas: Rp 1.450.000</b></li></ul>');
        printWindow.document.close();
        printWindow.print();
    }

    function copyFineReceipt(button) {
        const receipt = fineFromRow(getFineRow(button)).receipt;
        navigator.clipboard?.writeText(receipt);
        toast('Nomor kuitansi ' + receipt + ' disalin.');
    }

    function printFineReceipt(button) {
        setActiveFine(fineFromRow(getFineRow(button)));
        printActiveFineReceipt();
    }

    function printActiveFineReceipt() {
        const printWindow = window.open('', '_blank', 'width=620,height=620');
        if (!printWindow) { toast('Izinkan pop-up browser untuk mencetak kuitansi.'); return; }
        printWindow.document.write('<title>Kuitansi ' + activeFine.receipt + '</title><h1>Inovexa Library</h1><h2>Kuitansi Pembayaran</h2><p><b>' + activeFine.receipt + '</b></p><p>Anggota: ' + activeFine.name + '<br>NIA: ' + activeFine.nia + '<br>Tagihan: ' + activeFine.book + '<br>Total: ' + rupiah(activeFine.amount) + '</p>');
        printWindow.document.close();
        printWindow.print();
    }

    function verifyQrisPayment() {
        toast('Status QRIS ' + activeFine.receipt + ' telah diverifikasi: menunggu settlement bank.');
    }

    function verifyFineReplacement(button) {
        const fine = fineFromRow(getFineRow(button));
        const row = getFineRow(button);
        row.dataset.status = 'verified';
        row.querySelector('td:nth-child(5) span').textContent = 'Penggantian Terverifikasi';
        row.querySelector('td:nth-child(5) span').style.background = '#d1fae5';
        row.querySelector('td:nth-child(5) span').style.color = '#065f46';
        filterFines();
        toast('Penggantian buku ' + fine.name + ' berhasil diverifikasi.');
    }

    function sendActiveFineReceipt() {
        toast('Tanda terima ' + activeFine.receipt + ' disiapkan untuk WhatsApp ' + activeFine.name + '.');
    }
</script>
