<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

abstract class ApiController extends Controller
{
    protected function ok(mixed $data = null, string $message = 'Berhasil', int $status = 200): JsonResponse
    {
        return response()->json(['status' => 'success', 'success' => true, 'message' => $message, 'data' => $data], $status);
    }

    protected function gagal(string $message, int $status = 422, mixed $errors = null): JsonResponse
    {
        $body = ['status' => 'error', 'success' => false, 'message' => $message];
        if ($errors !== null) {
            $body['errors'] = $errors;
        }
        return response()->json($body, $status);
    }
}
