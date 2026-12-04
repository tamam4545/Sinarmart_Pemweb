<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        /** @var Pengguna|null $user */
        $user = Auth::user();
        if ($user !== null) {
            return redirect()->route($user->dashboardRouteName());
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $user = Pengguna::where('username', trim($credentials['username']))->first();

        if ($user === null || ! $this->verifyPassword($user, $credentials['password'])) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Username atau password salah.']);
        }

        if (! $user->aktif) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Akun ini sedang dinonaktifkan.']);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->route($user->dashboardRouteName())
            ->with('success', "Selamat datang, {$user->nama} ({$user->roleLabel()})!");
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Anda telah berhasil keluar dari sistem.');
    }

    private function verifyPassword(Pengguna $user, string $plainPassword): bool
    {
        $stored = (string) $user->password_hash;

        if (Hash::check($plainPassword, $stored)) {
            return true;
        }

        // Kompatibilitas hash SHA-256 bawaan dump db_sinarmart (2).sql / SinarMart-Java
        if (strlen($stored) === 64 && ctype_xdigit($stored)) {
            $sha256 = hash('sha256', $plainPassword);
            if (hash_equals(strtolower($stored), $sha256)) {
                $user->password_hash = Hash::make($plainPassword);
                $user->save();

                return true;
            }
        }

        return false;
    }
}
