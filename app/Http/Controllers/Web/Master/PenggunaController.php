<?php

namespace App\Http\Controllers\Web\Master;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PenggunaController extends Controller
{
    public function index(Request $request): View
    {
        return view('master.pengguna', [
            'data' => User::orderByRaw("role = 'pemilik' desc")->orderByDesc('is_active')->orderBy('name')->get(),
            'ubah' => $request->query('ubah') ? User::find($request->query('ubah')) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'alpha_dash', 'max:50', 'unique:users,username'],
            'role' => ['required', Rule::in([User::PEMILIK, User::PETUGAS_GUDANG])],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [], $this->atribut());

        $u = User::create([...$data, 'is_active' => true]);

        return redirect()->route('pengguna.index')->with('sukses', "Akun {$u->username} dibuat. Berikan nama pengguna dan kata sandinya kepada {$u->name}.");
    }

    public function update(Request $request, User $pengguna): RedirectResponse
    {
        $diriSendiri = $pengguna->is($request->user());

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'alpha_dash', 'max:50', Rule::unique('users', 'username')->ignore($pengguna->id)],
            'role' => ['required', Rule::in([User::PEMILIK, User::PETUGAS_GUDANG])],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ], [], $this->atribut());

        $aktif = $request->boolean('is_active');
        // Pemilik tidak boleh mengunci dirinya sendiri dari web.
        if ($diriSendiri && (! $aktif || $data['role'] !== User::PEMILIK)) {
            return back()->withInput()->withErrors(['role' => 'Anda tidak bisa menonaktifkan atau menurunkan peran akun Anda sendiri.']);
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        $pengguna->update([...$data, 'is_active' => $aktif]);

        // Akun dinonaktifkan atau kata sandi diganti: keluarkan dari aplikasi mobile.
        if ((! $aktif || isset($data['password'])) && ! $diriSendiri) {
            $pengguna->tokens()->delete();
        }

        return redirect()->route('pengguna.index')->with('sukses', "Akun {$pengguna->username} diperbarui.");
    }

    private function atribut(): array
    {
        return ['name' => 'nama', 'username' => 'nama pengguna', 'role' => 'peran', 'password' => 'kata sandi'];
    }
}
