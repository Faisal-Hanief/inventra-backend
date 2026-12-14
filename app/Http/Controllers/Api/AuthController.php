<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends ApiController
{
    /** POST /api/v1/login  { username, password, device_name? } */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = User::where('username', $data['username'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return $this->gagal('Nama pengguna atau kata sandi salah.', 401);
        }

        if (! $user->is_active) {
            return $this->gagal('Akun ini sudah dinonaktifkan. Hubungi pemilik.', 403);
        }

        $user->update(['last_login_at' => now()]);
        $token = $user->createToken($data['device_name'] ?? 'inventra-mobile')->plainTextToken;

        return $this->ok([
            'token' => $token,
            'user' => $this->dataUser($user),
        ], 'Berhasil masuk');
    }

    /** POST /api/v1/logout */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        return $this->ok(null, 'Berhasil keluar');
    }

    /** GET /api/v1/me */
    public function me(Request $request): JsonResponse
    {
        return $this->ok($this->dataUser($request->user()));
    }

    private function dataUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'username' => $user->username,
            'role' => $user->role,
        ];
    }
}
