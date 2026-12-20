<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function form(): View
    {
        return view('auth.login');
    }

    public function masuk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [], ['username' => 'nama pengguna', 'password' => 'kata sandi']);

        if (! Auth::attempt($data, $request->boolean('ingat'))) {
            throw ValidationException::withMessages(['username' => 'Nama pengguna atau kata sandi salah.']);
        }

        $user = $request->user();
        $pesan = match (true) {
            ! $user->is_active => 'Akun ini sudah dinonaktifkan.',
            $user->role !== User::PEMILIK => 'Web INVENTRA hanya untuk pemilik. Petugas gudang memakai aplikasi mobile.',
            default => null,
        };
        if ($pesan) {
            Auth::logout();
            throw ValidationException::withMessages(['username' => $pesan]);
        }

        $request->session()->regenerate();
        $user->update(['last_login_at' => now()]);

        return redirect()->intended(route('dashboard'));
    }

    public function keluar(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
