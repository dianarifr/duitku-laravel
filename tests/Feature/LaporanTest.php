<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use App\Services\LaporanService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanTest extends TestCase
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

    private function makeCategory(User $user, string $name = 'Makan', string $type = 'pengeluaran'): Category
    {
        return Category::create([
            'user_id' => $user->id,
            'name' => $name,
            'type' => $type,
            'icon' => '🍔',
            'color' => '#3B82F6',
            'budget' => 0,
        ]);
    }

    public function test_default_filter_mengikuti_siklus_gaji_user(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com', 25);
        $category = $this->makeCategory($user);

        Transaction::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'amount' => 100000,
            'note' => 'Di dalam siklus',
            'date' => '2026-12-01',
            'type' => 'pengeluaran',
            'payment_method' => 'cash',
        ]);

        Transaction::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'amount' => 200000,
            'note' => 'Di luar siklus',
            'date' => '2026-11-24',
            'type' => 'pengeluaran',
            'payment_method' => 'cash',
        ]);

        $this->actingAs($user)
            ->get(route('laporan'))
            ->assertOk()
            ->assertSee('Di dalam siklus')
            ->assertDontSee('Di luar siklus')
            ->assertSee('25 Nov - 24 Des');
    }

    public function test_laporan_hanya_menampilkan_data_milik_user_yang_login(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $userA = $this->makeUser('Budi', 'budi@example.com');
        $userB = $this->makeUser('Siti', 'siti@example.com');
        $categoryB = $this->makeCategory($userB);

        Transaction::create([
            'user_id' => $userB->id,
            'category_id' => $categoryB->id,
            'amount' => 777000,
            'note' => 'Rahasia Siti',
            'date' => '2026-12-05',
            'type' => 'pengeluaran',
            'payment_method' => 'cash',
        ]);

        $this->actingAs($userA)
            ->get(route('laporan'))
            ->assertOk()
            ->assertDontSee('Rahasia Siti')
            ->assertSee('0 data');
    }

    public function test_filter_tipe_kategori_metode_dan_pencarian_bekerja(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');
        $food = $this->makeCategory($user, 'Makan & Minuman');
        $transport = $this->makeCategory($user, 'Transportasi');
        $salary = $this->makeCategory($user, 'Gaji', 'pemasukan');

        Transaction::create([
            'user_id' => $user->id,
            'category_id' => $salary->id,
            'amount' => 5000000,
            'note' => 'Gaji bulanan',
            'date' => '2026-12-01',
            'type' => 'pemasukan',
            'payment_method' => 'transfer',
        ]);
        Transaction::create([
            'user_id' => $user->id,
            'category_id' => $food->id,
            'amount' => 25000,
            'note' => 'Makan siang',
            'date' => '2026-12-02',
            'type' => 'pengeluaran',
            'payment_method' => 'cash',
        ]);
        Transaction::create([
            'user_id' => $user->id,
            'category_id' => $transport->id,
            'amount' => 45000,
            'note' => 'Isi bensin',
            'date' => '2026-12-03',
            'type' => 'pengeluaran',
            'payment_method' => 'transfer',
        ]);

        $this->actingAs($user)
            ->get(route('laporan', ['type' => 'pemasukan']))
            ->assertOk()
            ->assertSee('Gaji bulanan')
            ->assertDontSee('Makan siang');

        $this->actingAs($user)
            ->get(route('laporan', ['category' => $food->id]))
            ->assertOk()
            ->assertSee('Makan siang')
            ->assertDontSee('Isi bensin')
            ->assertDontSee('<details class="group" open', false)
            ->assertSee('<details class="group">', false)
            ->assertSee('bg-accent', false);

        $this->actingAs($user)
            ->get(route('laporan', ['method' => 'transfer']))
            ->assertOk()
            ->assertSee('Isi bensin')
            ->assertDontSee('Makan siang');

        $this->actingAs($user)
            ->get(route('laporan', ['q' => 'bensin']))
            ->assertOk()
            ->assertSee('Isi bensin')
            ->assertDontSee('Makan siang');

        $this->actingAs($user)
            ->get(route('laporan', ['q' => 'Transportasi']))
            ->assertOk()
            ->assertSee('Isi bensin')
            ->assertDontSee('Gaji bulanan');
    }

    public function test_pagination_membagi_hasil_per_20_data(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');

        for ($day = 1; $day <= 22; $day++) {
            $date = sprintf('2026-12-%02d', $day);

            if ($date > '2026-12-24') {
                continue;
            }

            Transaction::create([
                'user_id' => $user->id,
                'category_id' => null,
                'amount' => 10000,
                'note' => sprintf('Trx %02d', $day),
                'date' => $date,
                'type' => 'pengeluaran',
                'payment_method' => 'cash',
            ]);
        }

        $this->actingAs($user)
            ->get(route('laporan'))
            ->assertOk()
            ->assertSee('22 data')
            ->assertSee('Trx 22')
            ->assertDontSee('Trx 01')
            ->assertSee('Hal 1 / 2');

        $this->actingAs($user)
            ->get(route('laporan', ['page' => 2]))
            ->assertOk()
            ->assertSee('Trx 01')
            ->assertDontSee('Trx 22')
            ->assertSee('Hal 2 / 2');
    }

    public function test_ringkasan_menghitung_mutasi_hanya_dari_sisi_keluar(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');

        Transaction::create([
            'user_id' => $user->id,
            'category_id' => null,
            'amount' => 1000000,
            'note' => 'Gaji',
            'date' => '2026-12-01',
            'type' => 'pemasukan',
            'payment_method' => 'transfer',
        ]);
        Transaction::create([
            'user_id' => $user->id,
            'category_id' => null,
            'amount' => 250000,
            'note' => 'Belanja',
            'date' => '2026-12-02',
            'type' => 'pengeluaran',
            'payment_method' => 'cash',
        ]);

        $relatedId = '22222222-2222-2222-2222-222222222222';
        Transaction::create([
            'user_id' => $user->id,
            'category_id' => null,
            'amount' => 200000,
            'note' => '[KELUAR] pindah',
            'date' => '2026-12-03',
            'type' => 'mutasi',
            'payment_method' => 'cash',
            'related_id' => $relatedId,
        ]);
        Transaction::create([
            'user_id' => $user->id,
            'category_id' => null,
            'amount' => 200000,
            'note' => '[MASUK] pindah',
            'date' => '2026-12-03',
            'type' => 'mutasi',
            'payment_method' => 'transfer',
            'related_id' => $relatedId,
        ]);

        $report = app(LaporanService::class)->report($user, [
            'start' => '2026-11-25',
            'end' => '2026-12-24',
            'type' => null,
            'category' => null,
            'method' => null,
            'q' => null,
        ]);

        $this->assertEquals(1000000, $report['summary']['income']);
        $this->assertEquals(250000, $report['summary']['expense']);
        $this->assertEquals(200000, $report['summary']['mutation']);

        $this->actingAs($user)
            ->get(route('laporan'))
            ->assertOk()
            ->assertSee('Rp 750.000');
    }

    public function test_laporan_menampilkan_tautan_ubah_sesuai_jenis_transaksi(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');

        $regular = Transaction::create([
            'user_id' => $user->id,
            'category_id' => null,
            'amount' => 25000,
            'note' => 'Makan siang',
            'date' => '2026-12-02',
            'type' => 'pengeluaran',
            'payment_method' => 'cash',
        ]);

        $mutation = Transaction::create([
            'user_id' => $user->id,
            'category_id' => null,
            'amount' => 100000,
            'note' => '[KELUAR] pindah',
            'date' => '2026-12-03',
            'type' => 'mutasi',
            'payment_method' => 'cash',
            'related_id' => '44444444-4444-4444-4444-444444444444',
        ]);

        $this->actingAs($user)
            ->get(route('laporan'))
            ->assertOk()
            ->assertSee(route('transaksi.edit', $regular->id))
            ->assertSee(route('mutasi.edit', $mutation->id))
            ->assertDontSee('onsubmit="return confirm', false)
            ->assertSee('data-confirm-title="Hapus transaksi ini?"', false)
            ->assertSee('data-confirm-title="Hapus kedua sisi transaksi mutasi ini?"', false)
            ->assertSee('data-confirm-message="Catatan ini akan dihapus dari riwayat dan tidak dapat dibatalkan."', false)
            ->assertSee('data-confirm-label="Hapus"', false)
            ->assertSee('data-confirm-tone="danger"', false)
            ->assertSee('id="confirm-modal"', false);
    }

    public function test_hapus_transaksi_sendiri_dan_tolak_transaksi_user_lain(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $userA = $this->makeUser('Budi', 'budi@example.com');
        $userB = $this->makeUser('Siti', 'siti@example.com');

        $own = Transaction::create([
            'user_id' => $userA->id,
            'category_id' => null,
            'amount' => 25000,
            'note' => 'Makan siang',
            'date' => '2026-12-02',
            'type' => 'pengeluaran',
            'payment_method' => 'cash',
        ]);

        $other = Transaction::create([
            'user_id' => $userB->id,
            'category_id' => null,
            'amount' => 50000,
            'note' => 'Punya Siti',
            'date' => '2026-12-02',
            'type' => 'pengeluaran',
            'payment_method' => 'cash',
        ]);

        $this->actingAs($userA)
            ->delete(route('transaksi.destroy', $other->id))
            ->assertNotFound();

        $this->assertDatabaseHas('transactions', ['id' => $other->id, 'deleted_at' => null]);

        $this->actingAs($userA)
            ->delete(route('transaksi.destroy', $own->id))
            ->assertRedirect(route('laporan'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('transactions', ['id' => $own->id]);
    }

    public function test_hapus_mutasi_menghapus_kedua_sisi(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');
        $relatedId = '33333333-3333-3333-3333-333333333333';

        $out = Transaction::create([
            'user_id' => $user->id,
            'category_id' => null,
            'amount' => 100000,
            'note' => '[KELUAR] pindah',
            'date' => '2026-12-03',
            'type' => 'mutasi',
            'payment_method' => 'cash',
            'related_id' => $relatedId,
        ]);
        $in = Transaction::create([
            'user_id' => $user->id,
            'category_id' => null,
            'amount' => 100000,
            'note' => '[MASUK] pindah',
            'date' => '2026-12-03',
            'type' => 'mutasi',
            'payment_method' => 'transfer',
            'related_id' => $relatedId,
        ]);

        $this->actingAs($user)
            ->delete(route('transaksi.destroy', $out->id))
            ->assertRedirect(route('laporan'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('transactions', ['id' => $out->id]);
        $this->assertSoftDeleted('transactions', ['id' => $in->id]);
    }
}
