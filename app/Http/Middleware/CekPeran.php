<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CekPeran
{
    /** Contoh: ->middleware('peran:pemilik') atau 'peran:pemilik,petugas_gudang' */
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        $user = $request->user();

        if (! $user || ! in_array($user->role, $peran, true)) {
            if (! $request->is('api/*')) {
                abort(403, 'Halaman ini hanya untuk ' . str_replace('_', ' ', implode(' / ', $peran)) . '.');
            }
            return response()->json([
                'status' => 'error', 'success' => false,
                'message' => 'Fitur ini hanya untuk ' . str_replace('_', ' ', implode(' / ', $peran)) . '.',
            ], 403);
        }

        return $next($request);
    }
}
