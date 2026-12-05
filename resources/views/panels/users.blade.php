{{--
    Super Admin: Kelola Akun & Otorisasi Hak Akses Pengguna
    Figma Prototype Node: 149-6777
    INOVEXA Library Management System
--}}

@php
    $uMgmt = $userManagement ?? null;
    $uPaginator = $uMgmt['paginator'] ?? null;
    $uStats = $uMgmt['stats'] ?? [
        'total' => count($lib->users),
        'super' => count(array_filter($lib->users, fn ($u) => ($u['role_code'] ?? '') === 'super')),
        'admin' => count(array_filter($lib->users, fn ($u) => ($u['role_code'] ?? '') === 'admin')),
        'member' => count(array_filter($lib->users, fn ($u) => ($u['role_code'] ?? '') === 'member')),
        'active' => count(array_filter($lib->users, fn ($u) => ! empty($u['on']))),
        'suspended' => count(array_filter($lib->users, fn ($u) => empty($u['on']))),
        'pending_verify' => 0,
    ];
    $uFilters = $uMgmt['filters'] ?? ['q' => '', 'role' => 'all', 'status' => 'all', 'per_page' => 5];
    $sourceUsers = $uMgmt['rows'] ?? $lib->users;

    $mappedAccounts = [];
    foreach ($sourceUsers as $idx => $lu) {
        $roleCode = $lu['role_code'] ?? ($lu['category'] ?? 'member');
        $initials = $lu['avatar'] ?? mb_strtoupper(mb_substr($lu['n'], 0, 2));
        $isRoot = $roleCode === 'super';
        $isAdmin = $roleCode === 'admin';

        $roleIcon = match ($roleCode) {
            'super' => '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
            'admin' => '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>',
            default => '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>',
        };

        $mappedAccounts[] = [
            'db_id' => $lu['db_id'] ?? null,
            'name' => $lu['n'],
            'is_you' => ! empty($lu['is_you']) || (session('user')['n'] ?? '') === $lu['n'],
            'email' => $lu['email'] ?? ($lu['i'].'@inovexa.id'),
            'phone' => $lu['phone'] ?? '+62 812-0000-0000',
            'id_code' => $lu['i'],
            'role' => $lu['r'] ?? ($isRoot ? 'Super Admin (Root)' : ($isAdmin ? 'Admin Pegawai' : 'Anggota Pemustaka')),
            'role_code' => $roleCode,
            'role_badge_class' => $isRoot ? 'role-badge-root' : ($isAdmin ? 'role-badge-dark' : 'role-badge-muted'),
            'role_icon' => $roleIcon,
            'role_sub' => $lu['role_sub'] ?? ($isRoot ? 'Full Otoritas Arsitektur' : ($isAdmin ? 'Sirkulasi & Denda (R/W)' : 'OPAC & Pinjam Mandiri')),
            'sec_main' => $lu['sec_main'] ?? ($isRoot ? 'Hardware Key FIDO2' : ($isAdmin ? 'Authenticator App' : 'Standard Auth')),
            'sec_icon' => $lu['sec_icon'] ?? ($isRoot ? 'key' : ($isAdmin ? 'phone' : 'lock')),
            'sec_sub' => $lu['sec_sub'] ?? ($isRoot ? 'Sesi Aktif Sekarang' : 'Terdaftar di DB'),
            'sec_warn' => ! empty($lu['sec_warn']),
            'avatar' => $initials,
            'avatar_class' => $lu['avatar_class'] ?? ($isRoot ? 'user-avatar-dark' : ''),
            'selected' => false,
            'category' => $roleCode,
            'root_level' => $lu['root_level'] ?? ($isRoot ? 'LEVEL 0: ROOT' : ($isAdmin ? 'LEVEL 1: ADMIN' : 'LEVEL 3: PEMUSTAKA')),
            'auth_type' => $lu['auth_type'] ?? ($isRoot ? 'FIDO2 / Hardware Security Key' : ($isAdmin ? 'Authenticator App' : 'Standard Auth')),
            'is_active' => ! empty($lu['on']),
            'lib_index' => $idx,
        ];
    }
    $firstInspect = $mappedAccounts[0] ?? null;
@endphp

<div class="super-users-page">

    {{-- Breadcrumb persis Figma --}}
    <div class="super-users-breadcrumb">
        <a href="{{ route('dashboard', 'ov') }}" class="super-users-bread-link">Dashboard Super Admin</a>
        <span class="super-users-bread-sep"><x-icon name="chevron-right"/></span>
        <span class="super-users-bread-current">Kelola Akun &amp; Hak Akses</span>
    </div>

    {{-- Page Header --}}
    <div class="super-users-header">
        <div class="super-users-header-left">
            <h1 class="super-users-title">Kelola Akun &amp; Otorisasi Hak Akses Pengguna</h1>
            <p class="super-users-desc">
                Pusat kendali hierarki kredensial, manajemen multi-faktor, kebijakan otentikasi SSO, serta konfigurasi matriks peran RBAC (Role-Based Access Control) seluruh ekosistem Inovexa.
            </p>
        </div>
        <div class="super-users-header-actions">
            <button type="button" class="btn-users-primary" onclick="openModal('modal-create-account')">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/></svg>
                <span>+ Buat Akun Baru</span>
            </button>
            <button type="button" class="btn-users-outline" onclick="openModal('modal-rbac-matrix')">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
                <span>Matriks Kebijakan RBAC</span>
            </button>
            <button type="button" class="btn-users-outline" onclick="window.location='{{ route('super.export.users') }}'">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span>Ekspor .CSV</span>
            </button>
        </div>
    </div>

    {{-- 4 Stat Cards Row --}}
    <div class="super-users-stats-grid">
        {{-- Card 1: Total Akun --}}
        <div class="super-users-stat-card">
            <div class="super-users-stat-top">
                <div class="stat-card-icon stat-icon-gray">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
                <span class="stat-badge stat-badge-green">Basis Data Live</span>
            </div>
            <div class="super-users-stat-label">TOTAL AKUN TERDAFTAR</div>
            <div class="super-users-stat-main">
                <span class="super-users-stat-val">{{ number_format($uStats['total'], 0, ',', '.') }}</span>
                <span class="super-users-stat-unit">Kredensial</span>
            </div>
            <div class="super-users-stat-sub">
                <span>{{ $uStats['super'] }} Super Admin &bull; {{ $uStats['admin'] }} Staf &bull; {{ $uStats['member'] }} Anggota</span>
            </div>
        </div>

        {{-- Card 2: Status Akses Aktif --}}
        <div class="super-users-stat-card">
            <div class="super-users-stat-top">
                <div class="stat-card-icon stat-icon-mint">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/></svg>
                </div>
                <span class="stat-badge stat-badge-gray">{{ $uStats['total'] > 0 ? round(($uStats['active'] / $uStats['total']) * 100, 1) : 100 }}% Aktif</span>
            </div>
            <div class="super-users-stat-label">STATUS AKSES AKTIF</div>
            <div class="super-users-stat-main">
                <span class="super-users-stat-val">{{ number_format($uStats['active'], 0, ',', '.') }}</span>
                <span class="super-users-stat-unit">Terverifikasi</span>
            </div>
            <div class="super-users-stat-sub super-users-stat-sub-split">
                <span>{{ $uStats['pending_verify'] }} Verifikasi KTM</span>
                <span>&bull;</span>
                <span class="stat-suspend-label"><span class="dot-red"></span> {{ $uStats['suspended'] }} Suspend</span>
            </div>
        </div>

        {{-- Card 3: Sesi Login Aktif --}}
        <div class="super-users-stat-card">
            <div class="super-users-stat-top">
                <div class="stat-card-icon stat-icon-gray">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                </div>
                <span class="stat-badge stat-badge-token"><span class="dot-orange"></span> Live Token</span>
            </div>
            <div class="super-users-stat-label">SESI LOGIN AKTIF</div>
            <div class="super-users-stat-main">
                <span class="super-users-stat-val">184</span>
                <span class="super-users-stat-unit">Perangkat</span>
            </div>
            <div class="super-users-stat-sub">
                <span>Multi-device active • 0 Anomali IP</span>
            </div>
        </div>

        {{-- Card 4: Integritas RBAC --}}
        <div class="super-users-stat-card">
            <div class="super-users-stat-top">
                <div class="stat-card-icon stat-icon-gray">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                </div>
                <span class="stat-badge stat-badge-dark">v2.4 Active</span>
            </div>
            <div class="super-users-stat-label">INTEGRITAS RBAC</div>
            <div class="super-users-stat-main">
                <span class="super-users-stat-val">Optimal</span>
                <span class="super-users-stat-unit">2FA On</span>
            </div>
            <div class="super-users-stat-sub">
                <span>Kebijakan 2FA Staf Wajib • Enkripsi SHA-256</span>
            </div>
        </div>
    </div>

    {{-- Two Column Layout --}}
    <div class="super-users-body">

        {{-- Kolom Kiri: Tabel & Kontrol Akun --}}
        <div class="super-users-main-col">

            @if($errors->any())
                <div style="background:#fee2e2;color:#b91c1c;border:1px solid #fecaca;padding:10px 14px;border-radius:8px;font-size:12px;margin-bottom:12px">
                    <x-icon name="triangle-alert" size="14"/> {{ $errors->first() }}
                </div>
            @endif

            {{-- Tabs Filter Peran --}}
            <div class="super-users-tabs">
                <a href="{{ route('dashboard', ['menu' => 'users', 'role' => 'all', 'q' => $uFilters['q'], 'status' => $uFilters['status']]) }}" class="users-tab-pill {{ $uFilters['role'] === 'all' ? 'active' : '' }}" style="text-decoration:none">Semua Pengguna ({{ $uStats['total'] }})</a>
                <a href="{{ route('dashboard', ['menu' => 'users', 'role' => 'super', 'q' => $uFilters['q'], 'status' => $uFilters['status']]) }}" class="users-tab-pill {{ $uFilters['role'] === 'super' ? 'active' : '' }}" style="text-decoration:none">Super Admin ({{ $uStats['super'] }})</a>
                <a href="{{ route('dashboard', ['menu' => 'users', 'role' => 'admin', 'q' => $uFilters['q'], 'status' => $uFilters['status']]) }}" class="users-tab-pill {{ $uFilters['role'] === 'admin' ? 'active' : '' }}" style="text-decoration:none">Admin Pegawai &amp; Staf ({{ $uStats['admin'] }})</a>
                <a href="{{ route('dashboard', ['menu' => 'users', 'role' => 'member', 'q' => $uFilters['q'], 'status' => $uFilters['status']]) }}" class="users-tab-pill {{ $uFilters['role'] === 'member' ? 'active' : '' }}" style="text-decoration:none">Anggota Pemustaka ({{ $uStats['member'] }})</a>
            </div>

            {{-- Search & Filter Toolbar --}}
            <form method="GET" action="{{ route('dashboard', 'users') }}" id="users-filter-form" class="super-users-toolbar">
                <input type="hidden" name="per_page" value="{{ $uFilters['per_page'] }}">
                <div class="super-users-search-box">
                    <span class="super-users-search-icon"><x-icon name="search"/></span>
                    <input type="text" name="q" id="user-search-input" value="{{ $uFilters['q'] }}" class="super-users-search-input" placeholder="Cari berdasarkan nama, email SSO, NIP, NIA...">
                </div>
                <select name="status" id="user-status-filter" class="super-users-select" onchange="this.form.submit()">
                    <option value="all" {{ $uFilters['status'] === 'all' ? 'selected' : '' }}>Status Akun: Semua</option>
                    <option value="active" {{ $uFilters['status'] === 'active' ? 'selected' : '' }}>Aktif</option>
                    <option value="suspended" {{ in_array($uFilters['status'], ['suspended', 'inactive', 'suspend']) ? 'selected' : '' }}>Nonaktif / Suspend</option>
                </select>
                <select name="role" id="user-authority-filter" class="super-users-select" onchange="this.form.submit()">
                    <option value="all" {{ $uFilters['role'] === 'all' ? 'selected' : '' }}>Tingkat Otoritas: Semua</option>
                    <option value="super" {{ $uFilters['role'] === 'super' ? 'selected' : '' }}>Root (Super Admin)</option>
                    <option value="admin" {{ $uFilters['role'] === 'admin' ? 'selected' : '' }}>Admin Pegawai &amp; Staf</option>
                    <option value="member" {{ $uFilters['role'] === 'member' ? 'selected' : '' }}>Pemustaka / Anggota</option>
                </select>
                <button type="submit" class="btn-users-outline" style="padding:7px 14px">Cari</button>
                @if($uFilters['q'] !== '' || $uFilters['role'] !== 'all' || $uFilters['status'] !== 'all')
                    <a href="{{ route('dashboard', 'users') }}" class="btn-users-outline" style="text-decoration:none;padding:7px 12px">Reset</a>
                @endif
            </form>

            {{-- Batch Action Bar (Akun Terpilih) --}}
            <form method="POST" action="{{ route('super.user.bulk') }}" id="bulk-users-form" class="super-users-bulkbar">
                @csrf
                <input type="hidden" name="action" id="bulk-users-action" value="">
                <div id="bulk-users-inputs"></div>
                <div class="super-users-bulk-info">
                    <span class="bulk-check-box"><x-icon name="check"/></span>
                    <span id="bulk-selected-count">0 Akun Terpilih</span>
                </div>
                <div class="super-users-bulk-actions">
                    <button type="button" class="btn-bulk-action" onclick="submitBulkUsers('activate')">
                        <span><x-icon name="check"/></span> Aktifkan
                    </button>
                    <button type="button" class="btn-bulk-action" onclick="submitBulkUsers('reset_password')">
                        <span><x-icon name="refresh"/></span> Reset Sandi
                    </button>
                    <button type="button" class="btn-bulk-danger" onclick="submitBulkUsers('suspend')">
                        <span><x-icon name="ban"/></span> Tangguhkan
                    </button>
                </div>
            </form>

            {{-- Tabel Data Pengguna --}}
            <div class="super-users-table-card">
                <table class="super-users-table" id="users-table">
                    <thead>
                        <tr>
                            <th style="width: 38%">
                                <div style="display:flex;align-items:center;gap:10px">
                                    <input type="checkbox" id="check-all-users" class="user-checkbox" onchange="toggleSelectAllUsers(this)">
                                    <span>PENGGUNA &amp; IDENTITAS</span>
                                </div>
                            </th>
                            <th style="width: 24%">PERAN &amp; LEVEL HAK AKSES</th>
                            <th style="width: 18%">KEAMANAN &amp; 2FA</th>
                            <th style="width: 20%;text-align:right">STATUS &amp; AKSI</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($mappedAccounts as $idx => $row)
                        @php
                            $rowSelected = $row['selected'] ?? false;
                            $isActive = $row['is_active'];
                            $targetKey = $row['db_id'] ?? $row['id_code'];
                        @endphp
                        <tr class="user-row {{ $idx === 0 ? 'selected-row' : '' }}"
                            data-category="{{ $row['category'] }}"
                            data-status="{{ $isActive ? 'active' : 'inactive' }}"
                            data-name="{{ strtolower($row['name']) }}"
                            data-email="{{ strtolower($row['email']) }}"
                            data-id="{{ strtolower($row['id_code']) }}"
                            onclick="inspectUser('{{ addslashes($row['name']) }}', '{{ addslashes($row['role']) }}', '{{ addslashes($row['id_code']) }}', '{{ addslashes($row['avatar']) }}', '{{ addslashes($row['root_level']) }}', '{{ addslashes($row['auth_type']) }}', '{{ $targetKey }}')">
                            
                            {{-- Kolom Identitas --}}
                            <td>
                                <div class="col-identity">
                                    <input type="checkbox" class="user-checkbox row-select-box" value="{{ $row['db_id'] ?? '' }}" onclick="event.stopPropagation(); updateSelectedCount();">
                                    <div class="user-avatar-circle {{ $row['avatar_class'] }}">
                                        <span>{{ $row['avatar'] }}</span>
                                    </div>
                                    <div class="user-identity-meta">
                                        <div class="user-name-line">
                                            <span class="user-name">{{ $row['name'] }}</span>
                                            @if(!empty($row['is_you']))
                                                <span class="badge-you">YOU</span>
                                            @endif
                                        </div>
                                        <span class="user-subtext">{{ $row['email'] }} &bull; {{ $row['id_code'] }}</span>
                                    </div>
                                </div>
                            </td>

                            {{-- Kolom Peran & Hak Akses --}}
                            <td>
                                <div class="col-role">
                                    <span class="role-badge {{ $row['role_badge_class'] }}">
                                        {!! $row['role_icon'] !!}
                                        <span>{{ $row['role'] }}</span>
                                    </span>
                                    <span class="role-subtext">{{ $row['role_sub'] }}</span>
                                </div>
                            </td>

                            {{-- Kolom Keamanan & 2FA --}}
                            <td>
                                <div class="col-security">
                                    <span class="sec-status {{ $row['sec_warn'] ? 'sec-warning' : '' }}">
                                        @if($row['sec_icon'] === 'key')
                                            <x-icon name="key-round" size="13"/>
                                        @elseif($row['sec_icon'] === 'phone')
                                            <x-icon name="smartphone" size="13"/>
                                        @elseif($row['sec_icon'] === 'warn')
                                            <x-icon name="triangle-alert" size="13"/>
                                        @else
                                            <x-icon name="lock" size="13"/>
                                        @endif
                                        <span>{{ $row['sec_main'] }}</span>
                                    </span>
                                    <span class="sec-subtext {{ $row['sec_warn'] ? 'sec-subtext-warn' : '' }}">{{ $row['sec_sub'] }}</span>
                                </div>
                            </td>

                            {{-- Kolom Status & Aksi --}}
                            <td style="text-align:right" onclick="event.stopPropagation()">
                                <div style="display:inline-flex;align-items:center;gap:6px">
                                    <form action="{{ route('super.user.toggle', $targetKey) }}" method="POST" style="display:inline;margin:0">
                                        @csrf
                                        <button type="submit" style="background:none;border:none;cursor:pointer;padding:0" title="Klik untuk ubah status aktif/nonaktif">
                                            @if($isActive)
                                                <span class="status-pill-active" style="padding:3px 7px;border-radius:12px;font-size:10.5px;font-weight:700">&bull; Aktif</span>
                                            @else
                                                <span class="status-pill-pending" style="background:#fee2e2;color:#dc2626;padding:3px 7px;border-radius:12px;font-size:10.5px;font-weight:700">&bull; Nonaktif</span>
                                            @endif
                                        </button>
                                    </form>
                                    <button type="button" class="btn-bulk-action" style="padding:4px 8px;font-size:11px;background:#f1f5f9;border:1px solid #cbd5e1;border-radius:6px;cursor:pointer;display:inline-flex;align-items:center;gap:4px" onclick="openEditUserModal('{{ $row['db_id'] ?? '' }}', '{{ addslashes($row['id_code']) }}', '{{ addslashes($row['name']) }}', '{{ addslashes($row['email']) }}', '{{ addslashes($row['phone'] ?? '') }}', '{{ addslashes($row['category']) }}', '{{ addslashes($row['auth_type']) }}', '{{ $isActive ? 'active' : 'suspended' }}')" title="Edit Akun">
                                        <x-icon name="pencil" size="12"/> Edit
                                    </button>
                                    @if(empty($row['is_you']) && $row['id_code'] !== 'SA-001')
                                    <form action="{{ route('super.user.delete', $targetKey) }}" method="POST" style="display:inline;margin:0" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun {{ addslashes($row['name']) }} ({{ $row['id_code'] }})?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-bulk-danger" style="padding:4px 7px;font-size:11px;background:#fee2e2;color:#dc2626;border:1px solid #fca5a5;border-radius:6px;cursor:pointer;display:inline-flex;align-items:center" title="Hapus Akun">
                                            <x-icon name="trash" size="12"/>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>

                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" style="text-align:center;padding:24px;color:#64748b">
                                Tidak ada data pengguna yang sesuai dengan pencarian atau filter.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>

                {{-- Pagination Footer Real --}}
                <div class="super-users-table-footer">
                    @if($uPaginator)
                        <span>Menampilkan {{ $uPaginator->firstItem() ?? 0 }}–{{ $uPaginator->lastItem() ?? 0 }} dari {{ $uPaginator->total() }} akun terdaftar (Halaman {{ $uPaginator->currentPage() }} / {{ $uPaginator->lastPage() }})</span>
                        <div class="super-users-pagination">
                            @if($uPaginator->onFirstPage())
                                <span class="btn-page" style="opacity:.45;pointer-events:none"><x-icon name="chevron-left"/></span>
                            @else
                                <a href="{{ $uPaginator->previousPageUrl() }}" class="btn-page" style="text-decoration:none;display:inline-flex;align-items:center;justify-content:center" aria-label="Halaman Sebelumnya"><x-icon name="chevron-left"/></a>
                            @endif

                            @for($p = 1; $p <= $uPaginator->lastPage(); $p++)
                                <a href="{{ $uPaginator->url($p) }}" class="btn-page {{ $uPaginator->currentPage() === $p ? 'active' : '' }}" style="text-decoration:none;display:inline-flex;align-items:center;justify-content:center">{{ $p }}</a>
                            @endfor

                            @if($uPaginator->hasMorePages())
                                <a href="{{ $uPaginator->nextPageUrl() }}" class="btn-page" style="text-decoration:none;display:inline-flex;align-items:center;justify-content:center" aria-label="Halaman Berikutnya"><x-icon name="chevron-right"/></a>
                            @else
                                <span class="btn-page" style="opacity:.45;pointer-events:none"><x-icon name="chevron-right"/></span>
                            @endif
                        </div>
                    @else
                        <span>Menampilkan {{ count($mappedAccounts) }} akun terdaftar</span>
                    @endif
                </div>
            </div>

        </div>

        {{-- Kolom Kanan: Inspeksi Hak Akses & Matriks RBAC --}}
        <div class="super-users-sidebar-col">

            {{-- Widget 1: Inspeksi Hak Akses --}}
            <div class="super-users-card">
                <div class="super-users-card-header">
                    <div class="super-users-card-title">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        <span>Inspeksi Hak Akses</span>
                    </div>
                    <span class="badge-root-level" id="inspect-root-level">LEVEL 0: ROOT</span>
                </div>

                {{-- User Profile Mini Box --}}
                <div class="sidebar-user-box">
                    <div class="sidebar-user-avatar" id="inspect-avatar">{{ $firstInspect['avatar'] ?? 'AR' }}</div>
                    <div class="sidebar-user-info">
                        <span class="sidebar-user-name" id="inspect-name">{{ $firstInspect['name'] ?? 'Ari' }}</span>
                        <span class="sidebar-user-meta" id="inspect-role">{{ $firstInspect['role'] ?? 'Super Admin' }}</span>
                        <span class="sidebar-user-meta" id="inspect-id">Kredensial {{ $firstInspect['id_code'] ?? 'SA-001' }}</span>
                        <span class="sidebar-user-2fa" id="inspect-auth">({{ $firstInspect['auth_type'] ?? 'Hardware Key FIDO2' }})</span>
                    </div>
                </div>

                <div class="sidebar-section-title">Kewenangan Modul Sistem:</div>

                {{-- 4 Permissions --}}
                <div class="permission-list">
                    <div class="permission-item">
                        <div class="permission-left">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                            <span>Kelola Akun &amp; Hak Akses (RBAC)</span>
                        </div>
                        <span class="permission-badge">Full R/W</span>
                    </div>

                    <div class="permission-item">
                        <div class="permission-left">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                            <span>Backup &amp; Restore Basis Data</span>
                        </div>
                        <span class="permission-badge">Root Cmd</span>
                    </div>

                    <div class="permission-item">
                        <div class="permission-left">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                            <span>Bypass Kuota &amp; Batas Sirkulasi</span>
                        </div>
                        <span class="permission-badge">Diizinkan</span>
                    </div>

                    <div class="permission-item">
                        <div class="permission-left">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                            <span>Penghapusan Eksemplar Permanen</span>
                        </div>
                        <span class="permission-badge">Diizinkan</span>
                    </div>
                </div>

                {{-- Action Buttons --}}
                <button type="button" class="btn-sidebar-primary" onclick="openModal('modal-rbac-matrix')">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                    <span>Ubah Konfigurasi Hak Akses</span>
                </button>

                <div class="sidebar-btn-row">
                    <form id="revoke-session-form" action="{{ route('super.user.revoke_session', $firstInspect['db_id'] ?? ($firstInspect['id_code'] ?? 'SA-001')) }}" method="POST" style="flex:1">
                        @csrf
                        <button type="submit" class="btn-sidebar-secondary" style="width:100%" onclick="return confirm('Cabut sesi aktif akun ini dari seluruh perangkat?')">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18.36 6.64a9 9 0 1 1-12.73 0"/><line x1="12" y1="2" x2="12" y2="12"/></svg>
                            <span>Cabut Sesi</span>
                        </button>
                    </form>
                    <a href="{{ route('dashboard', 'sys') }}" class="btn-sidebar-secondary" style="flex:1;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:6px">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        <span>Log Audit Akun</span>
                    </a>
                </div>
            </div>

            {{-- Widget 2: Matriks RBAC v2.4 --}}
            <div class="super-users-card">
                <div class="super-users-card-header">
                    <div class="super-users-card-title">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                        <span>Matriks RBAC v2.4</span>
                    </div>
                    <a href="javascript:void(0)" class="rbac-link-btn" onclick="openModal('modal-rbac-matrix')">Kelola Matriks</a>
                </div>

                <p class="rbac-desc">
                    Pemetaan hak istimewa operasional antarmuka menurut peran pengguna.
                </p>

                {{-- Mini Matrix Table --}}
                <div class="rbac-mini-table-box">
                    <table class="rbac-mini-table">
                        <thead>
                            <tr>
                                <th>PERAN</th>
                                <th>AKUN</th>
                                <th>SIRKULASI</th>
                                <th>E-LIBRARY</th>
                                <th>DB ROOT</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Super Admin</td>
                                <td>Full</td>
                                <td>Full</td>
                                <td>Full</td>
                                <td>Full</td>
                            </tr>
                            <tr>
                                <td>Admin Pegawai</td>
                                <td>View</td>
                                <td>R/W</td>
                                <td>R/W</td>
                                <td><span class="rbac-hyphen-red">-</span></td>
                            </tr>
                            <tr>
                                <td>Staf Inventaris</td>
                                <td>No</td>
                                <td>View</td>
                                <td>R/W</td>
                                <td><span class="rbac-hyphen-red">-</span></td>
                            </tr>
                            <tr>
                                <td>Pemustaka</td>
                                <td>Self</td>
                                <td>Pinjam</td>
                                <td>Baca</td>
                                <td><span class="rbac-hyphen-red">-</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <button type="button" class="btn-sidebar-outline-full" onclick="openModal('modal-custom-role')">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
                    <span>Definisikan Peran Kustom Baru</span>
                </button>
            </div>

        </div>

    </div>

</div>

{{-- MODAL 1: Tambah Akun Baru --}}
<div class="super-modal-overlay" id="modal-create-account" onclick="if(event.target === this) closeModal('modal-create-account')">
    <div class="super-modal-content">
        <div class="super-modal-header">
            <div>
                <h3 class="super-modal-title">Buat Akun Kredensial Baru</h3>
                <p class="super-modal-sub">Daftarkan staf baru atau pemustaka ke dalam basis otentikasi SSO Inovexa.</p>
            </div>
            <button type="button" class="super-modal-close" onclick="closeModal('modal-create-account')">&times;</button>
        </div>

        <form action="{{ route('super.user.create') }}" method="POST">
            @csrf
            <div class="modal-form-grid">
                <div class="modal-field modal-form-full">
                    <label>Nama Lengkap Akun</label>
                    <input type="text" name="name" class="modal-input" placeholder="Misal: Princess Anggita, M.Kom" required>
                </div>
                <div class="modal-field">
                    <label>Alamat Email SSO</label>
                    <input type="email" name="email" class="modal-input" placeholder="princess@inovexa.id" required>
                </div>
                <div class="modal-field">
                    <label>Nomor Induk / NIP / ID</label>
                    <input type="text" name="id_code" class="modal-input" placeholder="INX-ADM-2026-99" required>
                </div>
                <div class="modal-field">
                    <label>Peran &amp; Otoritas</label>
                    <select name="role" class="modal-select">
                        <option value="super">Super Admin (Root)</option>
                        <option value="admin" selected>Admin Pegawai &amp; Sirkulasi</option>
                        <option value="member">Anggota Pemustaka</option>
                    </select>
                </div>
                <div class="modal-field">
                    <label>Kebijakan Otentikasi 2FA</label>
                    <select name="auth_type" class="modal-select">
                        <option value="Hardware Key FIDO2">Wajib Hardware Key / FIDO2</option>
                        <option value="Authenticator App">Wajib Authenticator App (TOTP)</option>
                        <option value="Standard Auth">Standar Password + Email OTP</option>
                    </select>
                </div>
                <div class="modal-field modal-form-full">
                    <label>Kata Sandi Sementara</label>
                    <input type="password" name="password" class="modal-input" value="InovexaPass2026!" placeholder="Masukkan kata sandi" required>
                </div>
            </div>

            <div class="super-modal-footer">
                <button type="button" class="btn-users-outline" onclick="closeModal('modal-create-account')">Batal</button>
                <button type="submit" class="btn-users-primary">Simpan &amp; Terbitkan Akun</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL EDIT: Edit Data Akun --}}
<div class="super-modal-overlay" id="modal-edit-user" onclick="if(event.target === this) closeModal('modal-edit-user')">
    <div class="super-modal-content">
        <div class="super-modal-header">
            <div>
                <h3 class="super-modal-title">Edit Kredensial &amp; Otoritas Pengguna</h3>
                <p class="super-modal-sub">Perbarui informasi profil, hak otoritas, atau metode otentikasi akun.</p>
            </div>
            <button type="button" class="super-modal-close" onclick="closeModal('modal-edit-user')">&times;</button>
        </div>

        <form action="{{ route('super.user.update') }}" method="POST">
            @csrf
            <input type="hidden" name="user_id" id="edit-user-db-id">
            <input type="hidden" name="id_code" id="edit-user-code">
            <div class="modal-form-grid">
                <div class="modal-field modal-form-full">
                    <label>Nama Lengkap Akun</label>
                    <input type="text" name="name" id="edit-user-name" class="modal-input" required>
                </div>
                <div class="modal-field">
                    <label>Alamat Email SSO</label>
                    <input type="email" name="email" id="edit-user-email" class="modal-input" required>
                </div>
                <div class="modal-field">
                    <label>Nomor WhatsApp / Ponsel</label>
                    <input type="text" name="phone" id="edit-user-phone" class="modal-input">
                </div>
                <div class="modal-field">
                    <label>Peran &amp; Otoritas</label>
                    <select name="role" id="edit-user-role" class="modal-select">
                        <option value="super">Super Admin (Root)</option>
                        <option value="admin">Admin Pegawai &amp; Sirkulasi</option>
                        <option value="member">Anggota Pemustaka</option>
                    </select>
                </div>
                <div class="modal-field">
                    <label>Kebijakan Otentikasi 2FA</label>
                    <select name="auth_type" id="edit-user-auth" class="modal-select">
                        <option value="Hardware Key FIDO2">Wajib Hardware Key / FIDO2</option>
                        <option value="Authenticator App">Wajib Authenticator App (TOTP)</option>
                        <option value="Standard Auth">Standar Password + Email OTP</option>
                    </select>
                </div>
                <div class="modal-field">
                    <label>Status Akun</label>
                    <select name="status" id="edit-user-status" class="modal-select">
                        <option value="active">Aktif</option>
                        <option value="suspended">Nonaktif / Suspend</option>
                    </select>
                </div>
                <div class="modal-field">
                    <label>Reset Kata Sandi (Opsional)</label>
                    <input type="password" name="password" class="modal-input" placeholder="Biarkan kosong jika tidak diubah">
                </div>
            </div>

            <div class="super-modal-footer">
                <button type="button" class="btn-users-outline" onclick="closeModal('modal-edit-user')">Batal</button>
                <button type="submit" class="btn-users-primary">Simpan Perubahan Akun</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL 2: Matriks Kebijakan RBAC & Hak Akses Modul --}}
<div class="super-modal-overlay" id="modal-rbac-matrix" onclick="if(event.target === this) closeModal('modal-rbac-matrix')">
    <div class="super-modal-content super-modal-lg">
        <div class="super-modal-header">
            <div>
                <h3 class="super-modal-title">Konfigurasi Hak Akses &amp; Matriks Kebijakan RBAC</h3>
                <p class="super-modal-sub">Pemetaan hierarki otorisasi akses modul operasional untuk setiap peran pengguna.</p>
            </div>
            <button type="button" class="super-modal-close" onclick="closeModal('modal-rbac-matrix')">&times;</button>
        </div>

        <form action="{{ route('super.rbac.update') }}" method="POST">
            @csrf
            <div style="overflow-x:auto;margin-bottom:18px">
                <table style="width:100%;border-collapse:collapse;font-size:12px;text-align:left">
                    <thead>
                        <tr style="background:#f8fafc;border-bottom:1px solid #e2e8f0">
                            <th style="padding:10px;color:#64748b;font-size:10.5px">MODUL SISTEM</th>
                            <th style="padding:10px;text-align:center;color:#64748b;font-size:10.5px">SUPER ADMIN</th>
                            <th style="padding:10px;text-align:center;color:#64748b;font-size:10.5px">ADMIN PEGAWAI</th>
                            <th style="padding:10px;text-align:center;color:#64748b;font-size:10.5px">STAF INVENTARIS</th>
                            <th style="padding:10px;text-align:center;color:#64748b;font-size:10.5px">PEMUSTAKA</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr style="border-bottom:1px solid #f1f5f9">
                            <td style="padding:10px;font-weight:600">Kelola Akun &amp; Hak Akses (RBAC)</td>
                            <td style="padding:10px;text-align:center"><span style="background:#ecfdf5;color:#065f46;padding:2px 6px;border-radius:4px;font-weight:700;font-size:10px">Full R/W</span></td>
                            <td style="padding:10px;text-align:center"><span style="background:#f1f5f9;color:#475569;padding:2px 6px;border-radius:4px;font-weight:700;font-size:10px">Lihat Saja</span></td>
                            <td style="padding:10px;text-align:center;color:#ef4444;font-weight:bold">-</td>
                            <td style="padding:10px;text-align:center;color:#ef4444;font-weight:bold">-</td>
                        </tr>
                        <tr style="border-bottom:1px solid #f1f5f9">
                            <td style="padding:10px;font-weight:600">Backup &amp; Restore Basis Data</td>
                            <td style="padding:10px;text-align:center"><span style="background:#ecfdf5;color:#065f46;padding:2px 6px;border-radius:4px;font-weight:700;font-size:10px">Root Cmd</span></td>
                            <td style="padding:10px;text-align:center;color:#ef4444;font-weight:bold">-</td>
                            <td style="padding:10px;text-align:center;color:#ef4444;font-weight:bold">-</td>
                            <td style="padding:10px;text-align:center;color:#ef4444;font-weight:bold">-</td>
                        </tr>
                        <tr style="border-bottom:1px solid #f1f5f9">
                            <td style="padding:10px;font-weight:600">Sirkulasi Buku &amp; Denda</td>
                            <td style="padding:10px;text-align:center"><span style="background:#ecfdf5;color:#065f46;padding:2px 6px;border-radius:4px;font-weight:700;font-size:10px">Full R/W</span></td>
                            <td style="padding:10px;text-align:center"><span style="background:#ecfdf5;color:#065f46;padding:2px 6px;border-radius:4px;font-weight:700;font-size:10px">Full R/W</span></td>
                            <td style="padding:10px;text-align:center"><span style="background:#f1f5f9;color:#475569;padding:2px 6px;border-radius:4px;font-weight:700;font-size:10px">Lihat Saja</span></td>
                            <td style="padding:10px;text-align:center"><span style="background:#eff6ff;color:#1d4ed8;padding:2px 6px;border-radius:4px;font-weight:700;font-size:10px">Pinjam Mandiri</span></td>
                        </tr>
                        <tr style="border-bottom:1px solid #f1f5f9">
                            <td style="padding:10px;font-weight:600">Koleksi &amp; Eksemplar Buku</td>
                            <td style="padding:10px;text-align:center"><span style="background:#ecfdf5;color:#065f46;padding:2px 6px;border-radius:4px;font-weight:700;font-size:10px">Full R/W</span></td>
                            <td style="padding:10px;text-align:center"><span style="background:#ecfdf5;color:#065f46;padding:2px 6px;border-radius:4px;font-weight:700;font-size:10px">Full R/W</span></td>
                            <td style="padding:10px;text-align:center"><span style="background:#ecfdf5;color:#065f46;padding:2px 6px;border-radius:4px;font-weight:700;font-size:10px">Full R/W</span></td>
                            <td style="padding:10px;text-align:center"><span style="background:#f1f5f9;color:#475569;padding:2px 6px;border-radius:4px;font-weight:700;font-size:10px">Katalog OPAC</span></td>
                        </tr>
                        <tr style="border-bottom:1px solid #f1f5f9">
                            <td style="padding:10px;font-weight:600">Bypass Kuota Sirkulasi</td>
                            <td style="padding:10px;text-align:center"><span style="background:#ecfdf5;color:#065f46;padding:2px 6px;border-radius:4px;font-weight:700;font-size:10px">Diizinkan</span></td>
                            <td style="padding:10px;text-align:center"><span style="background:#ecfdf5;color:#065f46;padding:2px 6px;border-radius:4px;font-weight:700;font-size:10px">Diizinkan</span></td>
                            <td style="padding:10px;text-align:center;color:#ef4444;font-weight:bold">-</td>
                            <td style="padding:10px;text-align:center;color:#ef4444;font-weight:bold">-</td>
                        </tr>
                        <tr>
                            <td style="padding:10px;font-weight:600">Penghapusan Eksemplar Permanen</td>
                            <td style="padding:10px;text-align:center"><span style="background:#ecfdf5;color:#065f46;padding:2px 6px;border-radius:4px;font-weight:700;font-size:10px">Diizinkan</span></td>
                            <td style="padding:10px;text-align:center;color:#ef4444;font-weight:bold">-</td>
                            <td style="padding:10px;text-align:center;color:#ef4444;font-weight:bold">-</td>
                            <td style="padding:10px;text-align:center;color:#ef4444;font-weight:bold">-</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="super-modal-footer">
                <button type="button" class="btn-users-outline" onclick="closeModal('modal-rbac-matrix')">Tutup</button>
                <button type="submit" class="btn-users-primary">Terapkan Perubahan</button>
            </div>
        </form>
    </div>
</div>

{{-- MODAL 3: Definisikan Peran Kustom Baru --}}
<div class="super-modal-overlay" id="modal-custom-role" onclick="if(event.target === this) closeModal('modal-custom-role')">
    <div class="super-modal-content">
        <div class="super-modal-header">
            <div>
                <h3 class="super-modal-title">Definisikan Peran Kustom Baru</h3>
                <p class="super-modal-sub">Tambahkan peran baru dengan cakupan otoritas spesifik di dalam sistem perpustakaan.</p>
            </div>
            <button type="button" class="super-modal-close" onclick="closeModal('modal-custom-role')">&times;</button>
        </div>

        <form action="{{ route('super.role.create') }}" method="POST">
            @csrf
            <div class="modal-form-grid">
                <div class="modal-field modal-form-full">
                    <label>Nama Peran Kustom</label>
                    <input type="text" name="role_name" class="modal-input" placeholder="Misal: Kurator Naskah Kuno" required>
                </div>
                <div class="modal-field modal-form-full">
                    <label>Tingkat Tingkatan Hierarki (Level)</label>
                    <select name="hierarchy_level" class="modal-select">
                        <option value="1">Level 1 - Pengelola / Admin Operasional</option>
                        <option value="2">Level 2 - Staf / Petugas Teknis Lapangan</option>
                        <option value="3">Level 3 - Pemustaka Terverifikasi Khusus</option>
                    </select>
                </div>
                <div class="modal-field modal-form-full">
                    <label>Deskripsi Lingkup Tugas</label>
                    <textarea name="description" class="modal-input" rows="3" placeholder="Jelaskan batas kewenangan peran baru ini..."></textarea>
                </div>
            </div>

            <div class="super-modal-footer">
                <button type="button" class="btn-users-outline" onclick="closeModal('modal-custom-role')">Batal</button>
                <button type="submit" class="btn-users-primary">Simpan Peran Baru</button>
            </div>
        </form>
    </div>
</div>

{{-- Script Interaksi Frontend Khusus Halaman Kelola Akun --}}
<script>
    // Buka Modal Edit User
    function openEditUserModal(dbId, code, name, email, phone, role, authType, status) {
        const dbIdEl = document.getElementById('edit-user-db-id');
        if (dbIdEl) dbIdEl.value = dbId || '';
        document.getElementById('edit-user-code').value = code;
        document.getElementById('edit-user-name').value = name;
        document.getElementById('edit-user-email').value = email;
        document.getElementById('edit-user-phone').value = phone && phone !== '-' ? phone : '';
        if (role) document.getElementById('edit-user-role').value = role;
        if (authType) document.getElementById('edit-user-auth').value = authType;
        const stEl = document.getElementById('edit-user-status');
        if (stEl && status) stEl.value = status === 'active' ? 'active' : 'suspended';
        openModal('modal-edit-user');
    }

    function submitBulkUsers(action) {
        const checked = Array.from(document.querySelectorAll('.row-select-box:checked')).map(cb => cb.value).filter(Boolean);
        if (checked.length === 0) {
            toast('Pilih minimal satu akun dari tabel terlebih dahulu.');
            return;
        }
        if (action === 'suspend' && !confirm('Nonaktifkan seluruh akun yang dipilih?')) {
            return;
        }
        document.getElementById('bulk-users-action').value = action;
        const container = document.getElementById('bulk-users-inputs');
        container.innerHTML = '';
        checked.forEach(id => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'selected_ids[]';
            input.value = id;
            container.appendChild(input);
        });
        document.getElementById('bulk-users-form').submit();
    }

    // Checkbox Pilih Semua
    function toggleSelectAllUsers(master) {
        const boxes = document.querySelectorAll('.row-select-box');
        boxes.forEach(b => {
            b.checked = master.checked;
            const row = b.closest('tr');
            if (master.checked) {
                row.classList.add('selected-row');
            } else {
                row.classList.remove('selected-row');
            }
        });
        updateSelectedCount();
    }

    // Perbarui counter "X Akun Terpilih"
    function updateSelectedCount() {
        const checkedBoxes = document.querySelectorAll('.row-select-box:checked');
        const count = checkedBoxes.length;
        const counterEl = document.getElementById('bulk-selected-count');
        if (counterEl) {
            counterEl.textContent = count + ' Akun Terpilih';
        }

        document.querySelectorAll('.row-select-box').forEach(b => {
            const row = b.closest('tr');
            if (b.checked) {
                row.classList.add('selected-row');
            } else {
                row.classList.remove('selected-row');
            }
        });
    }

    // Klik Baris untuk Mengupdate Panel Inspeksi Hak Akses di Samping Kanan
    function inspectUser(name, role, idCode, avatar, rootLevel, authType, targetKey) {
        const nameEl = document.getElementById('inspect-name');
        const roleEl = document.getElementById('inspect-role');
        const idEl = document.getElementById('inspect-id');
        const avatarEl = document.getElementById('inspect-avatar');
        const levelEl = document.getElementById('inspect-root-level');
        const authEl = document.getElementById('inspect-auth');

        if (nameEl) nameEl.textContent = name;
        if (roleEl) roleEl.textContent = role;
        if (idEl) idEl.textContent = 'Kredensial ' + idCode;
        if (avatarEl) avatarEl.textContent = avatar;
        if (levelEl) levelEl.textContent = rootLevel;
        if (authEl) authEl.textContent = '(' + authType + ')';

        const revokeForm = document.getElementById('revoke-session-form');
        if (revokeForm) {
            revokeForm.action = '{{ url("super/user") }}/' + encodeURIComponent(targetKey || idCode) + '/revoke-session';
        }
    }

    // Ekspor CSV Data Akun
    function exportUsersCsv() {
        window.location.href = "{{ route('super.export.users') }}";
    }
</script>
