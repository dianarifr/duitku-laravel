<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecurringPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function makeUser(string $name, string $email): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => null,
        ]);

        $user->profile()->create(['payday' => 25]);

        return $user;
    }

    private function makeRecurring(User $user, array $overrides = []): RecurringTransaction
    {
        $category = Category::create([
            'user_id' => $user->id,
            'name' => 'Tagihan',
            'type' => 'pengeluaran',
            'icon' => '🌐',
            'color' => '#3B82F6',
            'budget' => 0,
        ]);

        return RecurringTransaction::create(array_merge([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'amount' => 300000,
            'note' => 'Internet',
            'billing_date' => 22,
            'payment_method' => 'transfer',
            'is_active' => true,
        ], $overrides));
    }

    public function test_dashboard_memakai_modal_konfirmasi_bukan_confirm_browser(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');
        $this->makeRecurring($user);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('onsubmit="return confirm', false)
            ->assertSee('data-confirm-title="Catat tagihan ini?"', false)
            ->assertSee('data-confirm-message="Internet sebesar Rp 300.000 akan dicatat sebagai pengeluaran hari ini."', false)
            ->assertSee('data-confirm-label="Ya, catat"', false)
            ->assertSee('data-confirm-tone="primary"', false)
            ->assertSee('id="confirm-modal"', false);
    }

    public function test_bayar_tagihan_rutin_membuat_transaksi_pengeluaran(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');
        $recurring = $this->makeRecurring($user);

        $this->actingAs($user)
            ->from(route('dashboard'))
            ->post(route('recurring.pay', $recurring->id))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $transaction = Transaction::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame($recurring->category_id, $transaction->category_id);
        $this->assertEquals(300000, $transaction->amount);
        $this->assertSame('[Rutin] Internet', $transaction->note);
        $this->assertSame('2026-12-23', $transaction->date->toDateString());
        $this->assertSame('pengeluaran', $transaction->type);
        $this->assertSame('transfer', $transaction->payment_method);

        $this->assertSame('2026-12', $recurring->fresh()->last_processed_at);
    }

    public function test_tidak_bisa_membayar_tagihan_rutin_user_lain(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $userA = $this->makeUser('Budi', 'budi@example.com');
        $userB = $this->makeUser('Siti', 'siti@example.com');
        $recurringB = $this->makeRecurring($userB);

        $this->actingAs($userA)
            ->post(route('recurring.pay', $recurringB->id))
            ->assertNotFound();

        $this->assertDatabaseCount('transactions', 0);
        $this->assertNull($recurringB->fresh()->last_processed_at);
    }

    public function test_tagihan_nonaktif_tidak_bisa_dibayar(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');
        $recurring = $this->makeRecurring($user, ['is_active' => false]);

        $this->actingAs($user)
            ->from(route('dashboard'))
            ->post(route('recurring.pay', $recurring->id))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_tagihan_tidak_dicatat_dua_kali_di_hari_yang_sama(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');
        $recurring = $this->makeRecurring($user);

        $this->actingAs($user)->post(route('recurring.pay', $recurring->id));
        $this->actingAs($user)
            ->from(route('dashboard'))
            ->post(route('recurring.pay', $recurring->id))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');

        $this->assertSame(1, Transaction::query()->where('user_id', $user->id)->count());
    }
}
