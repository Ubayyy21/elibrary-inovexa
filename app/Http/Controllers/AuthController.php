<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Library;
use App\Support\UserDirectory;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function form(?string $role = 'member')
    {
        $lib = Library::load();
        $role = $role ?: 'member';

        return view('login', compact('lib', 'role'));
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'role' => 'required|in:member,admin,super',
            'id' => 'required|string|max:100',
            'password' => 'required|string|max:100',
        ], [
            'id.required' => 'ID, email, atau NIK wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $sessionLibBackup = $request->session()->has('lib') ? $request->session()->get('lib') : null;
        $lib = Library::load();
        $id = trim($data['id']);

        // Akhiri session akun sebelumnya secara aman sebelum proses login akun baru
        $request->session()->forget(['user', 'member_profile']);

        if (UserDirectory::available()) {
            $candidates = UserDirectory::findLoginCandidates($id, $data['role']);

            foreach ($candidates as $dbUser) {
                if (! Hash::check($data['password'], $dbUser->password)) {
                    continue;
                }

                if ($dbUser->status !== 'active') {
                    $lib->logAudit(
                        'Autentikasi',
                        $dbUser->name,
                        'Login Ditolak (Akun Nonaktif)',
                        'Percobaan masuk ditolak karena status akun "'.$dbUser->name.'" sedang dinonaktifkan/disuspend.',
                        'warning'
                    );
                    $lib->save();

                    return redirect()->route('login', $data['role'])
                        ->withInput($request->only('id'))
                        ->with('err', 'Akun Anda sedang dinonaktifkan (disuspend). Silakan hubungi pengelola perpustakaan.');
                }

                $dbUser->update([
                    'last_login_at' => now(),
                    'session_revoked_at' => null,
                ]);

                $displayId = $dbUser->member_number ?: ($dbUser->nik ?: (string) $dbUser->id);

                $this->establishAuthenticatedSession($request, [
                    'db_id' => $dbUser->id,
                    'n' => $dbUser->name,
                    'id' => $displayId,
                    'email' => $dbUser->email,
                    'role' => $data['role'],
                    'logged_at' => now()->timestamp,
                ], $sessionLibBackup);

                return redirect()->route('dashboard')->with('toast', 'Selamat datang, '.$dbUser->name);
            }
        }

        // Autentikasi mekanisme bawaan sistem (Library::verify) untuk akun portal klasik & sesi terisolasi
        if ($data['role'] === 'member' && filter_var($id, FILTER_VALIDATE_EMAIL)) {
            $id = $lib->memberAccountIdByEmail($id) ?? $id;
        }

        $legacyCoreIds = [
            'super', 'admin', 'SA-001', 'SA-ADM-2024-01',
            'INX-2026-8820', '3271040801990002',
            '24670095', '24670090', '24670104', '24670082', '24670083', '24670102',
            '24670075', '24670092', '24670091', '24670089', '24670081', '24670016',
        ];
        $hasDbAccount = UserDirectory::available()
            && UserDirectory::findLoginCandidates($id, $data['role'])->isNotEmpty();

        if ((! $hasDbAccount || in_array($id, $legacyCoreIds, true)) && $lib->verify($id, $data['password'], $data['role'])) {
            if (UserDirectory::available()) {
                $suspendedMatch = UserDirectory::findLoginCandidates($id, $data['role'])
                    ->first(fn (User $u): bool => $u->status !== 'active');

                if ($suspendedMatch) {
                    return redirect()->route('login', $data['role'])
                        ->withInput($request->only('id'))
                        ->with('err', 'Akun Anda sedang dinonaktifkan (disuspend). Silakan hubungi pengelola perpustakaan.');
                }
            }

            $acc = $lib->findAccount($id);
            $displayId = $id;
            if (strlen($id) === 16 && ctype_digit($id)) {
                foreach ($lib->users as $u) {
                    if ($u['n'] === $acc['name']) {
                        $displayId = $u['i'];
                        break;
                    }
                }
            }

            $this->establishAuthenticatedSession($request, [
                'n' => $acc['name'],
                'id' => $displayId,
                'role' => $data['role'],
            ], $sessionLibBackup);

            return redirect()->route('dashboard')->with('toast', 'Selamat datang, '.$acc['name']);
        }

        return redirect()->route('login', $data['role'])
            ->withInput($request->only('id'))
            ->with('err', 'ID/NIK/email atau kata sandi tidak cocok.');
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('toast', 'Anda telah keluar dari sistem.');
    }

    // -----------------------------------------------------------------
    // Pendaftaran mandiri anggota
    // -----------------------------------------------------------------

    public function registerForm()
    {
        $lib = Library::load();

        return view('register', compact('lib'));
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|min:3|max:60',
            'nik' => 'required|string|min:3|max:100',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'nik.required' => 'Nomor NPM Anggota Perpustakaan/email wajib diisi.',
            'nik.min' => 'Nomor NPM Anggota Perpustakaan/email minimal 3 karakter.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $lib = Library::load();
        $name = trim($data['name']);
        $nikInput = trim($data['nik']);

        if (UserDirectory::available()) {
            UserDirectory::ensureCoreAccounts();

            $isEmail = filter_var($nikInput, FILTER_VALIDATE_EMAIL) !== false;
            $email = $isEmail
                ? mb_strtolower($nikInput)
                : $this->generateUniqueEmail($name, $nikInput);

            $exists = User::where('email', $email)
                ->orWhere('nik', $nikInput)
                ->orWhere('member_number', $nikInput)
                ->orWhere('member_number', 'MBR-'.$nikInput)
                ->exists();

            if ($exists) {
                return back()->withInput($request->only('name', 'nik'))
                    ->withErrors(['nik' => 'NPM/NIK/email ini sudah terdaftar sebagai anggota. Silakan masuk atau gunakan fitur Lupa Kata Sandi.']);
            }

            $memberNumber = UserDirectory::nextMemberNumber();
            $category = (ctype_digit($nikInput) && strlen($nikInput) <= 12) ? 'mahasiswa' : 'umum';

            $dbUser = User::create([
                'role_id' => UserDirectory::roleId('member'),
                'member_number' => $memberNumber,
                'nik' => $isEmail ? null : $nikInput,
                'name' => $name,
                'email' => $email,
                'password' => $data['password'],
                'phone' => null,
                'category' => $category,
                'borrow_quota' => 3,
                'repo_access' => 'Standar OPAC',
                'fine_dispensation' => 'Nonaktif (Standar)',
                'auth_type' => 'Standard Auth',
                'valid_until' => Carbon::today()->addYears(2)->toDateString(),
                'is_verified' => true,
                'status' => 'active',
                'last_login_at' => now(),
            ]);

            UserDirectory::syncLibraryFromDatabase($lib);
            $lib->logAudit('Direktori', 'Mandiri Web', 'Pendaftaran Mandiri Anggota', 'Anggota mendaftar mandiri ke basis data: '.$name.' ('.$memberNumber.')');
            $lib->save();

            $sessionLibBackup = $request->session()->has('lib') ? $request->session()->get('lib') : null;

            $this->establishAuthenticatedSession($request, [
                'db_id' => $dbUser->id,
                'n' => $dbUser->name,
                'id' => $memberNumber,
                'email' => $dbUser->email,
                'role' => 'member',
                'logged_at' => now()->timestamp,
            ], $sessionLibBackup);

            return redirect()->route('dashboard')->with('toast', 'Pendaftaran berhasil! Nomor ID Anda: '.$memberNumber);
        }

        if ($lib->memberTaken($nikInput)) {
            return back()->withInput($request->only('name', 'nik'))
                ->withErrors(['nik' => 'NPM/email ini sudah terdaftar sebagai anggota. Silakan masuk atau gunakan fitur Lupa Kata Sandi.']);
        }

        $sessionLibBackup = $request->session()->has('lib') ? $request->session()->get('lib') : null;
        $created = $lib->registerMember($name, $nikInput, $data['password']);

        $this->establishAuthenticatedSession($request, [
            'n' => $created['name'],
            'id' => $created['id'],
            'role' => 'member',
        ], $sessionLibBackup);

        return redirect()->route('dashboard')->with('toast', 'Pendaftaran berhasil! Nomor ID Anda: '.$created['id']);
    }

    // -----------------------------------------------------------------
    // Lupa kata sandi mandiri
    // -----------------------------------------------------------------

    public function forgotForm()
    {
        return view('forgot-password');
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'id' => 'required|string|max:100',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'id.required' => 'Nomor ID Anggota atau NIK wajib diisi.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $identifier = trim($data['id']);

        if (UserDirectory::available()) {
            $dbUser = UserDirectory::findByLoginIdentifier($identifier, 'member');
            if ($dbUser) {
                $dbUser->update(['password' => $data['password']]);
                $lib = Library::load();
                $lib->logAudit('Keamanan', $dbUser->name, 'Reset Sandi Mandiri', 'Anggota melakukan reset kata sandi melalui portal lupa sandi.');
                $lib->save();

                return redirect()->route('login', 'member')
                    ->with('toast', 'Kata sandi berhasil diperbarui. Silakan masuk dengan sandi baru Anda.');
            }
        }

        $lib = Library::load();
        $ok = $lib->resetPassword($identifier, $data['password']);

        if (! $ok) {
            return back()->withInput($request->only('id'))
                ->withErrors(['id' => 'Akun anggota dengan ID/NIK tersebut tidak ditemukan.']);
        }

        return redirect()->route('login', 'member')
            ->with('toast', 'Kata sandi berhasil diperbarui. Silakan masuk dengan sandi baru Anda.');
    }

    private function generateUniqueEmail(string $name, string $nik): string
    {
        $slug = mb_strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $name) ?: 'anggota');
        $suffix = mb_strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $nik));
        $base = $slug.'.'.($suffix ?: rand(1000, 9999));
        $email = $base.'@inovexa.id';
        $counter = 1;

        while (User::where('email', $email)->exists()) {
            $email = $base.'.'.$counter.'@inovexa.id';
            $counter++;
        }

        return $email;
    }

    /**
     * Akhiri sesi akun sebelumnya secara penuh lalu bentuk sesi autentikasi baru yang terisolasi.
     *
     * @param  array<string, mixed>  $sessionUser
     */
    private function establishAuthenticatedSession(Request $request, array $sessionUser, mixed $sessionLibBackup = null): void
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($sessionLibBackup !== null) {
            $request->session()->put('lib', $sessionLibBackup);
        }

        $request->session()->put('user', $sessionUser);
    }
}
