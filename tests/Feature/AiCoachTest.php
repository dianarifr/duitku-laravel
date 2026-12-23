<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\DashboardService;
use App\Services\GeminiCoachService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiCoachTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeUser(string $name, string $email, int $payday = 25): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => null,
        ]);

        $user->profile()->create(['payday' => $payday]);

        return $user;
    }

    private function makeCriticalBudgetUser(): User
    {
        $user = $this->makeUser('Budi', 'budi@example.com');
        $category = Category::create([
            'user_id' => $user->id,
            'name' => 'Makan & Minuman',
            'type' => 'pengeluaran',
            'icon' => '🍔',
            'color' => '#3B82F6',
            'budget' => 1000000,
        ]);

        Transaction::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'amount' => 900000,
            'note' => 'Makan',
            'date' => '2026-12-01',
            'type' => 'pengeluaran',
            'payment_method' => 'cash',
        ]);

        return $user;
    }

    private function configureGemini(): void
    {
        config([
            'services.gemini.api_key' => 'test-key',
            'services.gemini.api_url' => 'https://gemini.example/generateContent',
            'services.gemini.timeout' => 5,
            'services.gemini.cache_ttl' => 3600,
        ]);
    }

    private function fakeGeminiResponse(string $advice = 'Saran **Makan & Minuman** bijak.'): void
    {
        Http::fake([
            'gemini.example/*' => Http::response([
                'candidates' => [[
                    'content' => [
                        'parts' => [['text' => $advice]],
                    ],
                ]],
            ], 200),
        ]);
    }

    public function test_gemini_coach_menyimpan_cache_berdasarkan_hash_budget_dan_user(): void
    {
        $this->configureGemini();
        $this->fakeGeminiResponse();

        $userA = $this->makeUser('Budi', 'budi@example.com');
        $userB = $this->makeUser('Siti', 'siti@example.com');
        $budgets = [[
            'id' => 'kategori-1',
            'name' => 'Makan',
            'used' => 900000,
            'budget' => 1000000,
            'raw_percentage' => 90.0,
        ]];

        $service = app(GeminiCoachService::class);

        $this->assertSame('Saran **Makan & Minuman** bijak.', $service->advice($userA, $budgets));
        $this->assertSame('Saran **Makan & Minuman** bijak.', $service->advice($userA, $budgets));
        Http::assertSentCount(1);

        // Cache tidak boleh bocor ke user lain.
        $service->advice($userB, $budgets);
        Http::assertSentCount(2);

        $changedBudgets = $budgets;
        $changedBudgets[0]['raw_percentage'] = 95.0;
        $service->advice($userA, $changedBudgets);
        Http::assertSentCount(3);

        Http::assertSent(function ($request) {
            $prompt = $request['contents'][0]['parts'][0]['text'];

            return str_contains($request->url(), 'gemini.example/generateContent?key=test-key')
                && str_contains($prompt, '- Makan: Terpakai 95% (Budget: Rp 1.000.000, Terpakai: Rp 900.000)')
                && $request['generationConfig']['maxOutputTokens'] === 1000;
        });
    }

    public function test_tanpa_konfigurasi_gemini_mengembalikan_fallback_tanpa_request(): void
    {
        config([
            'services.gemini.api_key' => '',
            'services.gemini.api_url' => '',
        ]);
        Http::fake();

        $user = $this->makeUser('Budi', 'budi@example.com');
        $budgets = [['id' => 'kategori-1', 'name' => 'Makan', 'used' => 900000, 'budget' => 1000000, 'raw_percentage' => 90.0]];

        $this->assertSame(
            GeminiCoachService::FALLBACK_ADVICE,
            app(GeminiCoachService::class)->advice($user, $budgets)
        );
        Http::assertNothingSent();
    }

    public function test_error_gemini_mengembalikan_fallback_dan_tidak_di_cache(): void
    {
        $this->configureGemini();
        Http::fake([
            'gemini.example/*' => Http::response(['error' => ['message' => 'Gagal']], 500),
        ]);

        $user = $this->makeUser('Budi', 'budi@example.com');
        $budgets = [['id' => 'kategori-1', 'name' => 'Makan', 'used' => 900000, 'budget' => 1000000, 'raw_percentage' => 90.0]];
        $service = app(GeminiCoachService::class);

        $this->assertSame(GeminiCoachService::FALLBACK_ADVICE, $service->advice($user, $budgets));
        $this->assertSame(GeminiCoachService::FALLBACK_ADVICE, $service->advice($user, $budgets));
        Http::assertSentCount(2);
    }

    public function test_endpoint_ai_coach_memakai_budget_kritis_user_login(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');
        $this->configureGemini();
        $this->fakeGeminiResponse('Saran untuk **Makan & Minuman**.');

        $user = $this->makeCriticalBudgetUser();
        $other = $this->makeUser('Siti', 'siti@example.com');

        $this->actingAs($user)
            ->postJson(route('ai-coach'))
            ->assertOk()
            ->assertJson(['advice' => 'Saran untuk **Makan & Minuman**.']);

        $this->actingAs($other)
            ->postJson(route('ai-coach'))
            ->assertOk()
            ->assertJson(['advice' => null]);

        Http::assertSentCount(1);
    }

    public function test_endpoint_ai_coach_dibatasi_rate_limit(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');
        $this->configureGemini();
        $this->fakeGeminiResponse();

        $user = $this->makeCriticalBudgetUser();
        $this->actingAs($user);

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson(route('ai-coach'))->assertOk();
        }

        $this->postJson(route('ai-coach'))->assertStatus(429);
    }

    public function test_dashboard_menampilkan_saran_cache_dari_gemini(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');
        $this->configureGemini();
        $this->fakeGeminiResponse('Saran **Makan & Minuman** bijak.');

        $user = $this->makeCriticalBudgetUser();
        $budgets = app(DashboardService::class)->forUser($user)['critical_budgets'];
        app(GeminiCoachService::class)->advice($user, $budgets);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('AI Coach Duitku')
            ->assertSee('<strong>Makan &amp; Minuman</strong>', false)
            ->assertSee('data-ai-coach-loaded="true"', false);

        $other = $this->makeUser('Siti', 'siti@example.com');

        $this->actingAs($other)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('AI Coach Duitku');
    }
}
