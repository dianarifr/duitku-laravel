<?php

namespace Tests\Feature;

use App\Livewire\TransactionForm;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TransactionFormTest extends TestCase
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

    private function makeCategory(User $user, string $name, string $type = 'pengeluaran'): Category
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

    public function test_halaman_form_transaksi_tampil(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');

        $this->actingAs($user)
            ->get(route('transaksi.baru'))
            ->assertOk()
            ->assertSee('Catat pengeluaran')
            ->assertSee('Nominal transaksi')
            ->assertSee('data-currency-input', false)
            ->assertSee('wire:model.blur="amount"', false);

        $this->actingAs($user)
            ->get(route('transaksi.baru', ['type' => 'pemasukan']))
            ->assertOk()
            ->assertSee('Catat pemasukan')
            ->assertSee('data-currency-input', false);
    }

    public function test_buat_transaksi_pengeluaran(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');
        $category = $this->makeCategory($user, 'Makan & Minuman');

        $this->actingAs($user);

        Livewire::test(TransactionForm::class)
            ->assertSet('type', 'pengeluaran')
            ->assertSet('date', '2026-12-23')
            ->set('amount', '25000')
            ->assertSet('amount', '25.000')
            ->set('categoryId', $category->id)
            ->set('date', '2026-12-22')
            ->set('paymentMethod', 'cash')
            ->set('note', 'Makan siang')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseCount('transactions', 1);
        $transaction = Transaction::query()->firstOrFail();
        $this->assertSame($user->id, $transaction->user_id);
        $this->assertSame($category->id, $transaction->category_id);
        $this->assertEquals(25000, (float) $transaction->amount);
        $this->assertSame('pengeluaran', $transaction->type);
        $this->assertSame('cash', $transaction->payment_method);
        $this->assertSame('Makan siang', $transaction->note);
        $this->assertSame('2026-12-22', $transaction->date->toDateString());
    }

    public function test_buat_transaksi_pemasukan(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');
        $salary = $this->makeCategory($user, 'Gaji', 'pemasukan');

        $this->actingAs($user);

        Livewire::test(TransactionForm::class)
            ->call('setType', 'pemasukan')
            ->assertSet('type', 'pemasukan')
            ->set('amount', '7.500.000')
            ->set('categoryId', $salary->id)
            ->set('date', '2026-12-01')
            ->set('paymentMethod', 'transfer')
            ->set('note', 'Gaji bulanan')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'category_id' => $salary->id,
            'type' => 'pemasukan',
            'payment_method' => 'transfer',
            'note' => 'Gaji bulanan',
        ]);
    }

    public function test_validasi_nominal_dan_kategori(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');
        $other = $this->makeUser('Siti', 'siti@example.com');
        $incomeCategory = $this->makeCategory($user, 'Gaji', 'pemasukan');
        $otherCategory = $this->makeCategory($other, 'Makan');

        $this->actingAs($user);

        Livewire::test(TransactionForm::class)
            ->set('amount', '0')
            ->call('save')
            ->assertHasErrors(['amount', 'categoryId']);

        // Kategori pemasukan tidak boleh dipakai untuk pengeluaran.
        Livewire::test(TransactionForm::class)
            ->set('type', 'pengeluaran')
            ->set('amount', '10.000')
            ->set('categoryId', $incomeCategory->id)
            ->set('date', '2026-12-23')
            ->call('save')
            ->assertHasErrors(['categoryId']);

        // Kategori milik user lain ditolak.
        Livewire::test(TransactionForm::class)
            ->set('type', 'pengeluaran')
            ->set('amount', '10.000')
            ->set('categoryId', $otherCategory->id)
            ->set('date', '2026-12-23')
            ->call('save')
            ->assertHasErrors(['categoryId']);

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_ganti_tipe_mereset_kategori_terpilih(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');
        $category = $this->makeCategory($user, 'Makan');

        $this->actingAs($user);

        Livewire::test(TransactionForm::class)
            ->set('categoryId', $category->id)
            ->call('setType', 'pemasukan')
            ->assertSet('type', 'pemasukan')
            ->assertSet('categoryId', '');
    }

    public function test_edit_transaksi_sendiri(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');
        $category = $this->makeCategory($user, 'Makan');

        $transaction = Transaction::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'amount' => 25000,
            'note' => 'Makan siang',
            'date' => '2026-12-22',
            'type' => 'pengeluaran',
            'payment_method' => 'cash',
        ]);

        $this->actingAs($user);

        Livewire::test(TransactionForm::class, ['transaction' => $transaction->id])
            ->assertSet('amount', '25.000')
            ->assertSet('categoryId', $category->id)
            ->assertSet('note', 'Makan siang')
            ->assertSet('date', '2026-12-22')
            ->set('amount', '30.000')
            ->set('note', 'Makan malam')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('laporan'));

        $transaction->refresh();
        $this->assertEquals(30000, (float) $transaction->amount);
        $this->assertSame('Makan malam', $transaction->note);
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_tidak_bisa_mengedit_transaksi_user_lain(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $userA = $this->makeUser('Budi', 'budi@example.com');
        $userB = $this->makeUser('Siti', 'siti@example.com');
        $categoryB = $this->makeCategory($userB, 'Makan');

        $otherTransaction = Transaction::create([
            'user_id' => $userB->id,
            'category_id' => $categoryB->id,
            'amount' => 50000,
            'note' => 'Punya Siti',
            'date' => '2026-12-22',
            'type' => 'pengeluaran',
            'payment_method' => 'cash',
        ]);

        $this->actingAs($userA)
            ->get(route('transaksi.edit', $otherTransaction->id))
            ->assertNotFound();

        $this->actingAs($userA);
        Livewire::test(TransactionForm::class, ['transaction' => $otherTransaction->id])
            ->assertNotFound();

        $this->assertDatabaseHas('transactions', [
            'id' => $otherTransaction->id,
            'note' => 'Punya Siti',
            'deleted_at' => null,
        ]);
    }

    public function test_tampering_transaction_id_tidak_bisa_mengubah_transaksi_user_lain(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $userA = $this->makeUser('Budi', 'budi@example.com');
        $userB = $this->makeUser('Siti', 'siti@example.com');
        $categoryA = $this->makeCategory($userA, 'Makan');
        $categoryB = $this->makeCategory($userB, 'Makan');

        $otherTransaction = Transaction::create([
            'user_id' => $userB->id,
            'category_id' => $categoryB->id,
            'amount' => 50000,
            'note' => 'Punya Siti',
            'date' => '2026-12-22',
            'type' => 'pengeluaran',
            'payment_method' => 'cash',
        ]);

        $this->actingAs($userA);

        Livewire::test(TransactionForm::class)
            ->set('transactionId', $otherTransaction->id)
            ->set('amount', '10.000')
            ->set('categoryId', $categoryA->id)
            ->set('date', '2026-12-23')
            ->call('save')
            ->assertNotFound();

        $this->assertDatabaseHas('transactions', [
            'id' => $otherTransaction->id,
            'user_id' => $userB->id,
            'amount' => 50000,
            'note' => 'Punya Siti',
        ]);
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_saran_catatan_dari_transaksi_sebelumnya(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');
        $category = $this->makeCategory($user, 'Makan');

        Transaction::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'amount' => 25000,
            'note' => 'Makan siang kantor',
            'date' => '2026-12-22',
            'type' => 'pengeluaran',
            'payment_method' => 'cash',
        ]);

        $this->actingAs($user);

        Livewire::test(TransactionForm::class)
            ->set('note', 'makan')
            ->assertSee('Makan siang kantor')
            ->call('applySuggestion', 0)
            ->assertSet('note', 'Makan siang kantor');
    }
}
