<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Pembungkus Gemini API (generateContent) untuk membaca foto dokumen.
 * Model diatur lewat .env: GEMINI_MODEL (default gemini-flash-latest).
 */
class GeminiService
{
    /**
     * Kirim satu gambar + instruksi, kembalikan JSON hasil baca sebagai array.
     * Bila model utama sibuk/tidak menjawab, otomatis pindah ke GEMINI_MODEL_CADANGAN (jika diisi).
     */
    public function bacaGambar(string $pathFile, string $mime, string $instruksi): array
    {
        $utama = config('services.gemini.model');
        $cadangan = config('services.gemini.model_cadangan');
        try {
            return $this->bacaDenganModel($utama, $pathFile, $mime, $instruksi);
        } catch (AiSibukException $e) {
            if (! $cadangan || $cadangan === $utama) {
                throw $e;
            }
            try {
                return $this->bacaDenganModel($cadangan, $pathFile, $mime, $instruksi);
            } catch (RuntimeException $e2) {
                // Cadangan juga gagal: catat penyebabnya, tapi tampilkan pesan sibuk asli ke pengguna.
                report($e2);
                throw $e;
            }
        }
    }

    private function bacaDenganModel(string $model, string $pathFile, string $mime, string $instruksi): array
    {
        $kunci = config('services.gemini.key');
        if (! $kunci) {
            throw new RuntimeException('GEMINI_API_KEY belum diisi di file .env backend.');
        }

        // Tiap percobaan maks 45 dtk; coba ulang sekali (jeda 2 dtk) bila server AI sibuk (5xx) atau
        // tidak menjawab. Total < 2 menit, lebih singkat dari batas tunggu aplikasi HP.
        try {
            $res = Http::connectTimeout(10)->timeout(45)
                ->retry(2, 2000, fn ($e) => $e instanceof ConnectionException
                    || ($e instanceof RequestException && $e->response->status() >= 500), throw: false)
                ->withHeaders(['x-goog-api-key' => $kunci])
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                'contents' => [[
                    'parts' => [
                        ['text' => $instruksi],
                        ['inline_data' => ['mime_type' => $mime, 'data' => base64_encode(file_get_contents($pathFile))]],
                    ],
                ]],
                'generationConfig' => [
                    'temperature' => 0,
                    'responseMimeType' => 'application/json',
                ],
            ]);
        } catch (ConnectionException) {
            throw new AiSibukException('AI tidak menjawab (koneksi lambat atau server AI sibuk). Coba lagi.');
        }

        if ($res->status() === 429) {
            throw new RuntimeException('Kuota Scan AI sedang habis. Tunggu sebentar lalu coba lagi.');
        }
        if ($res->status() === 404) {
            throw new RuntimeException("Model AI \"{$model}\" tidak ditemukan. Periksa GEMINI_MODEL di .env.");
        }
        if ($res->status() >= 500) {
            throw new AiSibukException('Server AI sedang sibuk. Coba lagi beberapa saat lagi.');
        }
        if ($res->failed()) {
            $pesan = $res->json('error.message') ?? 'status ' . $res->status();
            throw new RuntimeException('Layanan AI menolak permintaan: ' . $pesan);
        }

        $teks = $res->json('candidates.0.content.parts.0.text');
        if (! $teks) {
            throw new RuntimeException('AI tidak mengembalikan hasil. Coba foto ulang dengan lebih jelas.');
        }

        // Jaga-jaga jika jawaban dibungkus ```json ... ```
        $teks = trim(preg_replace('/^```(?:json)?|```$/m', '', trim($teks)));
        $data = json_decode($teks, true);
        if (! is_array($data)) {
            throw new RuntimeException('Hasil AI tidak bisa dibaca. Coba foto ulang.');
        }

        return $data;
    }
}

/** Server AI sibuk / tidak menjawab: boleh dicoba dengan model cadangan. */
class AiSibukException extends RuntimeException
{
}
