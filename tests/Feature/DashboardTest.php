<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\User;
use App\Services\DashboardService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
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

    public function test_dashboard_hanya_menghitung_data_milik_user_yang_login(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $userA = $this->makeUser('Budi', 'budi@example.com', 25);
        $userB = $this->makeUser('Siti', 'siti@example.com', 25);

        $food = Category::create(['user_id' => $userA->id, 'name' => 'Makan', 'type' => 'pengeluaran', 'icon' => '🍔', 'color' => '#3B82F6', 'budget' => 125000]);
        $transport = Category::create(['user_id' => $userA->id, 'name' => 'Transportasi', 'type' => 'pengeluaran', 'icon' => '🚌', 'color' => '#10B981', 'budget' => 0]);
        $fun = Category::create(['user_id' => $userA->id, 'name' => 'Hiburan', 'type' => 'pengeluaran', 'icon' => '🎬', 'color' => '#F59E0B', 'budget' => 0]);
        $income = Category::create(['user_id' => $userA->id, 'name' => 'Gaji', 'type' => 'pemasukan', 'icon' => '💼', 'color' => '#3F6B4A', 'budget' => 0]);

        Transaction::create(['user_id' => $userA->id, 'category_id' => $income->id, 'amount' => 1000000, 'note' => 'Gaji', 'date' => '2026-12-01', 'type' => 'pemasukan', 'payment_method' => 'transfer']);
        Transaction::create(['user_id' => $userA->id, 'category_id' => $food->id, 'amount' => 100000, 'note' => 'Makan siang', 'date' => '2026-12-02', 'type' => 'pengeluaran', 'payment_method' => 'cash']);
        Transaction::create(['user_id' => $userA->id, 'category_id' => $transport->id, 'amount' => 50000, 'note' => 'Ojek', 'date' => '2026-12-23', 'type' => 'pengeluaran', 'payment_method' => 'cash']);
        $deleted = Transaction::create(['user_id' => $userA->id, 'category_id' => $food->id, 'amount' => 999000, 'note' => 'Dihapus', 'date' => '2026-12-23', 'type' => 'pengeluaran', 'payment_method' => 'cash']);
        $deleted->delete();
        Transaction::create(['user_id' => $userA->id, 'category_id' => $food->id, 'amount' => 70000, 'note' => 'Periode lalu', 'date' => '2026-11-24', 'type' => 'pengeluaran', 'payment_method' => 'cash']);

        $mutationId = '11111111-1111-1111-1111-111111111111';
        Transaction::create(['user_id' => $userA->id, 'category_id' => $income->id, 'amount' => 200000, 'note' => '[KELUAR] pindah', 'date' => '2026-12-03', 'type' => 'mutasi', 'payment_method' => 'cash', 'related_id' => $mutationId]);
        Transaction::create(['user_id' => $userA->id, 'category_id' => $income->id, 'amount' => 200000, 'note' => '[MASUK] pindah', 'date' => '2026-12-03', 'type' => 'mutasi', 'payment_method' => 'transfer', 'related_id' => $mutationId]);

        $categoryB = Category::create(['user_id' => $userB->id, 'name' => 'Makan', 'type' => 'pengeluaran', 'icon' => '🍔', 'color' => '#3B82F6', 'budget' => 300000]);
        Transaction::create(['user_id' => $userB->id, 'category_id' => $categoryB->id, 'amount' => 5000000, 'note' => 'Gaji Siti', 'date' => '2026-12-05', 'type' => 'pemasukan', 'payment_method' => 'transfer']);
        Transaction::create(['user_id' => $userB->id, 'category_id' => $categoryB->id, 'amount' => 800000, 'note' => 'Belanja Siti', 'date' => '2026-12-05', 'type' => 'pengeluaran', 'payment_method' => 'cash']);

        RecurringTransaction::create(['user_id' => $userA->id, 'category_id' => $fun->id, 'amount' => 300000, 'note' => 'Langganan film', 'billing_date' => 22, 'payment_method' => 'transfer', 'is_active' => true]);
        RecurringTransaction::create(['user_id' => $userA->id, 'category_id' => $food->id, 'amount' => 400000, 'note' => 'Sudah bayar', 'billing_date' => 22, 'payment_method' => 'transfer', 'is_active' => true]);
        RecurringTransaction::create(['user_id' => $userA->id, 'category_id' => $fun->id, 'amount' => 100000, 'note' => 'Nonaktif', 'billing_date' => 22, 'payment_method' => 'transfer', 'is_active' => false]);

        $data = app(DashboardService::class)->forUser($userA);

        $this->assertEquals(1000000, $data['summary']['income']);
        $this->assertEquals(150000, $data['summary']['expense']);
        $this->assertEquals(850000, $data['summary']['total']);
        $this->assertEquals(-350000, $data['wallet']['dompet']);
        $this->assertEquals(1200000, $data['wallet']['bank']);
        $this->assertTrue($data['has_input_today']);
        $this->assertSame('2026-11-25', $data['period']['start']);
        $this->assertSame('2026-12-24', $data['period']['end']);

        $foodMonitoring = collect($data['budget_monitoring'])->firstWhere('id', $food->id);
        $this->assertEquals(100000, $foodMonitoring['used']);
        $this->assertEquals(80, $foodMonitoring['raw_percentage']);
        $this->assertFalse($foodMonitoring['is_over_budget']);

        $this->assertCount(1, $data['critical_budgets']);
        $this->assertSame($food->id, $data['critical_budgets'][0]['id']);

        $this->assertCount(1, $data['pending_recurring']);
        $this->assertSame('Langganan film', $data['pending_recurring'][0]['note']);
        $this->assertSame('2026-12-22', $data['pending_recurring'][0]['due_date']);
    }

    public function test_dashboard_memakai_tanggal_hari_ini_wib(): void
    {
        Carbon::setTestNow('2026-12-25 05:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com', 25);
        $category = Category::create(['user_id' => $user->id, 'name' => 'Makan', 'type' => 'pengeluaran', 'icon' => '🍔', 'color' => '#3B82F6', 'budget' => 0]);

        Transaction::create(['user_id' => $user->id, 'category_id' => $category->id, 'amount' => 50000, 'note' => 'Sarapan', 'date' => '2026-12-25', 'type' => 'pengeluaran', 'payment_method' => 'cash']);

        $data = app(DashboardService::class)->forUser($user);

        $this->assertTrue($data['has_input_today']);
        $this->assertSame('2026-12-25', $data['period']['start']);
        $this->assertSame('2027-01-24', $data['period']['end']);
        $this->assertSame(31, $data['payday_progress']['days_left']);
        $this->assertEqualsWithDelta(0, $data['payday_progress']['progress'], 0.01);
        $this->assertSame('25 Des', $data['payday_progress']['today_label']);
    }

    public function test_modal_tagihan_rutin_muncul_saat_ada_yang_jatuh_tempo(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com', 25);
        $category = Category::create([
            'user_id' => $user->id,
            'name' => 'Tagihan',
            'type' => 'pengeluaran',
            'icon' => '🌐',
            'color' => '#3B82F6',
            'budget' => 0,
        ]);

        RecurringTransaction::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'amount' => 300000,
            'note' => 'Internet',
            'billing_date' => 22,
            'payment_method' => 'transfer',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tagihan rutin tersedia')
            ->assertSee('recurring-modal')
            ->assertSee('Bayar');
    }

    public function test_modal_tagihan_rutin_tidak_muncul_tanpa_tagihan_jatuh_tempo(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com', 25);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Tagihan rutin tersedia')
            ->assertDontSee('recurring-modal');
    }

    public function test_halaman_dashboard_menampilkan_data_user_yang_login(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $userA = $this->makeUser('Budi', 'budi@example.com', 25);
        $userB = $this->makeUser('Siti', 'siti@example.com', 25);

        Transaction::create(['user_id' => $userA->id, 'category_id' => null, 'amount' => 250000, 'note' => 'Pemasukan Budi', 'date' => '2026-12-01', 'type' => 'pemasukan', 'payment_method' => 'cash']);
        Transaction::create(['user_id' => $userB->id, 'category_id' => null, 'amount' => 5000000, 'note' => 'Pemasukan Siti', 'date' => '2026-12-01', 'type' => 'pemasukan', 'payment_method' => 'transfer']);

        $this->actingAs($userA)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Budi')
            ->assertSee('Rp 250.000')
            ->assertDontSee('Rp 5.000.000');
    }

    public function test_kartu_monitoring_budget_menautkan_ke_laporan_filter_kategori(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com', 25);

        $food = Category::create([
            'user_id' => $user->id,
            'name' => 'Makan',
            'type' => 'pengeluaran',
            'icon' => '🍔',
            'color' => '#3B82F6',
            'budget' => 500000,
        ]);
        $transport = Category::create([
            'user_id' => $user->id,
            'name' => 'Transportasi',
            'type' => 'pengeluaran',
            'icon' => '🚌',
            'color' => '#10B981',
            'budget' => 200000,
        ]);

        Transaction::create([
            'user_id' => $user->id,
            'category_id' => $food->id,
            'amount' => 100000,
            'note' => 'Makan siang',
            'date' => '2026-12-02',
            'type' => 'pengeluaran',
            'payment_method' => 'cash',
        ]);
        Transaction::create([
            'user_id' => $user->id,
            'category_id' => $transport->id,
            'amount' => 50000,
            'note' => 'Ojek',
            'date' => '2026-12-03',
            'type' => 'pengeluaran',
            'payment_method' => 'cash',
        ]);

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('href="'.route('laporan', ['category' => $food->id]).'"', false)
            ->assertSee('href="'.route('laporan', ['category' => $transport->id]).'"', false);

        $this->actingAs($user)
            ->get(route('laporan', ['category' => $food->id]))
            ->assertOk()
            ->assertSee('Makan siang')
            ->assertDontSee('Ojek');
    }
}
