<?php

namespace App\Support;

use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class UserDirectory
{
    private const ROLE_NAMES = [
        'super' => 'Super Admin',
        'admin' => 'Admin Pegawai',
        'member' => 'Anggota',
    ];

    public static function available(): bool
    {
        try {
            return Schema::hasTable('users') && Schema::hasTable('roles');
        } catch (\Throwable) {
            return false;
        }
    }

    public static function roleId(string $roleCode): int
    {
        $roleName = self::ROLE_NAMES[$roleCode] ?? self::ROLE_NAMES['member'];
        $role = Role::firstOrCreate(['role_name' => $roleName]);

        return $role->id;
    }

    public static function roleCode(?User $user): string
    {
        if (! $user) {
            return 'member';
        }

        $roleName = mb_strtolower($user->role?->role_name ?? '');

        if (str_contains($roleName, 'super')) {
            return 'super';
        }

        if (str_contains($roleName, 'admin') || str_contains($roleName, 'librarian') || str_contains($roleName, 'pegawai')) {
            return 'admin';
        }

        return 'member';
    }

    public static function ensureCoreAccounts(): void
    {
        if (! self::available()) {
            return;
        }

        $superRoleId = self::roleId('super');
        $adminRoleId = self::roleId('admin');
        $memberRoleId = self::roleId('member');

        $alreadySeeded = Schema::hasTable('system_settings')
            && SystemSetting::get('core_accounts_seeded') === '1';

        if ($alreadySeeded) {
            return;
        }

        $coreUsers = [
            [
                'role_id' => $superRoleId,
                'member_number' => 'SA-001',
                'nik' => 'SA-001',
                'name' => 'Ari',
                'email' => 'ariupgris@inovexa.id',
                'password' => 'super123',
                'phone' => '+62 811-2233-4455',
                'category' => 'super',
                'borrow_quota' => 15,
                'repo_access' => 'Diizinkan (Full)',
                'fine_dispensation' => 'Aktif (Bebas Denda)',
                'auth_type' => 'Hardware Key FIDO2',
                'valid_until' => Carbon::today()->addYears(5)->toDateString(),
                'is_verified' => true,
                'status' => 'active',
            ],
            [
                'role_id' => $adminRoleId,
                'member_number' => 'INX-ADM-2026-04',
                'nik' => '198507122010011003',
                'name' => 'Budi Santoso',
                'email' => 'budi.santoso@inovexa.id',
                'password' => 'admin123',
                'phone' => '+62 812-9876-5432',
                'category' => 'admin',
                'borrow_quota' => 10,
                'repo_access' => 'Diizinkan (Full)',
                'fine_dispensation' => 'Nonaktif (Standar)',
                'auth_type' => 'Authenticator App',
                'valid_until' => Carbon::today()->addYears(5)->toDateString(),
                'is_verified' => true,
                'status' => 'active',
            ],
            [
                'role_id' => $memberRoleId,
                'member_number' => 'INX-2026-8820',
                'nik' => Library::NIK_DEMO,
                'name' => 'Herdman',
                'email' => 'herdman.library@inovexa.id',
                'password' => '123456',
                'phone' => '+62 812-3456-7890',
                'category' => 'umum',
                'address' => 'Jl. Pemuda No. 88, Kel. Pandansari, Kec. Semarang Tengah, Kota Semarang, Jawa Tengah 50132',
                'borrow_quota' => 3,
                'repo_access' => 'Standar OPAC',
                'fine_dispensation' => 'Nonaktif (Standar)',
                'auth_type' => 'Standard Auth',
                'valid_until' => Carbon::today()->addYears(2)->toDateString(),
                'is_verified' => true,
                'status' => 'active',
            ],
        ];

        foreach ($coreUsers as $entry) {
            $exists = User::where('member_number', $entry['member_number'])
                ->orWhere('email', $entry['email'])
                ->exists();

            if (! $exists) {
                User::create($entry);
            }
        }

        // Lengkapi metadata default pada anggota bawaan hasil seeder awal bila masih kosong.
        User::where('role_id', $memberRoleId)
            ->whereNull('category')
            ->update([
                'category' => 'mahasiswa',
                'borrow_quota' => 3,
                'repo_access' => 'Standar OPAC',
                'fine_dispensation' => 'Nonaktif (Standar)',
                'valid_until' => Carbon::today()->addYears(2)->toDateString(),
                'is_verified' => true,
            ]);

        if (Schema::hasTable('system_settings')) {
            SystemSetting::set('core_accounts_seeded', '1');
        }
    }

    /**
     * Mencari semua kandidat akun DB yang cocok dengan pengenal login dan peran tanpa alias paksa antar-akun.
     *
     * @return Collection<int, User>
     */
    public static function findLoginCandidates(string $identifier, string $roleCode): Collection
    {
        if (! self::available()) {
            return collect();
        }

        $identifier = trim($identifier);
        if ($identifier === '') {
            return collect();
        }

        $roleId = self::roleId($roleCode);
        $candidates = [$identifier];
        if ($roleCode === 'member' && ! str_starts_with(mb_strtoupper($identifier), 'MBR-')) {
            $candidates[] = 'MBR-'.$identifier;
        }

        $matched = User::with('role')
            ->where('role_id', $roleId)
            ->where(function (Builder $query) use ($candidates, $identifier): void {
                $query->whereIn('email', $candidates)
                    ->orWhereIn('member_number', $candidates)
                    ->orWhereIn('nik', $candidates)
                    ->orWhere('name', $identifier);
            })
            ->get();

        // Dukungan pencarian email turunannya (nama@gmail.com) untuk anggota
        if ($roleCode === 'member' && str_contains($identifier, '@')) {
            $needle = mb_strtolower($identifier);
            $members = User::with('role')->where('role_id', $roleId)->get();
            foreach ($members as $member) {
                $compactEmail = mb_strtolower(str_replace(' ', '', trim($member->name))).'@gmail.com';
                if (hash_equals(mb_strtolower($member->email), $needle) || hash_equals($compactEmail, $needle)) {
                    if (! $matched->contains('id', $member->id)) {
                        $matched->push($member);
                    }
                }
            }
        }

        return $matched;
    }

    public static function findByLoginIdentifier(string $identifier, string $roleCode): ?User
    {
        return self::findLoginCandidates($identifier, $roleCode)->first();
    }

    public static function findUser(string|int $idOrCode): ?User
    {
        if (! self::available()) {
            return null;
        }

        $key = trim((string) $idOrCode);
        if ($key === '') {
            return null;
        }

        if (ctype_digit($key)) {
            $byId = User::with('role')->find((int) $key);
            if ($byId) {
                return $byId;
            }
        }

        return User::with('role')
            ->where('member_number', $key)
            ->orWhere('nik', $key)
            ->orWhere('email', $key)
            ->first();
    }

    public static function nextMemberNumber(string $prefix = 'INX-2026-'): string
    {
        $seq = 8821;
        if (self::available()) {
            $maxId = (int) (User::max('id') ?? 0);
            $seq = max(8821, 8820 + $maxId + 1);
            while (User::where('member_number', $prefix.$seq)->exists()) {
                $seq++;
            }
        }

        return $prefix.$seq;
    }

    public static function nextStaffCode(string $roleCode): string
    {
        $prefix = $roleCode === 'super' ? 'SA-' : 'INX-ADM-'.date('Y').'-';
        $seq = ((int) (User::max('id') ?? 0)) + 1;
        while (User::where('member_number', $prefix.str_pad((string) $seq, 2, '0', STR_PAD_LEFT))->exists()) {
            $seq++;
        }

        return $prefix.str_pad((string) $seq, 2, '0', STR_PAD_LEFT);
    }

    public static function maskNik(?string $nik, ?string $fallback = null): string
    {
        $raw = trim((string) ($nik ?: $fallback ?: ''));
        if ($raw === '') {
            return 'Belum Diisi';
        }

        $len = mb_strlen($raw);
        if ($len <= 6) {
            return $raw;
        }

        return mb_substr($raw, 0, min(8, $len - 4)).'****'.mb_substr($raw, -4);
    }

    public static function categoryLabel(?string $category): string
    {
        return match (mb_strtolower(trim((string) $category))) {
            'dosen' => 'Dosen / Peneliti Utama',
            'mahasiswa' => 'Mahasiswa / Akademisi',
            'peneliti' => 'Peneliti Tamu / Mitra',
            default => 'Anggota Umum / Reguler',
        };
    }

    public static function normalizeCategory(?string $category): string
    {
        $val = mb_strtolower(trim((string) $category));
        if (str_contains($val, 'dosen')) {
            return 'dosen';
        }
        if (str_contains($val, 'mahasiswa') || str_contains($val, 's1') || str_contains($val, 's2') || str_contains($val, 'pelajar')) {
            return 'mahasiswa';
        }
        if (str_contains($val, 'peneliti') && ! str_contains($val, 'umum')) {
            return 'peneliti';
        }

        return 'umum';
    }

    /**
     * @return array<string, mixed>
     */
    public static function toPanelRow(User $user, ?int $activeUserId = null): array
    {
        $roleCode = self::roleCode($user);
        $code = $user->member_number ?: ($roleCode === 'super' ? 'SA-'.$user->id : ($roleCode === 'admin' ? 'ADM-'.$user->id : 'MBR-'.$user->id));
        $initials = mb_strtoupper(mb_substr(preg_replace('/[^a-zA-Z\s]/', '', $user->name) ?: $user->name, 0, 2));
        $isActive = $user->status === 'active';
        $isVerified = (bool) ($user->is_verified ?? true);
        $categoryFilter = self::normalizeCategory($user->category);
        $quota = (int) ($user->borrow_quota ?: 3);
        $repoAccess = $user->repo_access ?: 'Standar OPAC';
        $dispensation = $user->fine_dispensation ?: 'Nonaktif (Standar)';
        $authType = $user->auth_type ?: ($roleCode === 'super' ? 'Hardware Key FIDO2' : ($roleCode === 'admin' ? 'Authenticator App' : 'Standard Auth'));
        $validUntil = $user->valid_until ? $user->valid_until->translatedFormat('d M Y') : Carbon::today()->addYears(2)->translatedFormat('d M Y');
        $nikRaw = $user->nik ?: (str_starts_with((string) $user->member_number, 'MBR-') ? substr((string) $user->member_number, 4) : '');

        $activeLoansCount = 0;
        if ($user->relationLoaded('loans')) {
            $activeLoansCount = $user->loans->whereIn('status', ['dipinjam', 'terlambat'])->count();
        }

        return [
            'db_id' => $user->id,
            'n' => $user->name,
            'name' => $user->name,
            'i' => $code,
            'id_code' => $code,
            'nia' => $code,
            'r' => $user->role?->role_name ?? self::ROLE_NAMES[$roleCode],
            'role_code' => $roleCode,
            'category' => $roleCode,
            'email' => $user->email,
            'phone' => $user->phone ?: '-',
            'address' => $user->address ?: 'Belum dilengkapi',
            'nik_raw' => $nikRaw,
            'nik_masked' => self::maskNik($nikRaw, $code),
            'category_title' => self::categoryLabel($categoryFilter),
            'category_filter' => $categoryFilter,
            'category_verified' => $isVerified,
            'on' => $isActive,
            'status' => $user->status,
            'status_filter' => ! $isActive ? 'freeze' : ($isVerified ? 'active' : 'verify'),
            'status_type' => ! $isActive ? 'freeze' : ($isVerified ? 'active_verified' : 'verify'),
            'status_label' => ! $isActive ? 'Nonaktif / Suspend' : ($isVerified ? 'Aktif Terverifikasi' : 'Perlu Validasi KTM'),
            'status_sub' => ! $isActive ? 'Akses Ditangguhkan Sistem' : ($isVerified ? 'Basis Data Terverifikasi' : 'Menunggu Validasi Petugas'),
            'root_level' => $roleCode === 'super' ? 'LEVEL 0: ROOT' : ($roleCode === 'admin' ? 'LEVEL 1: ADMIN' : 'LEVEL 3: PEMUSTAKA'),
            'auth_type' => $authType,
            'role_sub' => $roleCode === 'super' ? 'Full Otoritas Arsitektur' : ($roleCode === 'admin' ? 'Sirkulasi & Denda (R/W)' : 'OPAC & Pinjam Mandiri'),
            'sec_main' => str_contains($authType, 'FIDO2') ? 'Hardware Key FIDO2' : (str_contains($authType, 'TOTP') || str_contains($authType, 'Authenticator') ? 'Authenticator App' : 'Standard Auth'),
            'sec_icon' => str_contains($authType, 'FIDO2') ? 'key' : (str_contains($authType, 'TOTP') || str_contains($authType, 'Authenticator') ? 'phone' : 'lock'),
            'sec_sub' => $user->last_login_at ? 'Login: '.$user->last_login_at->diffForHumans() : 'Terdaftar di DB',
            'sec_warn' => $roleCode === 'admin' && $authType === 'Standard Auth',
            'avatar' => $initials ?: 'US',
            'avatar_class' => $roleCode === 'super' ? 'user-avatar-dark' : ($isActive ? ($categoryFilter === 'dosen' ? 'member-avatar-mint' : '') : 'member-avatar-red'),
            'valid_until' => $validUntil,
            'valid_until_raw' => $user->valid_until ? $user->valid_until->toDateString() : Carbon::today()->addYears(2)->toDateString(),
            'borrow_quota' => $quota,
            'limit_books' => $quota.' Buku',
            'quota_desc' => 'Kuota: '.$quota.' Buku',
            'quota_warn' => ! $isActive,
            'repo_access' => $repoAccess,
            'repo_desc' => $repoAccess,
            'dispensation' => $dispensation,
            'active_loans_count' => $activeLoansCount,
            'last_session' => $user->last_login_at ? $user->last_login_at->translatedFormat('d M Y, H:i').' WIB' : ($user->updated_at ? $user->updated_at->translatedFormat('d M Y') : 'Terdaftar'),
            'last_location' => 'Portal Terpadu Inovexa',
            'reg_date' => $user->created_at ? $user->created_at->translatedFormat('d F Y') : Carbon::today()->translatedFormat('d F Y'),
            'is_you' => $activeUserId !== null && $user->id === $activeUserId,
            'selected' => false,
        ];
    }

    public static function syncLibraryFromDatabase(Library $lib): void
    {
        if (! self::available()) {
            return;
        }

        self::ensureCoreAccounts();

        $dbUsers = User::with(['role', 'loans'])->orderByDesc('id')->get();
        $mappedUsers = [];

        foreach ($dbUsers as $dbUser) {
            $mappedUsers[] = self::toPanelRow($dbUser);
        }

        if ($mappedUsers !== []) {
            $lib->users = $mappedUsers;
        }
    }
}
