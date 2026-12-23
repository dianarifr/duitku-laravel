<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GeminiCoachService
{
    public const FALLBACK_ADVICE = 'Saran keuangan belum dapat dimuat. Silakan coba beberapa saat lagi.';

    /**
     * Saran dari cache yang masih sesuai hash anggaran kritis, tanpa memanggil API.
     *
     * @param  list<array<string, mixed>>  $criticalBudgets
     */
    public function cachedAdvice(User $user, array $criticalBudgets): ?string
    {
        if ($criticalBudgets === []) {
            return null;
        }

        $cached = Cache::get($this->cacheKey($user, $criticalBudgets));

        return is_string($cached) && trim($cached) !== '' ? $cached : null;
    }

    /**
     * Ambil saran dari cache atau minta ke Gemini, lalu simpan hanya hasil sukses.
     *
     * @param  list<array<string, mixed>>  $criticalBudgets
     */
    public function advice(User $user, array $criticalBudgets): string
    {
        if ($criticalBudgets === []) {
            return self::FALLBACK_ADVICE;
        }

        $key = $this->cacheKey($user, $criticalBudgets);
        $cached = Cache::get($key);

        if (is_string($cached) && trim($cached) !== '') {
            return $cached;
        }

        $advice = $this->requestAdvice($criticalBudgets);

        if ($advice === null) {
            return self::FALLBACK_ADVICE;
        }

        Cache::put($key, $advice, (int) config('services.gemini.cache_ttl', 21600));

        return $advice;
    }

    /**
     * Hash mengikuti versi React: id kategori + persentase dibulatkan.
     *
     * @param  list<array<string, mixed>>  $budgets
     */
    public function budgetHash(array $budgets): string
    {
        $normalized = array_map(fn (array $budget) => [
            'id' => $budget['id'] ?? ($budget['name'] ?? ''),
            'p' => (int) round((float) ($budget['raw_percentage'] ?? $budget['percent'] ?? $budget['percentage'] ?? 0)),
        ], $budgets);

        return hash('sha256', (string) json_encode($normalized));
    }

    /**
     * @param  list<array<string, mixed>>  $criticalBudgets
     */
    private function cacheKey(User $user, array $criticalBudgets): string
    {
        return 'duitku.ai_coach.'.$user->getKey().'.'.$this->budgetHash($criticalBudgets);
    }

    /**
     * @param  list<array<string, mixed>>  $budgets
     */
    private function requestAdvice(array $budgets): ?string
    {
        $apiKey = (string) config('services.gemini.api_key');
        $apiUrl = (string) config('services.gemini.api_url');

        if ($apiKey === '' || $apiUrl === '') {
            Log::warning('Konfigurasi GEMINI_API_KEY dan GEMINI_API_URL belum lengkap.');

            return null;
        }

        try {
            $response = Http::acceptJson()
                ->timeout((int) config('services.gemini.timeout', 15))
                ->post($apiUrl.'?key='.urlencode($apiKey), [
                    'contents' => [[
                        'parts' => [['text' => $this->buildPrompt($budgets)]],
                    ]],
                    'safetySettings' => [
                        ['category' => 'HARM_CATEGORY_HARASSMENT', 'threshold' => 'BLOCK_NONE'],
                        ['category' => 'HARM_CATEGORY_HATE_SPEECH', 'threshold' => 'BLOCK_NONE'],
                        ['category' => 'HARM_CATEGORY_SEXUALLY_EXPLICIT', 'threshold' => 'BLOCK_NONE'],
                        ['category' => 'HARM_CATEGORY_DANGEROUS_CONTENT', 'threshold' => 'BLOCK_NONE'],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.8,
                        'maxOutputTokens' => 1000,
                    ],
                ]);

            $data = $response->json();

            if (! is_array($data) || isset($data['error'])) {
                Log::warning('Kesalahan dari Gemini saat menyusun saran keuangan.', [
                    'message' => is_array($data) ? data_get($data, 'error.message') : null,
                ]);

                return null;
            }

            $advice = data_get($data, 'candidates.0.content.parts.0.text');

            if (! is_string($advice) || trim($advice) === '') {
                Log::warning('Respons Gemini tanpa kandidat saran keuangan.');

                return null;
            }

            return trim($advice);
        } catch (Throwable $exception) {
            Log::warning('Kegagalan pemrosesan saran keuangan: '.$exception->getMessage());

            return null;
        }
    }

    /**
     * @param  list<array<string, mixed>>  $budgets
     */
    private function buildPrompt(array $budgets): string
    {
        $budgetInfo = collect($budgets)
            ->map(function (array $budget) {
                $name = $budget['name'] ?? 'Kategori tanpa nama';
                $used = (float) ($budget['used'] ?? 0);
                $limit = (float) ($budget['budget'] ?? 0);
                $percent = (int) round((float) ($budget['raw_percentage'] ?? $budget['percent'] ?? $budget['percentage'] ?? 0));

                return '- '.$name.': Terpakai '.$percent.'% (Budget: Rp '.number_format($limit, 0, ',', '.')
                    .', Terpakai: Rp '.number_format($used, 0, ',', '.').')';
            })
            ->implode("\n");

        return <<<PROMPT
Anda adalah "Penasihat Keuangan Duitku", asisten yang memberikan nasihat keuangan secara profesional, tenang, dan membangun.

Tugas Anda:
1. Ingatkan pengguna secara halus mengenai kategori pengeluaran dengan pemakaian anggaran tertinggi. Nama kategori wajib disebutkan.
2. Berikan satu saran praktis agar pengeluaran pada kategori tersebut lebih terkendali.
3. Sertakan satu kutipan singkat atau pepatah yang relevan dengan kondisi keuangan pengguna.

Aturan penulisan:
- Maksimal 3 kalimat, singkat dan bermakna.
- Jangan gunakan bullet points, daftar bernomor, atau heading.
- Jangan gunakan basa-basi pembuka.
- Bungkus hanya nama kategori dengan penanda bold **seperti ini**. Dilarang memakai penanda markdown lain seperti italic, tautan, atau kode.

Contoh keluaran yang diharapkan:
- "Pengeluaran pada kategori **Makanan & Minuman** sudah mencapai batas yang perlu diperhatikan. Sebaiknya susun menu harian dan tetapkan batas belanja agar anggaran tetap terkendali. Ingatlah bahwa pengelolaan keuangan yang bijak dimulai dari pengeluaran kecil yang terukur."
- "Kategori **Hiburan** menyerap anggaran cukup besar periode ini. Pertimbangkan untuk memilih satu jenis hiburan utama dan menunda sisanya ke periode berikutnya. Keuangan yang sehat terbentuk dari keputusan kecil yang konsisten."

Data anggaran kritis pengguna:
{$budgetInfo}

Tuliskan nasihat untuk pengguna sekarang.
PROMPT;
    }
}
