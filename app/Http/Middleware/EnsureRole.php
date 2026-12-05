<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\UserDirectory;
use Closure;
use Illuminate\Http\Request;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $sessionUser = session('user');

        if (! $sessionUser) {
            return redirect()->route('login')->with('toast', 'Silakan masuk terlebih dahulu');
        }

        if (UserDirectory::available() && ! empty($sessionUser['db_id'])) {
            $dbUser = User::with('role')->find($sessionUser['db_id']);

            $revokedAt = $dbUser?->session_revoked_at?->timestamp;
            $loggedAt = (int) ($sessionUser['logged_at'] ?? 0);
            $isRevoked = $revokedAt !== null && $loggedAt > 0 && $revokedAt >= $loggedAt;

            if (! $dbUser || $dbUser->status !== 'active' || $isRevoked) {
                $request->session()->forget('user');
                $request->session()->regenerateToken();

                return redirect()->route('login')
                    ->with('err', 'Akun Anda sedang dinonaktifkan atau sesi telah dicabut oleh pengelola.')
                    ->with('toast', 'Sesi Anda dihentikan karena status akun tidak aktif.');
            }

            if ($dbUser->role !== null) {
                $sessionUser['role'] = UserDirectory::roleCode($dbUser);
            }
            $sessionUser['n'] = $dbUser->name;
            $sessionUser['id'] = $dbUser->member_number ?: ($dbUser->nik ?: (string) $dbUser->id);
            $sessionUser['email'] = $dbUser->email;
            session(['user' => $sessionUser]);
        }

        if (! in_array($sessionUser['role'] ?? '', $roles, true)) {
            abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
        }

        return $next($request);
    }
}
