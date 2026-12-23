<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StatistikTest extends TestCase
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

    private function makeCategory(User $user, string $name, string $type = 'pengeluaran', string $icon = '🍔', string $color = '#3B82F6'): Category
    {
        return Category::create([
            'user_id' => $user->id,
            'name' => $name,
            'type' => $type,
            'icon' => $icon,
            'color' => $color,
            'budget' => 0,
        ]);
    }

    private function makeTransaction(User $user, ?Category $category, float $amount, string $date, string $type = 'pengeluaran'): Transaction
    {
        return Transaction::create([
            'user_id' => $user->id,
            'category_id' => $category?->id,
            'amount' => $amount,
            'note' => 'Transaksi test',
            'date' => $date,
            'type' => $type,
            'payment_method' => 'cash',
        ]);
    }

    public function test_statistik_default_menghitung_pengeluaran_per_kategori_dalam_siklus_user(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com', 25);
        $other = $this->makeUser('Siti', 'siti@example.com', 25);

        $makan = $this->makeCategory($user, 'Makan & Minuman', 'pengeluaran', '🍔', '#3B82F6');
        $transport = $this->makeCategory($user, 'Transportasi', 'pengeluaran', '🚌', '#10B981');
        $salary = $this->makeCategory($user, 'Gaji', 'pemasukan', '💼', '#3F6B4A');
        $otherCategory = $this->makeCategory($other, 'Rahasia Siti', 'pengeluaran', '🤫', '#EF4444');

        // Siklus payday 25 pada 23 Des 2026: 25 Nov - 24 Des.
        $this->makeTransaction($user, $makan, 300000, '2026-12-01');
        $this->makeTransaction($user, $transport, 100000, '2026-12-02');
        $this->makeTransaction($user, $makan, 100000, '2026-12-03');
        $this->makeTransaction($user, $makan, 200000, '2026-11-20'); // di luar siklus
        $this->makeTransaction($user, $salary, 1000000, '2026-12-01', 'pemasukan');
        $this->makeTransaction($other, $otherCategory, 900000, '2026-12-01');

        $this->actingAs($user)
            ->get(route('statistik'))
            ->assertOk()
            ->assertSee('Analisis keuangan')
            ->assertSee('Proporsi pengeluaran')
            ->assertSee('Rp 500.000')
            ->assertSee('Makan &amp; Minuman', false)
            ->assertSee('Transportasi')
            ->assertSee('80,0% dari total')
            ->assertSee('20,0% dari total')
            ->assertSee('Rp 17.241')
            ->assertDontSee('Rahasia Siti')
            ->assertDontSee('900.000')
            ->assertDontSee('Gaji');

        $this->actingAs($user)
            ->get(route('statistik', ['type' => 'pemasukan']))
            ->assertOk()
            ->assertSee('Proporsi pemasukan')
            ->assertSee('Rp 1.000.000')
            ->assertSee('Gaji')
            ->assertSee('100,0% dari total')
            ->assertDontSee('Makan &amp; Minuman', false);
    }

    public function test_statistik_menampilkan_kondisi_kosong(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');

        $this->actingAs($user)
            ->get(route('statistik'))
            ->assertOk()
            ->assertSee('Belum ada data transaksi.')
            ->assertSee('Rp 0')
            ->assertDontSee('Rincian per kategori');
    }

    public function test_transaksi_tanpa_kategori_dikelompokkan_sebagai_lainnya(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');
        $this->makeTransaction($user, null, 50000, '2026-12-01');

        $this->actingAs($user)
            ->get(route('statistik'))
            ->assertOk()
            ->assertSee('Lainnya')
            ->assertSee('Rp 50.000')
            ->assertSee('100,0% dari total');
    }
}
