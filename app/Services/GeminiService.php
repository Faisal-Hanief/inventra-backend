<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Pembungkus Gemini API (generateContent) untuk membaca foto dokumen.
 * Model diatur lewat .env: GEMINI_MODEL (default gemini-flash-latest).
 */
class GeminiService
{
    /** Kirim satu gambar + instruksi, kembalikan JSON hasil baca sebagai array. */
    public function bacaGambar(string $pathFile, string $mime, string $instruksi): array
    {
        $kunci = config('services.gemini.key');
        $model = config('services.gemini.model');
        if (! $kunci) {
            throw new RuntimeException('GEMINI_API_KEY belum diisi di file .env backend.');
        }

        $res = Http::timeout(90)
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

        if ($res->status() === 429) {
            throw new RuntimeException('Kuota Scan AI sedang habis. Tunggu sebentar lalu coba lagi.');
        }
        if ($res->status() === 404) {
            throw new RuntimeException("Model AI \"{$model}\" tidak ditemukan. Periksa GEMINI_MODEL di .env.");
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
