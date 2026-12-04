<?php

namespace App\Http\Middleware;

use App\Models\Pengguna;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        /** @var Pengguna|null $user */
        $user = Auth::user();

        if ($user === null) {
            return redirect()->route('login');
        }

        if (! $user->aktif) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['username' => 'Akun Anda sedang dinonaktifkan.']);
        }

        if (! empty($roles) && ! $user->hasRole(...$roles)) {
            abort(403, 'Akses ditolak: Peran '.$user->roleLabel().' tidak memiliki izin mengakses halaman ini.');
        }

        return $next($request);
    }
}
