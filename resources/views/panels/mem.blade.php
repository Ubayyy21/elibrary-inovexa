@php
    $r = session('user')['role'] ?? 'member';
@endphp

@if($r === 'super')
{{--
    ========================================================================
    SUPER ADMIN: KELOLA DATA ANGGOTA & TATA KELOLA DIREKTORI (REAL DB)
    ========================================================================
--}}
@php
    $mMgmt = $memberManagement ?? [];
    $superMembers = $mMgmt['rows'] ?? [];
    $mPaginator = $mMgmt['paginator'] ?? null;
    $mStats = $mMgmt['stats'] ?? [
        'total' => count($superMembers),
        'active' => count($superMembers),
        'verified' => count($superMembers),
        'pending_verify' => 0,
        'suspended' => 0,
        'dosen_peneliti' => 0,
        'reguler' => count($superMembers),
    ];
    $mFilters = $mMgmt['filters'] ?? ['q' => '', 'category' => 'all', 'status' => 'all', 'sort' => 'latest', 'per_page' => 5];
    $firstMember = $superMembers[0] ?? null;
    $recentAudits = array_slice($lib->auditLogs ?? [], 0, 3);
@endphp

<div class="super-member-page">

    {{-- Breadcrumb Persis Figma --}}
    <div class="super-member-breadcrumb">
        <a href="{{ route('dashboard', 'ov') }}" class="super-member-bread-link">Dashboard Super Admin</a>
        <span class="super-member-bread-sep"><x-icon name="chevron-right"/></span>
        <span class="super-member-bread-current">Kelola Data Anggota</span>
    </div>

    {{-- Page Header --}}
    <div class="super-member-header">
        <div class="super-member-header-left">
            <div class="super-member-title-row">
                <h1 class="super-member-title">Kelola Data Anggota &amp; Tata Kelola Direktori</h1>
                <span class="badge-root-tag">SUPER ADMIN LEVEL 0 : ROOT</span>
            </div>
            <p class="super-member-desc">
                Pusat tata kelola direktori anggota terpusat, pengawasan siklus hidup kartu digital, penegakan privasi data (UU PDP No. 27/2022), dan verifikasi kepatuhan status keanggotaan seluruh cabang perpustakaan.
            </p>
        </div>
        <div class="super-member-header-actions">
            <button type="button" class="btn-member-outline" onclick="exportSuperMembersCsv()">
                <x-icon name="download" size="13"/>
                <span>Ekspor Basis Data (.CSV / XLSX)</span>
            </button>
            <button type="button" class="btn-member-outline" onclick="openModal('modal-audit-pdp')">
                <x-icon name="shield-check" size="13"/>
                <span>Audit Kepatuhan PDP</span>
            </button>
            <button type="button" class="btn-member-primary" onclick="openModal('modal-register-master-member')">
                <x-icon name="plus" size="14"/>
                <span>Daftarkan Anggota Baru (Master)</span>
            </button>
        </div>
    </div>

    {{-- Top Stats 4-Grid (Real DB Stats) --}}
    <div class="super-member-stats-grid">
        <div class="super-member-stat-card">
            <div class="super-member-stat-top">
                <span class="super-member-stat-label">Total Anggota Terdaftar</span>
                <div class="super-member-stat-icon">
                    <x-icon name="users" size="16"/>
                </div>
            </div>
            <div class="super-member-stat-val-row">
                <span class="super-member-stat-val">{{ number_format($mStats['total'], 0, ',', '.') }}</span>
                <span class="super-member-stat-subbadge">Basis Data Aktif</span>
            </div>
            <div class="super-member-stat-breakdown">
                <span>{{ $mStats['reguler'] }} Reguler / Mhs</span>
                <span>&bull;</span>
                <span>{{ $mStats['dosen_peneliti'] }} Dosen / Peneliti</span>
            </div>
        </div>

        <div class="super-member-stat-card">
            <div class="super-member-stat-top">
                <span class="super-member-stat-label">Status Direktori Aktif</span>
                <div class="super-member-stat-icon" style="background:#dcfce7;color:#15803d">
                    <x-icon name="circle-check" size="16"/>
                </div>
            </div>
            <div class="super-member-stat-val-row">
                <span class="super-member-stat-val">{{ number_format($mStats['active'], 0, ',', '.') }}</span>
                <span class="super-member-stat-unit">{{ $mStats['total'] > 0 ? round(($mStats['active'] / $mStats['total']) * 100, 1) : 100 }}% Aktif</span>
            </div>
            <div class="super-member-stat-breakdown">
                <span class="stat-tag-orange">{{ $mStats['pending_verify'] }} Menunggu KTM</span>
                <span>&bull;</span>
                <span class="stat-tag-red"><span class="stat-dot-red"></span> {{ $mStats['suspended'] }} Nonaktif / Freeze</span>
            </div>
        </div>

        <div class="super-member-stat-card">
            <div class="super-member-stat-top">
                <span class="super-member-stat-label">Utilisasi Kartu Digital NFC</span>
                <div class="super-member-stat-icon">
                    <x-icon name="credit-card" size="16"/>
                </div>
            </div>
            <div class="super-member-stat-val-row">
                <span class="super-member-stat-val">{{ number_format($mStats['verified'], 0, ',', '.') }}</span>
                <span class="super-member-stat-unit">Smart Card Aktif</span>
            </div>
            <div class="super-member-stat-breakdown">
                <span>Terintegrasi Portal Anggota</span>
                <span>&bull;</span>
                <span>0 Anomali</span>
            </div>
        </div>

        <div class="super-member-stat-card">
            <div class="super-member-stat-top">
                <span class="super-member-stat-label">Kepatuhan UU PDP (Privasi)</span>
                <div class="super-member-stat-icon">
                    <x-icon name="lock" size="16"/>
                </div>
            </div>
            <div class="super-member-stat-val-row">
                <span class="super-member-stat-val" style="font-size:20px">AES-256</span>
                <span class="super-member-stat-unit">100% Terproteksi</span>
            </div>
            <div class="super-member-stat-breakdown">
                <span>NIK &amp; Kontak Masked</span>
                <span>&bull;</span>
                <span style="color:#059669;font-weight:600">Audit Trail Aktif</span>
            </div>
        </div>
    </div>

    {{-- Main Two-Column Layout --}}
    <div class="super-member-body">

        {{-- Kolom Kiri: Tabel & Kontrol Anggota --}}
        <div class="super-member-main-col">

            @if($errors->any())
                <div style="background:#fee2e2;color:#b91c1c;border:1px solid #fecaca;padding:10px 14px;border-radius:8px;font-size:12px;margin-bottom:12px;display:flex;align-items:center;gap:8px">
                    <x-icon name="triangle-alert" size="14"/>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            {{-- Filter & Search Toolbar (Server-Side DB Query) --}}
            <form method="GET" action="{{ route('dashboard', 'mem') }}" class="super-member-toolbar">
                <input type="hidden" name="per_page" value="{{ $mFilters['per_page'] }}">
                <div class="super-member-search-box">
                    <span class="super-member-search-icon"><x-icon name="search"/></span>
                    <input type="text" name="q" id="member-search-input" value="{{ $mFilters['q'] }}" class="super-member-search-input" placeholder="Cari berdasarkan NIK, NIA, nama lengkap, telepon, atau email...">
                </div>
                <select name="category" id="member-category-filter" class="super-member-select" onchange="this.form.submit()">
                    <option value="all" {{ $mFilters['category'] === 'all' ? 'selected' : '' }}>Kategori: Semua</option>
                    <option value="dosen" {{ $mFilters['category'] === 'dosen' ? 'selected' : '' }}>Dosen / Peneliti</option>
                    <option value="mahasiswa" {{ $mFilters['category'] === 'mahasiswa' ? 'selected' : '' }}>Mahasiswa Kampus</option>
                    <option value="umum" {{ $mFilters['category'] === 'umum' ? 'selected' : '' }}>Masyarakat Umum</option>
                    <option value="peneliti" {{ $mFilters['category'] === 'peneliti' ? 'selected' : '' }}>Peneliti Tamu</option>
                </select>
                <select name="status" id="member-status-filter" class="super-member-select" onchange="this.form.submit()">
                    <option value="all" {{ $mFilters['status'] === 'all' ? 'selected' : '' }}>Status: Semua</option>
                    <option value="active" {{ $mFilters['status'] === 'active' ? 'selected' : '' }}>Aktif Terverifikasi</option>
                    <option value="verify" {{ $mFilters['status'] === 'verify' ? 'selected' : '' }}>Perlu Validasi KTM</option>
                    <option value="freeze" {{ $mFilters['status'] === 'freeze' ? 'selected' : '' }}>Nonaktif / Freeze</option>
                </select>
                <button type="submit" class="btn-member-outline" style="padding:7px 14px">Cari</button>
                @if($mFilters['q'] !== '' || $mFilters['category'] !== 'all' || $mFilters['status'] !== 'all')
                    <a href="{{ route('dashboard', 'mem') }}" class="btn-member-outline" style="text-decoration:none;padding:7px 12px">Reset</a>
                @endif
            </form>

            {{-- Batch Action Bar --}}
            <form method="POST" action="{{ route('super.member.bulk') }}" id="bulk-members-form" class="super-member-bulkbar">
                @csrf
                <input type="hidden" name="action" id="bulk-members-action" value="">
                <div id="bulk-members-inputs"></div>
                <div class="super-member-bulk-left">
                    <input type="checkbox" id="check-all-members" style="width:15px;height:15px;accent-color:#0f172a" onchange="toggleSelectAllSuperMembers(this)">
                    <span id="bulk-members-count">Pilih Semua di Halaman</span>
                </div>
                <div class="super-member-bulk-actions">
                    <button type="button" class="btn-member-bulk" onclick="submitBulkMembers('activate')">
                        <span><x-icon name="circle-check"/></span> Aktifkan Terpilih
                    </button>
                    <button type="button" class="btn-member-bulk-danger" onclick="submitBulkMembers('suspend')">
                        <span><x-icon name="snowflake"/></span> Bekukan Sementara
                    </button>
                    <button type="button" class="btn-member-bulk" onclick="submitBulkMembers('bypass_quota')">
                        <span><x-icon name="zap"/></span> Bypass Limit Kuota
                    </button>
                </div>
            </form>

            {{-- Tabel Direktori Anggota --}}
            <div class="super-member-table-card">
                <table class="super-member-table" id="super-members-table">
                    <thead>
                        <tr>
                            <th style="width: 30%">ANGGOTA &amp; IDENTITAS</th>
                            <th style="width: 23%">KATEGORI &amp; KUOTA</th>
                            <th style="width: 21%">STATUS KEPATUHAN</th>
                            <th style="width: 26%">SESI &amp; AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($superMembers as $idx => $m)
                        @php
                            $targetId = $m['db_id'] ?? $m['nia'];
                            $memberJson = json_encode([
                                'db_id' => $m['db_id'] ?? '',
                                'name' => $m['name'],
                                'nia' => $m['nia'],
                                'nik_raw' => $m['nik_raw'] ?? '',
                                'nik_masked' => $m['nik_masked'],
                                'email' => $m['email'],
                                'phone' => $m['phone'] === '-' ? '' : $m['phone'],
                                'address' => $m['address'] ?? '',
                                'category' => $m['category_filter'],
                                'category_title' => $m['category_title'],
                                'borrow_quota' => $m['borrow_quota'] ?? 3,
                                'limit_books' => $m['limit_books'],
                                'repo_access' => $m['repo_access'],
                                'dispensation' => $m['dispensation'],
                                'status' => $m['on'] ? 'active' : 'suspended',
                                'status_label' => $m['status_label'],
                                'valid_until' => $m['valid_until'],
                                'valid_until_raw' => $m['valid_until_raw'] ?? '',
                                'reg_date' => $m['reg_date'] ?? '',
                                'active_loans_count' => $m['active_loans_count'] ?? 0,
                                'target_id' => $targetId,
                            ], JSON_HEX_APOS | JSON_HEX_QUOT);
                        @endphp
                        <tr class="super-member-row {{ $idx === 0 ? 'selected-row' : '' }}"
                            onclick='inspectSuperMemberObj({!! $memberJson !!})'>
                            {{-- Kolom 1: Anggota & Identitas --}}
                            <td>
                                <div class="col-member-identity">
                                    <input type="checkbox" class="super-member-checkbox" value="{{ $m['db_id'] ?? '' }}" onclick="event.stopPropagation(); updateSuperMemberCount();">
                                    <div class="member-avatar-circle {{ $m['avatar_class'] }}">
                                        <span>{{ $m['avatar'] }}</span>
                                    </div>
                                    <div class="member-name-block">
                                        <span class="member-name-text">{{ $m['name'] }}</span>
                                        <span class="member-code-sub">NIA: {{ $m['nia'] }}</span>
                                        <span class="member-code-sub">{{ $m['email'] }}</span>
                                    </div>
                                </div>
                            </td>

                            {{-- Kolom 2: Kategori & Kuota --}}
                            <td>
                                <div class="member-cat-title">
                                    <span>{{ $m['category_title'] }}</span>
                                    @if(!empty($m['category_verified']))
                                        <x-icon name="check" size="12" style="color:#059669"/>
                                    @endif
                                </div>
                                <div class="member-quota-sub {{ !empty($m['quota_warn']) ? 'member-quota-warn' : '' }}">{{ $m['quota_desc'] }}</div>
                                <div class="member-repo-note">{{ $m['repo_desc'] }}</div>
                            </td>

                            {{-- Kolom 3: Status Kepatuhan --}}
                            <td>
                                @if($m['status_type'] === 'active_verified' || $m['status_type'] === 'active')
                                    <span class="compliance-pill compliance-pill-green">
                                        <span style="width:6px;height:6px;border-radius:50%;background:#15803d;display:inline-block"></span>
                                        <span>{{ $m['status_label'] }}</span>
                                    </span>
                                @elseif($m['status_type'] === 'verify')
                                    <span class="compliance-pill compliance-pill-amber">
                                        <x-icon name="triangle-alert" size="12"/>
                                        <span>{{ $m['status_label'] }}</span>
                                    </span>
                                @else
                                    <span class="compliance-pill compliance-pill-red">
                                        <x-icon name="ban" size="12"/>
                                        <span>{{ $m['status_label'] }}</span>
                                    </span>
                                @endif
                                <div class="compliance-sub">{{ $m['status_sub'] }}</div>
                            </td>

                            {{-- Kolom 4: Sesi Terakhir & Aksi --}}
                            <td>
                                <div class="session-time">{{ $m['last_session'] }}</div>
                                <div class="session-location" style="margin-bottom:6px">NIK: {{ $m['nik_masked'] }}</div>
                                <div style="display:flex;gap:4px;justify-content:flex-start;align-items:center;flex-wrap:wrap" onclick="event.stopPropagation()">
                                    <button type="button" class="btn-member-bulk" style="padding:3px 6px;font-size:10px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:4px;cursor:pointer;display:inline-flex;align-items:center;gap:3px" onclick='openSuperDetailModal({!! $memberJson !!})' title="Lihat Detail Anggota">
                                        <x-icon name="eye" size="11"/>
                                    </button>
                                    <button type="button" class="btn-member-bulk" style="padding:3px 6px;font-size:10px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:4px;cursor:pointer;display:inline-flex;align-items:center;gap:3px" onclick='openSuperEditModal({!! $memberJson !!})' title="Edit Data Anggota">
                                        <x-icon name="pencil" size="11"/>
                                    </button>
                                    <form action="{{ route('super.member.toggle', $targetId) }}" method="POST" style="display:inline;margin:0">
                                        @csrf
                                        <button type="submit" class="btn-member-bulk" style="padding:3px 6px;font-size:10px;background:{{ $m['on'] ? '#fef3c7' : '#dcfce7' }};color:{{ $m['on'] ? '#92400e' : '#166534' }};border:1px solid {{ $m['on'] ? '#fde68a' : '#86efac' }};border-radius:4px;cursor:pointer;display:inline-flex;align-items:center;gap:3px" title="{{ $m['on'] ? 'Nonaktifkan / Suspend Akun' : 'Aktifkan Akun' }}">
                                            <x-icon name="{{ $m['on'] ? 'lock' : 'check' }}" size="11"/>
                                        </button>
                                    </form>
                                    @if($m['status_type'] === 'verify')
                                    <form action="{{ route('super.member.verify', $targetId) }}" method="POST" style="display:inline;margin:0">
                                        @csrf
                                        <button type="submit" class="btn-member-bulk" style="padding:3px 6px;font-size:10px;background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;border-radius:4px;cursor:pointer;display:inline-flex;align-items:center;gap:3px" title="Verifikasi KTM Sekarang">
                                            <x-icon name="shield-check" size="11"/>
                                        </button>
                                    </form>
                                    @endif
                                    <button type="button" class="btn-member-bulk" style="padding:3px 6px;font-size:10px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:4px;cursor:pointer;display:inline-flex;align-items:center;gap:3px" onclick="openQuotaModalFor('{{ addslashes($m['nia']) }}', '{{ addslashes($m['limit_books']) }}', '{{ addslashes($m['repo_access']) }}', '{{ addslashes($m['dispensation']) }}')" title="Ubah Kuota">
                                        <x-icon name="sliders" size="11"/>
                                    </button>
                                    <form action="{{ route('super.member.delete', $targetId) }}" method="POST" style="display:inline;margin:0" onsubmit="return confirm('Hapus data anggota {{ addslashes($m['name']) }} ({{ $m['nia'] }})?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-member-bulk-danger" style="padding:3px 6px;font-size:10px;background:#fee2e2;color:#dc2626;border:1px solid #fca5a5;border-radius:4px;cursor:pointer;display:inline-flex;align-items:center" title="Hapus Anggota">
                                            <x-icon name="trash" size="11"/>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" style="text-align:center;padding:28px;color:#64748b">
                                Tidak ada data anggota yang cocok dengan pencarian atau filter Anda.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>

                {{-- Pagination Footer Real DB --}}
                <div class="super-member-table-footer">
                    @if($mPaginator)
                        <span>Menampilkan {{ $mPaginator->firstItem() ?? 0 }}–{{ $mPaginator->lastItem() ?? 0 }} dari {{ $mPaginator->total() }} anggota terdaftar (Halaman {{ $mPaginator->currentPage() }} / {{ $mPaginator->lastPage() }})</span>
                        <div style="display:flex;align-items:center;gap:12px">
                            <form method="GET" action="{{ route('dashboard', 'mem') }}" style="display:inline-flex;align-items:center;gap:6px;margin:0">
                                <input type="hidden" name="q" value="{{ $mFilters['q'] }}">
                                <input type="hidden" name="category" value="{{ $mFilters['category'] }}">
                                <input type="hidden" name="status" value="{{ $mFilters['status'] }}">
                                <span style="color:#64748b;font-size:11px">Baris per halaman:</span>
                                <select name="per_page" onchange="this.form.submit()" style="border:1px solid #cbd5e1;border-radius:6px;padding:3px 6px;font-size:11px;background:#fff">
                                    <option value="5" {{ (int) $mFilters['per_page'] === 5 ? 'selected' : '' }}>5</option>
                                    <option value="10" {{ (int) $mFilters['per_page'] === 10 ? 'selected' : '' }}>10</option>
                                    <option value="25" {{ (int) $mFilters['per_page'] === 25 ? 'selected' : '' }}>25</option>
                                </select>
                            </form>
                            <div class="super-users-pagination">
                                @if($mPaginator->onFirstPage())
                                    <span class="btn-page" style="opacity:.45;pointer-events:none"><x-icon name="chevron-left"/></span>
                                @else
                                    <a href="{{ $mPaginator->previousPageUrl() }}" class="btn-page" style="text-decoration:none;display:inline-flex;align-items:center;justify-content:center" aria-label="Halaman Sebelumnya"><x-icon name="chevron-left"/></a>
                                @endif

                                @for($p = 1; $p <= $mPaginator->lastPage(); $p++)
                                    <a href="{{ $mPaginator->url($p) }}" class="btn-page {{ $mPaginator->currentPage() === $p ? 'active' : '' }}" style="text-decoration:none;display:inline-flex;align-items:center;justify-content:center">{{ $p }}</a>
                                @endfor

                                @if($mPaginator->hasMorePages())
                                    <a href="{{ $mPaginator->nextPageUrl() }}" class="btn-page" style="text-decoration:none;display:inline-flex;align-items:center;justify-content:center" aria-label="Halaman Berikutnya"><x-icon name="chevron-right"/></a>
                                @else
                                    <span class="btn-page" style="opacity:.45;pointer-events:none"><x-icon name="chevron-right"/></span>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Jejak Audit Terakhir Tata Kelola Anggota (Live dari Audit Log) --}}
            <div class="super-member-audit-section">
                <div class="super-member-audit-header">
                    <div class="super-member-audit-title">
                        <x-icon name="clock" size="15"/>
                        <span>Jejak Audit Terakhir Tata Kelola Anggota</span>
                    </div>
                    <a href="{{ route('dashboard', 'sys') }}" class="super-member-audit-link">Lihat Seluruh Log Keamanan</a>
                </div>

                <div class="super-member-audit-grid">
                    @foreach($recentAudits as $aLog)
                    <div class="super-member-audit-card">
                        <div class="super-member-audit-top">
                            <span class="super-member-audit-actor">{{ $aLog['actor'] ?? 'Sistem' }}</span>
                            <span class="super-member-audit-time">{{ $aLog['timestamp'] ?? 'Baru saja' }}</span>
                        </div>
                        <div class="super-member-audit-text">
                            {{ $aLog['desc'] ?? $aLog['action'] ?? '' }}
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

        </div>

        {{-- Kolom Kanan: Panel Inspeksi Otorisasi Super Admin --}}
        <div class="super-member-sidebar-col">
            <div class="super-member-sidebar-card">
                <div class="super-member-sidebar-header">
                    <span class="super-member-sidebar-title">PANEL INSPEKSI OTORISASI SUPER ADMIN</span>
                    <span class="badge-root-focused">Root Focused</span>
                </div>

                {{-- Digital Member Card Widget --}}
                <div class="member-digital-card">
                    <div class="card-top-row">
                        <div>
                            <div class="card-brand-title">INOVEXA PUBLIC LIBRARY</div>
                            <div class="card-brand-sub">Kartu Anggota Digital Nasional</div>
                        </div>
                        <div class="card-nfc-wave">
                            <x-icon name="radio" size="20"/>
                        </div>
                    </div>

                    <div class="card-chip-row">
                        <div class="card-gold-chip"></div>
                        <span class="card-scan-label">SCAN READY</span>
                    </div>

                    <div class="card-user-label">NAMA LENGKAP PEMUSTAKA</div>
                    <div class="card-user-name" id="card-member-name">{{ $firstMember['name'] ?? 'Belum ada anggota' }}</div>

                    <div class="card-bottom-row">
                        <div>
                            <div style="font-size:7.5px;color:#94a3b8">Nomor Induk Anggota (NIA)</div>
                            <b id="card-member-nia" style="font-family:monospace">{{ $firstMember['nia'] ?? '-' }}</b>
                        </div>
                        <div style="text-align:right">
                            <div style="font-size:7.5px;color:#94a3b8">Berlaku Hingga</div>
                            <b id="card-member-valid">{{ $firstMember['valid_until'] ?? '-' }}</b>
                        </div>
                    </div>
                </div>

                {{-- Kredensial & Privasi Terenkripsi --}}
                <div class="privacy-meta-box">
                    <div class="privacy-meta-row" style="margin-bottom:4px">
                        <b>Kredensial &amp; Privasi Terenkripsi</b>
                        <span class="badge-pdp-valid"><x-icon name="lock" size="11"/> PDP Valid</span>
                    </div>
                    <div class="privacy-meta-row">
                        <span>NIK (Disamarkan):</span>
                        <b class="privacy-meta-val" id="meta-member-nik">{{ $firstMember['nik_masked'] ?? '-' }}</b>
                    </div>
                    <div class="privacy-meta-row">
                        <span>Email Institusi:</span>
                        <b class="privacy-meta-val" id="meta-member-email">{{ $firstMember['email'] ?? '-' }}</b>
                    </div>
                    <div class="privacy-meta-row">
                        <span>WhatsApp Terverifikasi:</span>
                        <b class="privacy-meta-val" id="meta-member-phone">{{ $firstMember['phone'] ?? '-' }}</b>
                    </div>
                    <div class="privacy-meta-row">
                        <span>Kategori Hak:</span>
                        <span style="background:#dcfce7;color:#15803d;padding:1px 6px;border-radius:3px;font-weight:700;font-size:10px" id="meta-member-cat">{{ $firstMember['category_title'] ?? '-' }}</span>
                    </div>
                </div>

                {{-- Hak Otoritas Khusus (Super Admin Override) --}}
                <div class="override-section">
                    <div class="override-header">
                        <span>Hak Otoritas Khusus (Super Admin Override)</span>
                        <span class="override-tag-master">Tingkat Master</span>
                    </div>

                    <div class="override-item">
                        <div class="override-item-left">
                            <span class="override-item-name">Limit Pinjam Simultan</span>
                            <span class="override-item-sub">Standar umum: 3 eksemplar</span>
                        </div>
                        <span class="override-badge-pill" id="meta-member-limit">
                            <b id="override-limit-val">{{ $firstMember['limit_books'] ?? '3 Buku' }}</b>
                            <span style="font-size:10px;cursor:pointer" onclick="openModal('modal-member-quota-override')"><x-icon name="pencil" size="11"/></span>
                        </span>
                    </div>

                    <div class="override-item">
                        <div class="override-item-left">
                            <span class="override-item-name">Repositori Riset Langka</span>
                            <span class="override-item-sub">Akses manuskrip &amp; arsip terbatas</span>
                        </div>
                        <span class="override-badge-pill override-badge-green" id="meta-member-repo">{{ $firstMember['repo_access'] ?? 'Standar OPAC' }}</span>
                    </div>

                    <div class="override-item">
                        <div class="override-item-left">
                            <span class="override-item-name">Dispensasi Denda Keterlambatan</span>
                            <span class="override-item-sub">Bebas penalti harian sirkulasi</span>
                        </div>
                        <span class="override-badge-pill" id="meta-member-dispense" style="color:#64748b">{{ $firstMember['dispensation'] ?? 'Nonaktif (Standar)' }}</span>
                    </div>
                </div>

                {{-- Tombol Aksi Override & Kontrol Akun --}}
                <button type="button" class="btn-sidebar-override-main" onclick="openModal('modal-member-quota-override')">
                    <x-icon name="settings" size="13"/>
                    <span>Ubah Kebijakan Hak Kuota Anggota</span>
                </button>

                <div class="sidebar-action-subrow">
                    <form id="freeze-member-form" action="{{ route('super.member.toggle', $firstMember['db_id'] ?? ($firstMember['nia'] ?? '0')) }}" method="POST" style="flex:1">
                        @csrf
                        <button type="submit" class="btn-sub-freeze" style="width:100%" onclick="return confirm('Ubah status keaktifan / pembekuan akun anggota ini?')">
                            <x-icon name="lock" size="12"/> <span id="sidebar-freeze-text">{{ ($firstMember['on'] ?? true) ? 'Bekukan Akun' : 'Aktifkan Akun' }}</span>
                        </button>
                    </form>
                    <a href="{{ route('dashboard', 'sys') }}" class="btn-sub-log" style="flex:1;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:4px">
                        <x-icon name="scroll-text" size="12"/> <span>Lihat Audit Log</span>
                    </a>
                </div>

            </div>

            <div class="member-integrity-card">
                <div class="member-integrity-header">
                    <x-icon name="shield-check" size="15"/>
                    <span>Integritas Direktori Anggota</span>
                </div>
                <div class="member-integrity-list">
                    <div class="member-integrity-row">
                        <span class="member-integrity-label">Sinkronisasi Basis Data Terpadu</span>
                        <span class="member-integrity-val member-integrity-val-green">
                            <span class="integrity-dot-connected"></span>
                            <span>Terhubung Real-Time</span>
                        </span>
                    </div>
                    <div class="member-integrity-row">
                        <span class="member-integrity-label">SHA-256 Hash Record Check</span>
                        <span class="member-integrity-val">Valid (0 Tampering)</span>
                    </div>
                    <div class="member-integrity-row">
                        <span class="member-integrity-label">Siklus Pembaruan Kredensial</span>
                        <span class="member-integrity-val">Setiap 365 Hari</span>
                    </div>
                </div>
            </div>

            <div class="member-cold-storage-box">
                <div class="cold-storage-icon">
                    <x-icon name="archive" size="16"/>
                </div>
                <div class="cold-storage-text">
                    Data anggota yang berstatus tidak aktif lebih dari 24 bulan akan diajukan ke proses arsip dingin (cold storage) secara otomatis sesuai protokol privasi perpustakaan daerah.
                </div>
            </div>
        </div>

    </div>

    {{-- Standar Tata Kelola Perlindungan Data Pribadi Full Width Banner --}}
    <div class="super-member-footer-banner">
        <div class="footer-banner-left">
            <x-icon name="shield-check" size="18" class="footer-banner-icon"/>
            <span>
                <b>Standar Tata Kelola Perlindungan Data Pribadi (UU PDP No. 27/2022) &amp; ISO 27001:</b> Seluruh data identitas kependudukan pemustaka disimpan dengan enkripsi end-to-end dan hanya dapat diaudit oleh Super Admin Otoritas Root.
            </span>
        </div>
        <div class="footer-banner-right">
            Inovexa Governance Engine v4.8
        </div>
    </div>

</div>

{{-- MODAL 1: Daftarkan Anggota Baru (Master) --}}
<div class="super-modal-overlay" id="modal-register-master-member" onclick="if(event.target === this) closeModal('modal-register-master-member')">
    <div class="super-modal-content">
        <div class="super-modal-header">
            <div>
                <h3 class="super-modal-title">Daftarkan Anggota Baru (Master Direktori)</h3>
                <p class="super-modal-sub">Pendaftaran akun pemustaka dengan verifikasi identitas NIK dan pembuatan smart card otomatis ke basis data.</p>
            </div>
            <button type="button" class="super-modal-close" onclick="closeModal('modal-register-master-member')"><x-icon name="x" size="18"/></button>
        </div>

        <form action="{{ route('super.member.register') }}" method="POST">
            @csrf
            <div class="modal-form-grid">
                <div class="modal-field modal-form-full">
                    <label>Nama Lengkap Pemustaka</label>
                    <input type="text" name="name" class="modal-input" placeholder="Misal: Prof. Dr. Hendra Gunawan" required>
                </div>
                <div class="modal-field">
                    <label>Nomor Induk Kependudukan (NIK / NPM)</label>
                    <input type="text" name="nik" class="modal-input" placeholder="16 Digit NIK / NPM">
                </div>
                <div class="modal-field">
                    <label>Nomor Induk Anggota (NIA)</label>
                    <input type="text" name="nia" class="modal-input" placeholder="Otomatis jika dikosongkan">
                </div>
                <div class="modal-field">
                    <label>Kategori Keanggotaan</label>
                    <select name="category" class="modal-select">
                        <option value="dosen">Dosen / Peneliti Utama</option>
                        <option value="mahasiswa">Mahasiswa / Akademisi</option>
                        <option value="umum" selected>Masyarakat Umum / Reguler</option>
                        <option value="peneliti">Peneliti Tamu / Mitra</option>
                    </select>
                </div>
                <div class="modal-field">
                    <label>Limit Kuota Simultan</label>
                    <select name="quota" class="modal-select">
                        <option value="3" selected>Standar Reguler (3 Eksemplar)</option>
                        <option value="5">Extended Mahasiswa (5 Eksemplar)</option>
                        <option value="10">Master Dosen / Riset (10 Eksemplar)</option>
                    </select>
                </div>
                <div class="modal-field">
                    <label>Alamat Email SSO / Institusi</label>
                    <input type="email" name="email" class="modal-input" placeholder="nama@kampus.ac.id" required>
                </div>
                <div class="modal-field">
                    <label>Nomor WhatsApp / Ponsel</label>
                    <input type="text" name="phone" class="modal-input" placeholder="+62 812-xxxx-xxxx">
                </div>
                <div class="modal-field modal-form-full">
                    <label>Alamat Domisili</label>
                    <input type="text" name="address" class="modal-input" placeholder="Alamat lengkap pemustaka">
                </div>
                <div class="modal-field modal-form-full">
                    <label>Kata Sandi Awal</label>
                    <input type="password" name="password" class="modal-input" value="123456" placeholder="Minimal 4 karakter" required>
                </div>
            </div>

            <div class="super-modal-footer">
                <button type="button" class="btn-member-outline" onclick="closeModal('modal-register-master-member')">Batal</button>
                <button type="submit" class="btn-member-primary">Daftarkan &amp; Terbitkan Kartu</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL DETAIL: Detail Lengkap Anggota --}}
<div class="super-modal-overlay" id="modal-detail-member" onclick="if(event.target === this) closeModal('modal-detail-member')">
    <div class="super-modal-content">
        <div class="super-modal-header">
            <div>
                <h3 class="super-modal-title">Detail Identitas &amp; Hak Keanggotaan</h3>
                <p class="super-modal-sub">Data lengkap pemustaka yang tersimpan secara real-time di basis data terpusat.</p>
            </div>
            <button type="button" class="super-modal-close" onclick="closeModal('modal-detail-member')"><x-icon name="x" size="18"/></button>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;font-size:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:14px">
            <div><span style="color:#64748b;display:block;font-size:11px">Nama Lengkap</span><b id="detail-member-name">-</b></div>
            <div><span style="color:#64748b;display:block;font-size:11px">NIA (Nomor Anggota)</span><b id="detail-member-nia" style="font-family:monospace">-</b></div>
            <div><span style="color:#64748b;display:block;font-size:11px">NIK / Identitas</span><b id="detail-member-nik">-</b></div>
            <div><span style="color:#64748b;display:block;font-size:11px">Status Akun</span><b id="detail-member-status">-</b></div>
            <div><span style="color:#64748b;display:block;font-size:11px">Email Terdaftar</span><b id="detail-member-email">-</b></div>
            <div><span style="color:#64748b;display:block;font-size:11px">Telepon / WhatsApp</span><b id="detail-member-phone">-</b></div>
            <div><span style="color:#64748b;display:block;font-size:11px">Kategori Pemustaka</span><b id="detail-member-category">-</b></div>
            <div><span style="color:#64748b;display:block;font-size:11px">Kuota &amp; Pinjaman Aktif</span><b id="detail-member-quota">-</b></div>
            <div><span style="color:#64748b;display:block;font-size:11px">Akses Repositori</span><b id="detail-member-repo">-</b></div>
            <div><span style="color:#64748b;display:block;font-size:11px">Berlaku Hingga</span><b id="detail-member-valid">-</b></div>
            <div style="grid-column:span 2"><span style="color:#64748b;display:block;font-size:11px">Alamat Domisili</span><b id="detail-member-address">-</b></div>
        </div>

        <div class="super-modal-footer">
            <button type="button" class="btn-member-outline" onclick="closeModal('modal-detail-member')">Tutup</button>
        </div>
    </div>
</div>

{{-- MODAL EDIT: Edit Data Anggota --}}
<div class="super-modal-overlay" id="modal-edit-member" onclick="if(event.target === this) closeModal('modal-edit-member')">
    <div class="super-modal-content">
        <div class="super-modal-header">
            <div>
                <h3 class="super-modal-title">Edit Data Anggota Perpustakaan</h3>
                <p class="super-modal-sub">Perubahan akan langsung tersinkron ke halaman Super Admin, Admin Pegawai, dan Portal Anggota.</p>
            </div>
            <button type="button" class="super-modal-close" onclick="closeModal('modal-edit-member')"><x-icon name="x" size="18"/></button>
        </div>

        <form action="{{ route('super.member.update') }}" method="POST">
            @csrf
            <input type="hidden" name="user_id" id="edit-member-db-id">
            <input type="hidden" name="nia" id="edit-member-nia">
            <div class="modal-form-grid">
                <div class="modal-field modal-form-full">
                    <label>Nama Lengkap Pemustaka</label>
                    <input type="text" name="name" id="edit-member-name" class="modal-input" required>
                </div>
                <div class="modal-field">
                    <label>Email Terdaftar</label>
                    <input type="email" name="email" id="edit-member-email" class="modal-input" required>
                </div>
                <div class="modal-field">
                    <label>Nomor Telepon / WhatsApp</label>
                    <input type="text" name="phone" id="edit-member-phone" class="modal-input">
                </div>
                <div class="modal-field">
                    <label>NIK / NPM</label>
                    <input type="text" name="nik" id="edit-member-nik" class="modal-input">
                </div>
                <div class="modal-field">
                    <label>Kategori Keanggotaan</label>
                    <select name="category" id="edit-member-category" class="modal-select">
                        <option value="dosen">Dosen / Peneliti Utama</option>
                        <option value="mahasiswa">Mahasiswa / Akademisi</option>
                        <option value="umum">Anggota Umum / Reguler</option>
                        <option value="peneliti">Peneliti Tamu / Mitra</option>
                    </select>
                </div>
                <div class="modal-field">
                    <label>Limit Kuota Buku</label>
                    <input type="number" name="borrow_quota" id="edit-member-quota" min="1" max="30" class="modal-input" required>
                </div>
                <div class="modal-field">
                    <label>Status Akun</label>
                    <select name="status" id="edit-member-status" class="modal-select">
                        <option value="active">Aktif</option>
                        <option value="suspended">Nonaktif / Suspend</option>
                    </select>
                </div>
                <div class="modal-field modal-form-full">
                    <label>Alamat Domisili</label>
                    <input type="text" name="address" id="edit-member-address" class="modal-input">
                </div>
            </div>

            <div class="super-modal-footer">
                <button type="button" class="btn-member-outline" onclick="closeModal('modal-edit-member')">Batal</button>
                <button type="submit" class="btn-member-primary">Simpan Perubahan Anggota</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL 2: Audit Kepatuhan PDP --}}
<div class="super-modal-overlay" id="modal-audit-pdp" onclick="if(event.target === this) closeModal('modal-audit-pdp')">
    <div class="super-modal-content super-modal-lg">
        <div class="super-modal-header">
            <div>
                <h3 class="super-modal-title">Audit Kepatuhan UU Perlindungan Data Pribadi (UU PDP No. 27/2022)</h3>
                <p class="super-modal-sub">Standarisasi keamanan enkripsi data pribadi dan pengawasan hak subjek data pemustaka.</p>
            </div>
            <button type="button" class="super-modal-close" onclick="closeModal('modal-audit-pdp')"><x-icon name="x" size="18"/></button>
        </div>

        <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:14px;margin-bottom:16px;font-size:12px;line-height:1.6">
            <div style="display:flex;align-items:center;gap:8px;font-weight:700;color:#0f172a;margin-bottom:6px">
                <span style="color:#059669;font-size:15px"><x-icon name="shield-check"/></span>
                <span>Enkripsi Penyimpanan Kolom Sensitif (Rest Encryption)</span>
            </div>
            <p style="margin:0 0 10px;color:#64748b">
                Seluruh data identitas kependudukan (NIK 16 digit), nomor telepon WhatsApp, dan alamat domisili tersimpan dalam basis data dengan pengawasan akses otoritas berjenjang Super Admin.
            </p>
            <div style="display:grid;grid-template-columns:repeat(3, 1fr);gap:10px;padding-top:10px;border-top:1px solid #e2e8f0;font-size:11px">
                <div>
                    <span style="color:#64748b;display:block">Masking Antarmuka:</span>
                    <b style="color:#059669">Aktif (Terproteksi)</b>
                </div>
                <div>
                    <span style="color:#64748b;display:block">Audit Trail Akses:</span>
                    <b style="color:#059669">Tercatat di Syslog</b>
                </div>
                <div>
                    <span style="color:#64748b;display:block">Hak Penghapusan Subjek:</span>
                    <b style="color:#059669">Tersedia Sesuai Regulasi</b>
                </div>
            </div>
        </div>

        <div class="super-modal-footer">
            <button type="button" class="btn-member-outline" onclick="closeModal('modal-audit-pdp')">Tutup</button>
            <button type="button" class="btn-member-primary" onclick="window.location.href='{{ route('super.export.members') }}'; closeModal('modal-audit-pdp');">Unduh Rekap Anggota (.CSV)</button>
        </div>
    </div>
</div>

{{-- MODAL 3: Ubah Kebijakan Hak Kuota Anggota --}}
<div class="super-modal-overlay" id="modal-member-quota-override" onclick="if(event.target === this) closeModal('modal-member-quota-override')">
    <div class="super-modal-content">
        <div class="super-modal-header">
            <div>
                <h3 class="super-modal-title">Ubah Kebijakan Hak Kuota &amp; Otoritas Anggota</h3>
                <p class="super-modal-sub">Atur dispensasi dan hak istimewa operasional untuk pemustaka terpilih.</p>
            </div>
            <button type="button" class="super-modal-close" onclick="closeModal('modal-member-quota-override')"><x-icon name="x" size="18"/></button>
        </div>

        <form action="{{ route('super.member.quota') }}" method="POST">
            @csrf
            <input type="hidden" name="nia" id="input-override-nia" value="{{ $firstMember['nia'] ?? '' }}">
            <div class="modal-form-grid">
                <div class="modal-field modal-form-full">
                    <label>Limit Pinjaman Buku Simultan</label>
                    <select name="quota" id="input-override-quota" class="modal-select">
                        <option value="3">Standar (3 Buku)</option>
                        <option value="5">Extended Mahasiswa (5 Buku)</option>
                        <option value="10" selected>Master Peneliti / Dosen (10 Buku)</option>
                        <option value="15">VIP / Institusi Mitra (15 Buku)</option>
                    </select>
                </div>
                <div class="modal-field modal-form-full">
                    <label>Akses Repositori Naskah Kuno &amp; Arsip Langka</label>
                    <select name="repo_access" id="input-override-repo" class="modal-select">
                        <option value="Diizinkan (Full)" selected>Diizinkan Akses Penuh (Full Download &amp; View)</option>
                        <option value="Standar OPAC">Standar OPAC</option>
                        <option value="Baca Saja">Baca di Ruang Khusus (View Only)</option>
                        <option value="Tidak Diizinkan">Tidak Diizinkan</option>
                    </select>
                </div>
                <div class="modal-field modal-form-full">
                    <label>Dispensasi Penalti Keterlambatan Sirkulasi</label>
                    <select name="dispensation" id="input-override-fine" class="modal-select">
                        <option value="Nonaktif (Standar)" selected>Nonaktif (Denda Normal Sesuai Jadwal)</option>
                        <option value="Aktif (Bebas Denda)">Aktif (Bebas Denda Sirkulasi Selama Masa Riset)</option>
                    </select>
                </div>
            </div>

            <div class="super-modal-footer">
                <button type="button" class="btn-member-outline" onclick="closeModal('modal-member-quota-override')">Batal</button>
                <button type="submit" class="btn-member-primary">Terapkan Kebijakan</button>
            </div>
        </form>
    </div>
</div>

{{-- Script Interaktivitas Direktori Anggota --}}
<script>
    function openQuotaModalFor(nia, limit, repo, dispense) {
        document.getElementById('input-override-nia').value = nia;
        if (limit) {
            const num = parseInt(limit, 10) || 3;
            document.getElementById('input-override-quota').value = num;
        }
        if (repo) document.getElementById('input-override-repo').value = repo;
        if (dispense) document.getElementById('input-override-fine').value = dispense;
        openModal('modal-member-quota-override');
    }

    function openSuperDetailModal(m) {
        inspectSuperMemberObj(m);
        document.getElementById('detail-member-name').textContent = m.name || '-';
        document.getElementById('detail-member-nia').textContent = m.nia || '-';
        document.getElementById('detail-member-nik').textContent = m.nik_raw || m.nik_masked || '-';
        document.getElementById('detail-member-status').textContent = m.status_label || '-';
        document.getElementById('detail-member-email').textContent = m.email || '-';
        document.getElementById('detail-member-phone').textContent = m.phone || '-';
        document.getElementById('detail-member-category').textContent = m.category_title || '-';
        document.getElementById('detail-member-quota').textContent = (m.active_loans_count || 0) + ' dipinjam / ' + (m.limit_books || '3 Buku');
        document.getElementById('detail-member-repo').textContent = m.repo_access || '-';
        document.getElementById('detail-member-valid').textContent = m.valid_until || '-';
        document.getElementById('detail-member-address').textContent = m.address || 'Belum dilengkapi';
        openModal('modal-detail-member');
    }

    function openSuperEditModal(m) {
        document.getElementById('edit-member-db-id').value = m.db_id || '';
        document.getElementById('edit-member-nia').value = m.nia || '';
        document.getElementById('edit-member-name').value = m.name || '';
        document.getElementById('edit-member-email').value = m.email || '';
        document.getElementById('edit-member-phone').value = m.phone || '';
        document.getElementById('edit-member-nik').value = m.nik_raw || '';
        document.getElementById('edit-member-category').value = m.category || 'umum';
        document.getElementById('edit-member-quota').value = m.borrow_quota || 3;
        document.getElementById('edit-member-status').value = m.status === 'active' ? 'active' : 'suspended';
        document.getElementById('edit-member-address').value = (m.address && m.address !== 'Belum dilengkapi') ? m.address : '';
        openModal('modal-edit-member');
    }

    function submitBulkMembers(action) {
        const checked = Array.from(document.querySelectorAll('.super-member-checkbox:checked')).map(cb => cb.value).filter(Boolean);
        if (checked.length === 0) {
            toast('Pilih minimal satu anggota dari tabel terlebih dahulu.');
            return;
        }
        if (action === 'suspend' && !confirm('Bekukan sementara akses seluruh anggota terpilih?')) {
            return;
        }
        document.getElementById('bulk-members-action').value = action;
        const container = document.getElementById('bulk-members-inputs');
        container.innerHTML = '';
        checked.forEach(id => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'selected_ids[]';
            input.value = id;
            container.appendChild(input);
        });
        document.getElementById('bulk-members-form').submit();
    }

    function toggleSelectAllSuperMembers(master) {
        const boxes = document.querySelectorAll('.super-member-checkbox');
        boxes.forEach(b => {
            b.checked = master.checked;
            const row = b.closest('tr');
            if (master.checked) row.classList.add('selected-row');
            else row.classList.remove('selected-row');
        });
        updateSuperMemberCount();
    }

    function updateSuperMemberCount() {
        const count = document.querySelectorAll('.super-member-checkbox:checked').length;
        const label = document.getElementById('bulk-members-count');
        if (label) {
            label.textContent = count > 0 ? count + ' Anggota Dipilih' : 'Pilih Semua di Halaman';
        }
    }

    function inspectSuperMemberObj(m) {
        const setText = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
        setText('card-member-name', m.name || '-');
        setText('card-member-nia', m.nia || '-');
        setText('card-member-valid', m.valid_until || '-');
        setText('meta-member-nik', m.nik_masked || '-');
        setText('meta-member-email', m.email || '-');
        setText('meta-member-phone', m.phone || '-');
        setText('meta-member-cat', m.category_title || '-');
        setText('override-limit-val', m.limit_books || '3 Buku');
        setText('meta-member-repo', m.repo_access || 'Standar OPAC');
        setText('meta-member-dispense', m.dispensation || 'Nonaktif (Standar)');
        setText('sidebar-freeze-text', m.status === 'active' ? 'Bekukan Akun' : 'Aktifkan Akun');

        const overrideNia = document.getElementById('input-override-nia');
        if (overrideNia) overrideNia.value = m.nia || '';

        const freezeForm = document.getElementById('freeze-member-form');
        if (freezeForm) {
            freezeForm.action = '{{ url("super/member") }}/' + encodeURIComponent(m.target_id || m.nia) + '/toggle';
        }
    }

    function exportSuperMembersCsv() {
        window.location.href = "{{ route('super.export.members') }}";
    }
</script>

@else
{{--
    ========================================================================
    ADMIN SIRKULASI: KELOLA DATA ANGGOTA PERPUSTAKAAN (TERINTEGRASI DB)
    ========================================================================
--}}
@php
    $pendingImport = session('members_import');
    $importResult = session('members_import_result');
    $mMgmt = $memberManagement ?? [];
    $adminMembers = $mMgmt['rows'] ?? [];
    $mPaginator = $mMgmt['paginator'] ?? null;
    $mStats = $mMgmt['stats'] ?? [
        'total' => count($adminMembers),
        'active' => count($adminMembers),
        'verified' => count($adminMembers),
        'pending_verify' => 0,
        'suspended' => 0,
    ];
    $mFilters = $mMgmt['filters'] ?? ['q' => '', 'category' => 'all', 'status' => 'all', 'sort' => 'latest', 'per_page' => 5];
    $firstAdminMember = $adminMembers[0] ?? null;
@endphp

<div class="member-management-page admin-member-page" style="display:grid;grid-template-columns:1fr 300px;gap:18px;max-width:1450px;margin:0 auto">
    <div class="member-management-main" style="min-width:0">
        <!-- Top Title & Buttons -->
        <div class="member-management-heading" style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:16px">
            <div>
                <div style="font-size:10px;color:var(--m);font-weight:700;letter-spacing:.05em;margin-bottom:3px">Dashboard Admin Sirkulasi &rsaquo; Kelola Data Anggota</div>
                <h2 style="font-size:20px;font-weight:800;color:var(--t);margin:0;display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                    <span>Kelola Data Anggota Perpustakaan</span>
                    <span style="font-size:10px;background:#e5e7eb;color:var(--t);padding:3px 8px;border-radius:4px;font-weight:600;white-space:nowrap">Modul Master Sirkulasi</span>
                </h2>
                <p style="font-size:11.5px;color:var(--m);margin:4px 0 0">Pusat kendali basis data anggota terpadu. Verifikasi berkas KTM/KTP, pantau batas kuota peminjaman, perpanjangan smart card, serta audit kepatuhan sirkulasi pemustaka secara real-time.</p>
            </div>
            <div style="display:flex;gap:8px">
                <button type="button" onclick="window.print()" style="background:#fff;border:1px solid var(--ln);color:var(--t);padding:7px 12px;border-radius:8px;font-size:11.5px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px"><x-icon name="printer"/> Cetak Kartu Massal</button>
                <button type="button" onclick="openModal('member-import-modal')" style="background:#fff;border:1px solid var(--ln);color:var(--t);padding:7px 12px;border-radius:8px;font-size:11.5px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px"><x-icon name="download"/> Import CSV/Excel</button>
                <button type="button" onclick="openModal('modal-admin-create-member')" style="background:#153223;color:#fff;border:none;padding:7px 14px;border-radius:8px;font-size:11.5px;font-weight:700;cursor:pointer">+ Tambah Anggota Baru</button>
            </div>
        </div>

        <!-- Top Stats Grid -->
        <div class="member-management-stats" style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:18px">
            <div style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:14px;position:relative">
                <span style="font-size:10px;color:var(--m);font-weight:700;display:block;margin-bottom:6px">TOTAL ANGGOTA TERDAFTAR</span>
                <div style="font-size:22px;font-weight:800;color:var(--t)">{{ number_format($mStats['total'], 0, ',', '.') }} <span style="font-size:11px;font-weight:normal;color:var(--m)">Orang</span></div>
                <span style="font-size:10px;color:#059669;font-weight:600;background:#ecfdf5;padding:2px 6px;border-radius:4px;display:inline-block;margin-top:6px">Tersinkron Basis Data</span>
                <span class="member-management-stat-icon" style="color:#17643d;background:#e8f4ed"><x-icon name="users" size="16"/></span>
            </div>

            <div style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:14px;position:relative">
                <span style="font-size:10px;color:var(--m);font-weight:700;display:block;margin-bottom:6px">ANGGOTA AKTIF SIRKULASI</span>
                <div style="font-size:22px;font-weight:800;color:var(--t)">{{ number_format($mStats['active'], 0, ',', '.') }} <span style="font-size:11px;font-weight:normal;color:var(--m)">Anggota</span></div>
                <span style="font-size:10px;color:#059669;font-weight:600;background:#ecfdf5;padding:2px 6px;border-radius:4px;display:inline-block;margin-top:6px">Status valid ({{ $mStats['total'] > 0 ? round(($mStats['active'] / $mStats['total']) * 100, 1) : 100 }}%)</span>
                <span class="member-management-stat-icon" style="color:#168c68;background:#e9f8f1"><x-icon name="circle-check" size="16"/></span>
            </div>

            <div style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:14px;position:relative">
                <span style="font-size:10px;color:var(--m);font-weight:700;display:block;margin-bottom:6px">VERIFIKASI KTM / BERKAS</span>
                <div style="font-size:22px;font-weight:800;color:var(--t)">{{ $mStats['pending_verify'] }} <span style="font-size:11px;font-weight:normal;color:var(--m)">Orang</span></div>
                <span style="font-size:10px;color:#d97706;font-weight:600;background:#fef3c7;padding:2px 6px;border-radius:4px;display:inline-block;margin-top:6px"><x-icon name="triangle-alert"/> Menunggu validasi loket</span>
                <span class="member-management-stat-icon" style="color:#c76b00;background:#fff4df"><x-icon name="clipboard-list" size="16"/></span>
            </div>

            <div style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:14px;position:relative">
                <span style="font-size:10px;color:var(--m);font-weight:700;display:block;margin-bottom:6px">AKUN NONAKTIF / SUSPEND</span>
                <div style="font-size:22px;font-weight:800;color:var(--t)">{{ $mStats['suspended'] }} <span style="font-size:11px;font-weight:normal;color:var(--m)">Orang</span></div>
                <span style="font-size:10px;color:#dc2626;font-weight:600;background:#fee2e2;padding:2px 6px;border-radius:4px;display:inline-block;margin-top:6px"><x-icon name="lock"/> Ditangguhkan</span>
                <span class="member-management-stat-icon" style="color:#dc2626;background:#fff0f0"><x-icon name="ban" size="16"/></span>
            </div>
        </div>

        @if($errors->any())
            <div style="background:#fee2e2;color:#b91c1c;border:1px solid #fecaca;padding:10px 14px;border-radius:8px;font-size:12px;margin-bottom:12px;display:flex;align-items:center;gap:8px">
                <x-icon name="triangle-alert" size="14"/>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <!-- Search & Filters -->
        <form method="GET" action="{{ route('dashboard', 'circ') }}" class="member-management-toolbar" style="background:#fff;border:1px solid var(--ln);border-radius:10px;padding:12px;margin-bottom:14px;display:flex;gap:10px;align-items:center">
            <input type="hidden" name="status" value="{{ $mFilters['status'] }}">
            <input type="hidden" name="per_page" value="{{ $mFilters['per_page'] }}">
            <div style="flex:1;position:relative">
                <span style="position:absolute;left:12px;top:9px;color:var(--m);font-size:12px"><x-icon name="search"/></span>
                <input type="text" name="q" value="{{ $mFilters['q'] }}" placeholder="Cari NIA (INX-...), nama lengkap, email, NIK..." style="width:100%;padding:8px 30px 8px 34px;border:1px solid var(--ln);border-radius:6px;font-size:12px">
            </div>
            <select name="category" onchange="this.form.submit()" style="padding:8px 12px;border:1px solid var(--ln);border-radius:6px;font-size:12px;background:#fff">
                <option value="all" {{ $mFilters['category'] === 'all' ? 'selected' : '' }}>Semua Kategori Pemustaka</option>
                <option value="dosen" {{ $mFilters['category'] === 'dosen' ? 'selected' : '' }}>Dosen / Peneliti</option>
                <option value="mahasiswa" {{ $mFilters['category'] === 'mahasiswa' ? 'selected' : '' }}>Mahasiswa</option>
                <option value="umum" {{ $mFilters['category'] === 'umum' ? 'selected' : '' }}>Umum / Reguler</option>
            </select>
            <select name="sort" onchange="this.form.submit()" style="padding:8px 12px;border:1px solid var(--ln);border-radius:6px;font-size:12px;background:#fff">
                <option value="latest" {{ $mFilters['sort'] === 'latest' ? 'selected' : '' }}>Paling Baru Terdaftar</option>
                <option value="name" {{ $mFilters['sort'] === 'name' ? 'selected' : '' }}>Urut Nama (A-Z)</option>
                <option value="oldest" {{ $mFilters['sort'] === 'oldest' ? 'selected' : '' }}>Paling Lama Terdaftar</option>
            </select>
            <button type="submit" style="background:#153223;color:#fff;border:none;padding:8px 14px;border-radius:6px;font-size:12px;font-weight:600;cursor:pointer">Cari</button>
        </form>

        <!-- Sub Tabs & Info -->
        <div class="member-management-tabs" style="display:flex;gap:8px;margin-bottom:12px;align-items:center;flex-wrap:wrap">
            <a href="{{ route('dashboard', ['menu' => 'circ', 'status' => 'all', 'q' => $mFilters['q'], 'category' => $mFilters['category']]) }}" style="text-decoration:none;background:{{ $mFilters['status'] === 'all' ? '#153223' : '#f3f4f6' }};color:{{ $mFilters['status'] === 'all' ? '#fff' : 'var(--m)' }};padding:5px 12px;border-radius:20px;font-size:11.5px;font-weight:700">Semua ({{ $mStats['total'] }})</a>
            <a href="{{ route('dashboard', ['menu' => 'circ', 'status' => 'active', 'q' => $mFilters['q'], 'category' => $mFilters['category']]) }}" style="text-decoration:none;background:{{ $mFilters['status'] === 'active' ? '#153223' : '#f3f4f6' }};color:{{ $mFilters['status'] === 'active' ? '#fff' : 'var(--m)' }};padding:5px 12px;border-radius:20px;font-size:11.5px;font-weight:600">Aktif ({{ $mStats['verified'] }})</a>
            <a href="{{ route('dashboard', ['menu' => 'circ', 'status' => 'verify', 'q' => $mFilters['q'], 'category' => $mFilters['category']]) }}" style="text-decoration:none;background:{{ $mFilters['status'] === 'verify' ? '#153223' : '#f3f4f6' }};color:{{ $mFilters['status'] === 'verify' ? '#fff' : 'var(--m)' }};padding:5px 12px;border-radius:20px;font-size:11.5px;font-weight:600">Menunggu Verifikasi ({{ $mStats['pending_verify'] }})</a>
            <a href="{{ route('dashboard', ['menu' => 'circ', 'status' => 'freeze', 'q' => $mFilters['q'], 'category' => $mFilters['category']]) }}" style="text-decoration:none;background:{{ $mFilters['status'] === 'freeze' ? '#153223' : '#f3f4f6' }};color:{{ $mFilters['status'] === 'freeze' ? '#fff' : 'var(--m)' }};padding:5px 12px;border-radius:20px;font-size:11.5px;font-weight:600">Ditangguhkan ({{ $mStats['suspended'] }})</a>
        </div>

        <!-- Main Table -->
        <div class="member-management-table admin-member-table" style="background:#fff;border:1px solid var(--ln);border-radius:10px;overflow:hidden">
            <table style="width:100%;border-collapse:collapse;text-align:left;font-size:12px">
                <thead>
                    <tr style="background:#f9fafb;border-bottom:1px solid var(--ln);color:var(--m);font-size:10.5px;font-weight:700">
                        <th style="padding:11px 12px;width:27%">ANGGOTA &amp; IDENTITAS</th>
                        <th style="padding:11px 10px;width:27%">KONTAK &amp; DOMISILI</th>
                        <th style="padding:11px 10px;width:16%">KUOTA &amp; PINJAMAN</th>
                        <th style="padding:11px 10px;width:17%">STATUS AKUN</th>
                        <th style="padding:11px 12px;width:13%;text-align:right">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($adminMembers as $am)
                    @php
                        $adminTargetId = $am['db_id'] ?? $am['nia'];
                        $amJson = json_encode([
                            'db_id' => $am['db_id'] ?? '',
                            'name' => $am['name'],
                            'nia' => $am['nia'],
                            'nik_raw' => $am['nik_raw'] ?? '',
                            'nik_masked' => $am['nik_masked'],
                            'email' => $am['email'],
                            'phone' => $am['phone'] === '-' ? '' : $am['phone'],
                            'address' => $am['address'] ?? '',
                            'category' => $am['category_filter'],
                            'category_title' => $am['category_title'],
                            'borrow_quota' => $am['borrow_quota'] ?? 3,
                            'active_loans_count' => $am['active_loans_count'] ?? 0,
                            'reg_date' => $am['reg_date'] ?? '',
                            'valid_until' => $am['valid_until'] ?? '',
                            'status_label' => $am['status_label'],
                            'avatar' => $am['avatar'],
                            'target_id' => $adminTargetId,
                        ], JSON_HEX_APOS | JSON_HEX_QUOT);
                        $hasAddress = ! empty($am['address']) && $am['address'] !== 'Belum dilengkapi';
                    @endphp
                    <tr style="border-bottom:1px solid var(--ln);cursor:pointer" onclick='inspectAdminMember({!! $amJson !!})'>
                        <td style="padding:12px 14px">
                            <div style="display:flex;align-items:center;gap:10px;min-width:0">
                                <div class="admin-member-avatar" style="width:34px;height:34px;border-radius:50%;background:#e5e7eb;display:grid;place-items:center;font-weight:700;color:var(--t);flex-shrink:0">{{ $am['avatar'] }}</div>
                                <div style="min-width:0;flex:1">
                                    <b style="color:var(--t);display:block;font-size:12.5px;line-height:1.35">{{ $am['name'] }}</b>
                                    <small style="color:var(--m);display:block;font-size:11px;line-height:1.35;margin-top:2px">{{ $am['nia'] }} &bull; {{ $am['category_title'] }}</small>
                                </div>
                            </div>
                        </td>
                        <td style="padding:12px">
                            <span style="color:var(--t);display:block;font-size:12px;font-weight:600;line-height:1.35">{{ $am['phone'] }}</span>
                            <small style="color:var(--m);display:block;font-size:11px;line-height:1.35">{{ $am['email'] }}</small>
                            <small style="color:#64748b;display:block;font-size:10.5px;line-height:1.35;margin-top:2px">{{ $hasAddress ? \Illuminate\Support\Str::limit($am['address'], 38) : 'Domisili belum dilengkapi' }}</small>
                        </td>
                        <td style="padding:12px">
                            <span style="background:#d1fae5;color:#065f46;padding:3px 8px;border-radius:5px;font-size:10.5px;font-weight:700;display:inline-block;white-space:nowrap">{{ $am['active_loans_count'] ?? 0 }} / {{ $am['borrow_quota'] ?? 3 }} Buku</span>
                            <small style="color:var(--m);display:block;font-size:10.5px;margin-top:4px;white-space:nowrap">s/d {{ $am['valid_until'] }}</small>
                        </td>
                        <td style="padding:12px">
                            @if($am['on'])
                                <span style="background:#d1fae5;color:#065f46;padding:4px 10px;border-radius:20px;font-size:10.5px;font-weight:700;display:inline-flex;align-items:center;gap:5px;white-space:nowrap">
                                    <span style="width:6px;height:6px;border-radius:50%;background:#059669;flex-shrink:0"></span> {{ $am['status_label'] }}
                                </span>
                            @else
                                <span style="background:#fee2e2;color:#dc2626;padding:4px 10px;border-radius:20px;font-size:10.5px;font-weight:700;display:inline-flex;align-items:center;gap:5px;white-space:nowrap">
                                    <x-icon name="ban" size="11"/> {{ $am['status_label'] }}
                                </span>
                            @endif
                        </td>
                        <td style="padding:12px 14px;text-align:right" onclick="event.stopPropagation()">
                            <div class="admin-member-actions" style="display:inline-flex;gap:6px;align-items:center;justify-content:flex-end;white-space:nowrap">
                                <button type="button" onclick='inspectAdminMember({!! $amJson !!})' style="background:#f8fafc;border:1px solid var(--ln);border-radius:6px;width:28px;height:28px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer" title="Detail Anggota"><x-icon name="eye" size="13"/></button>
                                <button type="button" onclick='openAdminEditMember({!! $amJson !!})' style="background:#f8fafc;border:1px solid var(--ln);border-radius:6px;width:28px;height:28px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer" title="Edit Anggota"><x-icon name="pencil" size="13"/></button>
                                @if(!$am['category_verified'])
                                <form method="POST" action="{{ route('admin.member.verify', $adminTargetId) }}" style="display:inline;margin:0">
                                    @csrf
                                    <button type="submit" style="background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46;border-radius:6px;width:28px;height:28px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer" title="Verifikasi KTM"><x-icon name="check" size="13"/></button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" style="text-align:center;padding:24px;color:var(--m)">Belum ada data anggota yang sesuai.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>

            {{-- Pagination Footer Admin --}}
            @if($mPaginator)
            <div style="padding:12px 16px;display:flex;justify-content:space-between;align-items:center;background:#f9fafb;border-top:1px solid var(--ln);font-size:11.5px;color:var(--m)">
                <span>Menampilkan {{ $mPaginator->firstItem() ?? 0 }}–{{ $mPaginator->lastItem() ?? 0 }} dari <b>{{ $mPaginator->total() }}</b> anggota</span>
                <div style="display:flex;gap:4px;align-items:center">
                    @if($mPaginator->onFirstPage())
                        <span style="opacity:.4;padding:4px 6px"><x-icon name="chevron-left"/></span>
                    @else
                        <a href="{{ $mPaginator->previousPageUrl() }}" style="color:var(--t);padding:4px 6px"><x-icon name="chevron-left"/></a>
                    @endif
                    @for($p = 1; $p <= $mPaginator->lastPage(); $p++)
                        <a href="{{ $mPaginator->url($p) }}" style="{{ $mPaginator->currentPage() === $p ? 'background:#153223;color:#fff;' : 'background:#fff;color:var(--t);border:1px solid var(--ln);' }}width:24px;height:24px;border-radius:4px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;text-decoration:none">{{ $p }}</a>
                    @endfor
                    @if($mPaginator->hasMorePages())
                        <a href="{{ $mPaginator->nextPageUrl() }}" style="color:var(--t);padding:4px 6px"><x-icon name="chevron-right"/></a>
                    @else
                        <span style="opacity:.4;padding:4px 6px"><x-icon name="chevron-right"/></span>
                    @endif
                </div>
            </div>
            @endif
        </div>
    </div>

    <!-- Right Detail Column -->
    <div class="member-management-sidebar admin-member-sidebar" style="background:#fff;border:1px solid var(--ln);border-radius:12px;padding:16px;height:fit-content">
        <div style="text-align:center;margin-bottom:14px">
            <div id="admin-detail-avatar" style="width:60px;height:60px;border-radius:50%;background:#e5e7eb;display:grid;place-items:center;font-size:20px;font-weight:700;margin:0 auto 8px;color:var(--t)">{{ $firstAdminMember['avatar'] ?? 'AG' }}</div>
            <h3 id="admin-detail-name" style="margin:0;font-size:16px;font-weight:800;color:var(--t)">{{ $firstAdminMember['name'] ?? 'Pilih Anggota' }}</h3>
            <span id="admin-detail-meta" style="font-size:11px;color:var(--m)">ID: {{ $firstAdminMember['nia'] ?? '-' }} &bull; Terdaftar {{ $firstAdminMember['reg_date'] ?? '-' }}</span>
        </div>

        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px">
            <h4 style="font-size:12.5px;font-weight:800;color:var(--t);margin:0">Detail &amp; Kepatuhan Anggota</h4>
            <span id="admin-detail-status" style="background:#d1fae5;color:#065f46;font-size:10px;font-weight:700;padding:3px 7px;border-radius:4px;white-space:nowrap;flex-shrink:0">{{ $firstAdminMember['status_label'] ?? 'Aktif' }}</span>
        </div>

        <div style="margin-bottom:12px;font-size:11.5px;display:grid;gap:6px;background:#f8fafc;padding:10px;border-radius:8px;border:1px solid var(--ln)">
            <div><span style="color:var(--m)">Email:</span> <b id="admin-detail-email">{{ $firstAdminMember['email'] ?? '-' }}</b></div>
            <div><span style="color:var(--m)">Telepon:</span> <b id="admin-detail-phone">{{ $firstAdminMember['phone'] ?? '-' }}</b></div>
            <div><span style="color:var(--m)">Alamat:</span> <b id="admin-detail-address">{{ $firstAdminMember['address'] ?? '-' }}</b></div>
            <div><span style="color:var(--m)">Berlaku s/d:</span> <b id="admin-detail-valid">{{ $firstAdminMember['valid_until'] ?? '-' }}</b></div>
        </div>

        <div style="margin-bottom:12px">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;font-size:11px;margin-bottom:5px">
                <span style="color:var(--m);white-space:nowrap">Kuota Buku Fisik</span>
                <b id="admin-detail-quota" style="color:var(--t);white-space:nowrap">{{ $firstAdminMember['active_loans_count'] ?? 0 }} / {{ $firstAdminMember['borrow_quota'] ?? 3 }} Eksemplar</b>
            </div>
            <div style="width:100%;height:6px;background:#e5e7eb;border-radius:3px;overflow:hidden">
                <div style="width:33%;height:100%;background:#153223"></div>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">
            <form id="admin-extend-form" method="POST" action="{{ route('admin.member.extend', $firstAdminMember['db_id'] ?? ($firstAdminMember['nia'] ?? '0')) }}" style="margin:0">
                @csrf
                <button type="submit" style="width:100%;background:#f3f4f6;border:1px solid var(--ln);color:var(--t);padding:8px 6px;border-radius:8px;font-size:10.5px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:4px;white-space:nowrap"><x-icon name="clock" size="12"/> Perpanjang 1 Thn</button>
            </form>
            <button type="button" onclick="window.print()" style="background:#f3f4f6;border:1px solid var(--ln);color:var(--t);padding:8px 6px;border-radius:8px;font-size:10.5px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:4px;white-space:nowrap"><x-icon name="printer" size="12"/> Cetak Smartcard</button>
        </div>
    </div>
</div>

{{-- MODAL ADMIN: Tambah Anggota Baru --}}
<div class="super-modal-overlay" id="modal-admin-create-member" onclick="if(event.target === this) closeModal('modal-admin-create-member')">
    <div class="super-modal-content">
        <div class="super-modal-header">
            <div>
                <h3 class="super-modal-title">Tambah Anggota Perpustakaan Baru</h3>
                <p class="super-modal-sub">Data anggota otomatis tersimpan ke basis data dan tampil di konsol Super Admin.</p>
            </div>
            <button type="button" class="super-modal-close" onclick="closeModal('modal-admin-create-member')"><x-icon name="x" size="18"/></button>
        </div>
        <form action="{{ route('admin.member.create') }}" method="POST">
            @csrf
            <div class="modal-form-grid">
                <div class="modal-field modal-form-full">
                    <label>Nama Lengkap</label>
                    <input type="text" name="name" class="modal-input" required>
                </div>
                <div class="modal-field">
                    <label>Email</label>
                    <input type="email" name="email" class="modal-input" required>
                </div>
                <div class="modal-field">
                    <label>NIK / NPM</label>
                    <input type="text" name="nik" class="modal-input">
                </div>
                <div class="modal-field">
                    <label>Nomor Telepon / WhatsApp</label>
                    <input type="text" name="phone" class="modal-input">
                </div>
                <div class="modal-field">
                    <label>Kategori Pemustaka</label>
                    <select name="category" class="modal-select">
                        <option value="mahasiswa">Mahasiswa</option>
                        <option value="umum" selected>Masyarakat Umum</option>
                        <option value="dosen">Dosen / Peneliti</option>
                    </select>
                </div>
                <div class="modal-field modal-form-full">
                    <label>Alamat Domisili</label>
                    <input type="text" name="address" class="modal-input">
                </div>
                <div class="modal-field modal-form-full">
                    <label>Kata Sandi Awal</label>
                    <input type="password" name="password" class="modal-input" value="123456" required>
                </div>
            </div>
            <div class="super-modal-footer">
                <button type="button" class="btn-member-outline" onclick="closeModal('modal-admin-create-member')">Batal</button>
                <button type="submit" class="btn-member-primary">Simpan Anggota</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL ADMIN: Edit Data Anggota --}}
<div class="super-modal-overlay" id="modal-admin-edit-member" onclick="if(event.target === this) closeModal('modal-admin-edit-member')">
    <div class="super-modal-content">
        <div class="super-modal-header">
            <div>
                <h3 class="super-modal-title">Edit Data Anggota</h3>
                <p class="super-modal-sub">Perubahan akan tersinkron ke Super Admin dan Portal Anggota.</p>
            </div>
            <button type="button" class="super-modal-close" onclick="closeModal('modal-admin-edit-member')"><x-icon name="x" size="18"/></button>
        </div>
        <form action="{{ route('admin.member.update') }}" method="POST">
            @csrf
            <input type="hidden" name="user_id" id="admin-edit-db-id">
            <input type="hidden" name="nia" id="admin-edit-nia">
            <div class="modal-form-grid">
                <div class="modal-field modal-form-full">
                    <label>Nama Lengkap</label>
                    <input type="text" name="name" id="admin-edit-name" class="modal-input" required>
                </div>
                <div class="modal-field">
                    <label>Email</label>
                    <input type="email" name="email" id="admin-edit-email" class="modal-input" required>
                </div>
                <div class="modal-field">
                    <label>Nomor Telepon / WhatsApp</label>
                    <input type="text" name="phone" id="admin-edit-phone" class="modal-input">
                </div>
                <div class="modal-field">
                    <label>NIK / NPM</label>
                    <input type="text" name="nik" id="admin-edit-nik" class="modal-input">
                </div>
                <div class="modal-field">
                    <label>Kategori Pemustaka</label>
                    <select name="category" id="admin-edit-category" class="modal-select">
                        <option value="mahasiswa">Mahasiswa</option>
                        <option value="umum">Masyarakat Umum</option>
                        <option value="dosen">Dosen / Peneliti</option>
                        <option value="peneliti">Peneliti Tamu</option>
                    </select>
                </div>
                <div class="modal-field modal-form-full">
                    <label>Alamat Domisili</label>
                    <input type="text" name="address" id="admin-edit-address" class="modal-input">
                </div>
            </div>
            <div class="super-modal-footer">
                <button type="button" class="btn-member-outline" onclick="closeModal('modal-admin-edit-member')">Batal</button>
                <button type="submit" class="btn-member-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function inspectAdminMember(m) {
        const setText = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
        setText('admin-detail-avatar', m.avatar || 'AG');
        setText('admin-detail-name', m.name || '-');
        setText('admin-detail-meta', 'ID: ' + (m.nia || '-') + ' • Terdaftar ' + (m.reg_date || '-'));
        setText('admin-detail-status', m.status_label || 'Aktif');
        setText('admin-detail-email', m.email || '-');
        setText('admin-detail-phone', m.phone || '-');
        setText('admin-detail-address', m.address || 'Belum dilengkapi');
        setText('admin-detail-valid', m.valid_until || '-');
        setText('admin-detail-quota', (m.active_loans_count || 0) + ' / ' + (m.borrow_quota || 3) + ' Eksemplar Terpakai');
        const extForm = document.getElementById('admin-extend-form');
        if (extForm) {
            extForm.action = '{{ url("admin/member") }}/' + encodeURIComponent(m.target_id || m.nia) + '/extend';
        }
    }

    function openAdminEditMember(m) {
        document.getElementById('admin-edit-db-id').value = m.db_id || '';
        document.getElementById('admin-edit-nia').value = m.nia || '';
        document.getElementById('admin-edit-name').value = m.name || '';
        document.getElementById('admin-edit-email').value = m.email || '';
        document.getElementById('admin-edit-phone').value = m.phone || '';
        document.getElementById('admin-edit-nik').value = m.nik_raw || '';
        document.getElementById('admin-edit-category').value = m.category || 'umum';
        document.getElementById('admin-edit-address').value = (m.address && m.address !== 'Belum dilengkapi') ? m.address : '';
        openModal('modal-admin-edit-member');
    }
</script>

{{-- Modal impor anggota: unggah → validasi pratinjau → simpan baris valid. --}}
<div class="super-modal-overlay member-import-modal" id="member-import-modal" role="dialog" aria-modal="true" aria-labelledby="member-import-title" onclick="if(event.target === this) closeModal('member-import-modal')">
    <div class="super-modal-content super-modal-lg">
        <div class="super-modal-header">
            <div>
                <h3 class="super-modal-title" id="member-import-title"><x-icon name="upload"/> Import Data Anggota</h3>
                <p class="super-modal-sub">Unggah CSV atau Excel (.xlsx), periksa hasil validasi, lalu simpan anggota yang valid.</p>
            </div>
            <button type="button" class="super-modal-close" aria-label="Tutup" onclick="closeModal('member-import-modal')">&times;</button>
        </div>

        @if(session('import_error'))
            <div class="member-import-alert member-import-alert-error" role="alert"><x-icon name="triangle-alert"/> {{ session('import_error') }}</div>
        @endif

        @if(! $pendingImport)
            <form method="POST" action="{{ route('members.import.preview') }}" enctype="multipart/form-data" id="member-import-upload-form">
                @csrf
                <label for="member-import-file" class="member-import-dropzone" id="member-import-dropzone">
                    <x-icon name="upload" size="28"/>
                    <strong>Pilih atau tarik berkas ke sini</strong>
                    <span>Format didukung: CSV dan Excel (.xlsx) · Maksimal 5 MB · Maksimal 500 baris data</span>
                    <span class="member-import-file-name" id="member-import-file-name">Belum ada berkas dipilih</span>
                    <input id="member-import-file" name="file" type="file" accept=".csv,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" required>
                </label>
                @error('file')
                    <p class="member-import-field-error">{{ $message }}</p>
                @enderror

                <div class="member-import-template-note">
                    <x-icon name="file-text"/>
                    <span>Kolom wajib: <b>nama</b> dan <b>nik</b>. Kolom opsional: email, telepon, kategori, alamat.</span>
                    <a href="{{ route('members.import.template') }}">Unduh templat CSV</a>
                </div>

                <div class="super-modal-footer">
                    <button type="button" class="btn-member-outline" onclick="closeModal('member-import-modal')">Batal</button>
                    <button type="submit" class="btn-member-primary"><x-icon name="search"/> Validasi &amp; Pratinjau</button>
                </div>
            </form>
        @else
            @php($summary = $pendingImport['summary'])
            <div class="member-import-file-header">
                <div><x-icon name="file-text"/><span><b>{{ $pendingImport['filename'] }}</b><small>{{ $summary['total'] }} baris data dibaca</small></span></div>
                <form method="POST" action="{{ route('members.import.cancel') }}">@csrf<button class="member-import-link-button" type="submit">Ganti berkas</button></form>
            </div>

            @if(! empty($pendingImport['truncated']))
                <div class="member-import-alert member-import-alert-warning"><x-icon name="triangle-alert"/> Berkas berisi lebih dari 500 baris. Hanya 500 baris pertama yang ditampilkan dan dapat diimpor.</div>
            @endif

            <div class="member-import-summary" aria-label="Ringkasan validasi impor">
                <div><strong>{{ $summary['total'] }}</strong><span>Total Dibaca</span></div>
                <div class="is-valid"><strong>{{ $summary['valid'] }}</strong><span>Siap Diimpor</span></div>
                <div class="is-duplicate"><strong>{{ $summary['duplicate'] }}</strong><span>Duplikat</span></div>
                <div class="is-invalid"><strong>{{ $summary['invalid'] }}</strong><span>Perlu Diperbaiki</span></div>
            </div>

            <form method="POST" action="{{ route('members.import.store') }}" id="member-import-confirm-form">
                @csrf
                <div class="member-import-preview-header">
                    <span>Centang anggota yang ingin disimpan</span>
                    <label><input type="checkbox" id="member-import-select-all" checked> Pilih semua yang valid</label>
                </div>
                <div class="member-import-preview-table-wrap">
                    <table class="member-import-preview-table">
                        <thead><tr><th>Pilih</th><th>Baris</th><th>Nama</th><th>NIK</th><th>Kontak &amp; Kategori</th><th>Status Validasi</th></tr></thead>
                        <tbody>
                            @foreach($pendingImport['rows'] as $index => $row)
                                @php($isValid = $row['status'] === 'valid')
                                <tr class="member-import-row-{{ $row['status'] }}">
                                    <td>
                                        @if($isValid)
                                            <input class="member-import-row-check" type="checkbox" name="rows[]" value="{{ $index }}" checked aria-label="Pilih baris {{ $row['line'] }}">
                                        @else
                                            <span class="member-import-unavailable">—</span>
                                        @endif
                                    </td>
                                    <td>{{ $row['line'] }}</td>
                                    <td><b>{{ $row['data']['name'] ?: '—' }}</b></td>
                                    <td>{{ $row['data']['nik'] ?: '—' }}</td>
                                    <td><span>{{ $row['data']['email'] ?: 'Tanpa email' }}</span><small>{{ $row['data']['phone'] ?: 'Tanpa telepon' }} · {{ $row['data']['category'] }}</small></td>
                                    <td>
                                        <span class="member-import-status member-import-status-{{ $row['status'] }}">
                                            @if($row['status'] === 'valid') <x-icon name="circle-check"/> Siap diimpor
                                            @elseif($row['status'] === 'duplicate') <x-icon name="refresh"/> Duplikat
                                            @else <x-icon name="triangle-alert"/> Tidak valid
                                            @endif
                                        </span>
                                        <small>{{ implode(' · ', $row['notes']) }}</small>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @error('rows')
                    <p class="member-import-field-error">{{ $message }}</p>
                @enderror

                <div class="super-modal-footer member-import-confirm-footer">
                    <a href="{{ route('members.import.errors') }}" class="btn-member-outline"><x-icon name="download"/> Unduh Laporan Galat</a>
                    <div>
                        <button type="button" class="btn-member-outline" onclick="closeModal('member-import-modal')">Simpan Nanti</button>
                        <button type="submit" class="btn-member-primary" {{ $summary['valid'] === 0 ? 'disabled' : '' }}><x-icon name="check"/> Simpan <span id="member-import-selected-count">{{ $summary['valid'] }}</span> Anggota</button>
                    </div>
                </div>
            </form>
        @endif
    </div>
</div>

@if($importResult)
<div class="super-modal-overlay member-import-modal" id="member-import-result-modal" role="dialog" aria-modal="true" aria-labelledby="member-import-result-title" onclick="if(event.target === this) closeModal('member-import-result-modal')">
    <div class="super-modal-content">
        <div class="member-import-result-icon"><x-icon name="circle-check" size="34"/></div>
        <h3 class="super-modal-title" id="member-import-result-title">Impor Berhasil Diselesaikan</h3>
        <p class="super-modal-sub">{{ $importResult['imported'] }} anggota dari <b>{{ $importResult['filename'] }}</b> telah ditambahkan ke direktori dan bisa langsung digunakan untuk login.</p>
        @if($importResult['skipped'] > 0)
            <div class="member-import-alert member-import-alert-warning"><x-icon name="triangle-alert"/> {{ $importResult['skipped'] }} data dilewati karena NIK sudah terdaftar saat proses penyimpanan.</div>
        @endif
        <div class="member-import-created-list">
            @foreach(array_slice($importResult['members'], 0, 5) as $member)
                <div><span>{{ $member['name'] }}</span><b>{{ $member['id'] }}</b></div>
            @endforeach
            @if(count($importResult['members']) > 5)
                <small>dan {{ count($importResult['members']) - 5 }} anggota lainnya.</small>
            @endif
        </div>
        <div class="super-modal-footer"><button type="button" class="btn-member-primary" onclick="closeModal('member-import-result-modal')">Selesai</button></div>
    </div>
</div>
@endif

<script>
    (function () {
        const importModal = document.getElementById('member-import-modal');
        const shouldOpenImport = @json((bool) $pendingImport || session('import_error') || $errors->has('file') || $errors->has('rows'));
        if (shouldOpenImport && importModal) {
            window.addEventListener('DOMContentLoaded', () => openModal('member-import-modal'), { once: true });
        }

        const resultModal = document.getElementById('member-import-result-modal');
        if (resultModal) {
            window.addEventListener('DOMContentLoaded', () => openModal('member-import-result-modal'), { once: true });
        }

        const input = document.getElementById('member-import-file');
        const fileName = document.getElementById('member-import-file-name');
        const dropzone = document.getElementById('member-import-dropzone');
        if (input && fileName) {
            input.addEventListener('change', () => { fileName.textContent = input.files[0] ? input.files[0].name : 'Belum ada berkas dipilih'; });
            ['dragenter', 'dragover'].forEach(eventName => dropzone.addEventListener(eventName, event => { event.preventDefault(); dropzone.classList.add('is-dragging'); }));
            ['dragleave', 'drop'].forEach(eventName => dropzone.addEventListener(eventName, event => { event.preventDefault(); dropzone.classList.remove('is-dragging'); }));
            dropzone.addEventListener('drop', event => { if (event.dataTransfer.files.length) { input.files = event.dataTransfer.files; input.dispatchEvent(new Event('change')); } });
        }

        const selectAll = document.getElementById('member-import-select-all');
        const rowChecks = document.querySelectorAll('.member-import-row-check');
        const count = document.getElementById('member-import-selected-count');
        const updateCount = () => {
            const selected = [...rowChecks].filter(check => check.checked).length;
            if (count) count.textContent = selected;
            if (selectAll) selectAll.checked = selected === rowChecks.length && selected > 0;
        };
        if (selectAll) selectAll.addEventListener('change', () => { rowChecks.forEach(check => { check.checked = selectAll.checked; }); updateCount(); });
        rowChecks.forEach(check => check.addEventListener('change', updateCount));
    }());
</script>
@endif
