<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_halaman_login_tampil(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk dengan Google');
    }

    public function test_pesan_flash_sukses_diteruskan_ke_toast_global(): void
    {
        $user = User::create([
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'password' => null,
        ]);
        $user->profile()->create(['payday' => 25]);

        $this->actingAs($user)
            ->withSession(['success' => 'Transaksi berhasil disimpan.'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-duitku-flash', false)
            ->assertSee('data-toast-type="success"', false)
            ->assertSee('data-toast-message="Transaksi berhasil disimpan."', false)
            ->assertDontSee('class="pointer-events-none fixed inset-x-0 top-4', false);
    }

    public function test_pesan_flash_gagal_diteruskan_ke_toast_global(): void
    {
        $user = User::create([
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'password' => null,
        ]);
        $user->profile()->create(['payday' => 25]);

        $this->actingAs($user)
            ->withSession(['error' => 'Tagihan rutin ini sedang tidak aktif.'])
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-toast-type="error"', false)
            ->assertSee('data-toast-message="Tagihan rutin ini sedang tidak aktif."', false);
    }

    public function test_semua_halaman_utama_menampilkan_data_nyata_user_login(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = User::create([
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'password' => null,
        ]);
        $user->profile()->create(['payday' => 25]);

        $other = User::create([
            'name' => 'Siti',
            'email' => 'siti@example.com',
            'password' => null,
        ]);
        $other->profile()->create(['payday' => 25]);

        $food = Category::create([
            'user_id' => $user->id,
            'name' => 'Makan & Minuman',
            'type' => 'pengeluaran',
            'icon' => '🍔',
            'color' => '#3B82F6',
            'budget' => 1000000,
        ]);
        $bill = Category::create([
            'user_id' => $user->id,
            'name' => 'Tagihan',
            'type' => 'pengeluaran',
            'icon' => '🌐',
            'color' => '#8B5CF6',
            'budget' => 0,
        ]);
        $salary = Category::create([
            'user_id' => $user->id,
            'name' => 'Gaji',
            'type' => 'pemasukan',
            'icon' => '💼',
            'color' => '#10B981',
            'budget' => 0,
        ]);

        $otherCategory = Category::create([
            'user_id' => $other->id,
            'name' => 'Rahasia Siti',
            'type' => 'pengeluaran',
            'icon' => '🤫',
            'color' => '#EF4444',
            'budget' => 0,
        ]);

        Transaction::create([
            'user_id' => $user->id,
            'category_id' => $salary->id,
            'amount' => 2000000,
            'note' => 'Gaji Desember',
            'date' => '2026-12-01',
            'type' => 'pemasukan',
            'payment_method' => 'transfer',
        ]);
        Transaction::create([
            'user_id' => $user->id,
            'category_id' => $food->id,
            'amount' => 250000,
            'note' => 'Makan siang',
            'date' => '2026-12-02',
            'type' => 'pengeluaran',
            'payment_method' => 'cash',
        ]);
        Transaction::create([
            'user_id' => $other->id,
            'category_id' => $otherCategory->id,
            'amount' => 900000,
            'note' => 'Belanja Siti',
            'date' => '2026-12-02',
            'type' => 'pengeluaran',
            'payment_method' => 'cash',
        ]);
        RecurringTransaction::create([
            'user_id' => $user->id,
            'category_id' => $bill->id,
            'amount' => 300000,
            'note' => 'Internet rumah',
            'billing_date' => 20,
            'payment_method' => 'transfer',
            'is_active' => true,
        ]);

        $this->actingAs($user);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Saldo keseluruhan')
            ->assertSee('Rp 1.750.000')
            ->assertSee('Rp 2.000.000')
            ->assertSee('Rp 250.000')
            ->assertSee('Makan &amp; Minuman', false)
            ->assertSee('Internet rumah')
            ->assertSee('Tandai sudah bayar')
            ->assertDontSee('Rahasia Siti');

        $this->get(route('laporan'))
            ->assertOk()
            ->assertSee('Laporan transaksi')
            ->assertSee('Rp 1.750.000')
            ->assertSee('Makan &amp; Minuman', false)
            ->assertSee('Makan siang')
            ->assertSee('Gaji Desember')
            ->assertDontSee('Belanja Siti');

        $this->get(route('kategori'))
            ->assertOk()
            ->assertSee('Pengaturan')
            ->assertSee('Makan &amp; Minuman', false)
            ->assertSee('Rp 250.000')
            ->assertSee('25%')
            ->assertDontSee('Rahasia Siti');

        $this->get(route('statistik'))
            ->assertOk()
            ->assertSee('Analisis keuangan')
            ->assertSee('Proporsi pengeluaran')
            ->assertSee('Makan &amp; Minuman', false)
            ->assertSee('Rp 250.000')
            ->assertSee('100,0% dari total')
            ->assertDontSee('Rahasia Siti');

        $this->get(route('statistik', ['type' => 'pemasukan']))
            ->assertOk()
            ->assertSee('Proporsi pemasukan')
            ->assertSee('Gaji')
            ->assertSee('Rp 2.000.000')
            ->assertSee('100,0% dari total');

        $this->get(route('transaksi.baru'))
            ->assertOk()
            ->assertSee('Catat pengeluaran')
            ->assertSee('Makan &amp; Minuman', false)
            ->assertDontSee('Rahasia Siti');

        $this->get(route('transaksi.baru', ['type' => 'pemasukan']))
            ->assertOk()
            ->assertSee('Catat pemasukan')
            ->assertSee('Gaji')
            ->assertDontSee('Rahasia Siti');

        $this->get(route('mutasi.baru'))
            ->assertOk()
            ->assertSee('Mutasi saldo')
            ->assertSee('Gaji')
            ->assertDontSee('Rahasia Siti');
    }
}
