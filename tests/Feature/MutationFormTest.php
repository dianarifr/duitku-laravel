<?php

namespace Tests\Feature;

use App\Livewire\MutationForm;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class MutationFormTest extends TestCase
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

    private function makeCategory(User $user, string $name, string $type = 'pemasukan'): Category
    {
        return Category::create([
            'user_id' => $user->id,
            'name' => $name,
            'type' => $type,
            'icon' => '🔄',
            'color' => '#4F46E5',
            'budget' => 0,
        ]);
    }

    private function makeMutationPair(User $user, Category $category, float $amount = 500000, string $note = 'Tarik tunai', string $source = 'cash'): array
    {
        $relatedId = (string) Str::uuid();
        $destination = $source === 'cash' ? 'transfer' : 'cash';

        $out = Transaction::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'amount' => $amount,
            'note' => trim('[KELUAR] '.$note),
            'date' => '2026-12-22',
            'type' => 'mutasi',
            'payment_method' => $source,
            'related_id' => $relatedId,
        ]);

        $in = Transaction::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'amount' => $amount,
            'note' => trim('[MASUK] '.$note),
            'date' => '2026-12-22',
            'type' => 'mutasi',
            'payment_method' => $destination,
            'related_id' => $relatedId,
        ]);

        return [$out, $in];
    }

    public function test_halaman_form_mutasi_tampil(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');

        $this->actingAs($user)
            ->get(route('mutasi.baru'))
            ->assertOk()
            ->assertSee('Mutasi saldo')
            ->assertSee('Nominal mutasi')
            ->assertSee('data-currency-input', false)
            ->assertSee('wire:model.blur="amount"', false);
    }

    public function test_buat_mutasi_menyimpan_dua_baris_dengan_related_id_sama(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');
        $category = $this->makeCategory($user, 'Mutasi saldo', 'pemasukan');

        $this->actingAs($user);

        Livewire::test(MutationForm::class)
            ->assertSet('date', '2026-12-23')
            ->assertSet('source', 'transfer')
            ->set('amount', '500000')
            ->assertSet('amount', '500.000')
            ->set('categoryId', $category->id)
            ->set('date', '2026-12-22')
            ->set('source', 'cash')
            ->set('note', 'Tarik tunai')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $rows = Transaction::query()->where('type', 'mutasi')->get();
        $this->assertCount(2, $rows);

        $out = $rows->first(fn (Transaction $row) => str_contains((string) $row->note, '[KELUAR]'));
        $in = $rows->first(fn (Transaction $row) => str_contains((string) $row->note, '[MASUK]'));

        $this->assertNotNull($out);
        $this->assertNotNull($in);
        $this->assertSame($out->related_id, $in->related_id);
        $this->assertSame($user->id, $out->user_id);
        $this->assertSame($category->id, $out->category_id);
        $this->assertEquals(500000, (float) $out->amount);
        $this->assertEquals(500000, (float) $in->amount);
        $this->assertSame('cash', $out->payment_method);
        $this->assertSame('transfer', $in->payment_method);
        $this->assertSame('[KELUAR] Tarik tunai', $out->note);
        $this->assertSame('[MASUK] Tarik tunai', $in->note);
        $this->assertSame('2026-12-22', $out->date->toDateString());
    }

    public function test_validasi_mutasi_menolak_kategori_salah_dan_user_lain(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');
        $other = $this->makeUser('Siti', 'siti@example.com');
        $expenseCategory = $this->makeCategory($user, 'Makan', 'pengeluaran');
        $otherIncome = $this->makeCategory($other, 'Gaji', 'pemasukan');

        $this->actingAs($user);

        Livewire::test(MutationForm::class)
            ->set('amount', '0')
            ->call('save')
            ->assertHasErrors(['amount', 'categoryId']);

        Livewire::test(MutationForm::class)
            ->set('amount', '100.000')
            ->set('categoryId', $expenseCategory->id)
            ->set('date', '2026-12-23')
            ->call('save')
            ->assertHasErrors(['categoryId']);

        Livewire::test(MutationForm::class)
            ->set('amount', '100.000')
            ->set('categoryId', $otherIncome->id)
            ->set('date', '2026-12-23')
            ->call('save')
            ->assertHasErrors(['categoryId']);

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_edit_mutasi_menghapus_pasangan_lama_dan_membuat_pasangan_baru(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');
        $category = $this->makeCategory($user, 'Mutasi saldo', 'pemasukan');
        [$out, $in] = $this->makeMutationPair($user, $category, 500000, 'Tarik tunai', 'cash');

        $this->actingAs($user);

        Livewire::test(MutationForm::class, ['transaction' => $out->id])
            ->assertSet('amount', '500.000')
            ->assertSet('categoryId', $category->id)
            ->assertSet('note', 'Tarik tunai')
            ->assertSet('source', 'cash')
            ->assertSet('date', '2026-12-22')
            ->set('amount', '600000')
            ->set('source', 'transfer')
            ->set('note', 'Pindah ke bank')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('laporan'));

        $this->assertSoftDeleted('transactions', ['id' => $out->id]);
        $this->assertSoftDeleted('transactions', ['id' => $in->id]);
        $this->assertSame(2, Transaction::query()->where('type', 'mutasi')->count());

        $newOut = Transaction::query()->where('note', '[KELUAR] Pindah ke bank')->firstOrFail();
        $newIn = Transaction::query()->where('note', '[MASUK] Pindah ke bank')->firstOrFail();

        $this->assertSame($newOut->related_id, $newIn->related_id);
        $this->assertNotSame($out->related_id, $newOut->related_id);
        $this->assertEquals(600000, (float) $newOut->amount);
        $this->assertSame('transfer', $newOut->payment_method);
        $this->assertSame('cash', $newIn->payment_method);
    }

    public function test_hapus_mutasi_menghapus_kedua_sisi(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');
        $category = $this->makeCategory($user, 'Mutasi saldo', 'pemasukan');
        [$out, $in] = $this->makeMutationPair($user, $category);

        $this->actingAs($user);

        Livewire::test(MutationForm::class, ['transaction' => $out->id])
            ->assertSee('data-confirm-wire="delete"', false)
            ->assertSee('data-confirm-tone="danger"', false)
            ->assertDontSee('wire:confirm', false)
            ->call('delete')
            ->assertRedirect(route('laporan'));

        $this->assertSoftDeleted('transactions', ['id' => $out->id]);
        $this->assertSoftDeleted('transactions', ['id' => $in->id]);
        $this->assertSame(0, Transaction::query()->where('type', 'mutasi')->count());
    }

    public function test_tidak_bisa_mengedit_atau_menghapus_mutasi_user_lain(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $userA = $this->makeUser('Budi', 'budi@example.com');
        $userB = $this->makeUser('Siti', 'siti@example.com');
        $categoryB = $this->makeCategory($userB, 'Mutasi saldo', 'pemasukan');
        [$outB, $inB] = $this->makeMutationPair($userB, $categoryB);

        $this->actingAs($userA)
            ->get(route('mutasi.edit', $outB->id))
            ->assertNotFound();

        $this->actingAs($userA);
        Livewire::test(MutationForm::class, ['transaction' => $outB->id])
            ->assertNotFound();

        $this->assertDatabaseHas('transactions', ['id' => $outB->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('transactions', ['id' => $inB->id, 'deleted_at' => null]);
    }

    public function test_tampering_transaction_id_tidak_bisa_menghapus_mutasi_user_lain(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $userA = $this->makeUser('Budi', 'budi@example.com');
        $userB = $this->makeUser('Siti', 'siti@example.com');
        $categoryB = $this->makeCategory($userB, 'Mutasi saldo', 'pemasukan');
        [$outB, $inB] = $this->makeMutationPair($userB, $categoryB);

        $this->actingAs($userA);

        Livewire::test(MutationForm::class)
            ->set('transactionId', $outB->id)
            ->call('delete')
            ->assertNotFound();

        $this->assertDatabaseHas('transactions', ['id' => $outB->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('transactions', ['id' => $inB->id, 'deleted_at' => null]);
    }
}
