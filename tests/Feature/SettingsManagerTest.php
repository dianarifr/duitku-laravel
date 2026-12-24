<?php

namespace Tests\Feature;

use App\Livewire\SettingsManager;
use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsManagerTest extends TestCase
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

    private function makeCategory(User $user, string $name, array $attributes = []): Category
    {
        return Category::create(array_merge([
            'user_id' => $user->id,
            'name' => $name,
            'type' => 'pengeluaran',
            'icon' => '🍔',
            'color' => '#3B82F6',
            'budget' => 0,
        ], $attributes));
    }

    private function makeRecurring(User $user, ?Category $category, array $attributes = []): RecurringTransaction
    {
        return RecurringTransaction::create(array_merge([
            'user_id' => $user->id,
            'category_id' => $category?->id,
            'amount' => 300000,
            'note' => 'Internet',
            'billing_date' => 10,
            'payment_method' => 'transfer',
            'is_active' => true,
        ], $attributes));
    }

    public function test_halaman_pengaturan_menampilkan_kategori_dan_pemakaian_budget_user(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com', 25);
        $other = $this->makeUser('Siti', 'siti@example.com', 25);

        $category = $this->makeCategory($user, 'Makan & Minuman', ['budget' => 1000000]);
        $this->makeCategory($other, 'Kategori Siti');
        $this->makeRecurring($user, $category, ['note' => 'Internet rumah']);

        Transaction::create([
            'user_id' => $user->id,
            'category_id' => $category->id,
            'amount' => 250000,
            'note' => 'Makan siang',
            'date' => '2026-12-01',
            'type' => 'pengeluaran',
            'payment_method' => 'cash',
        ]);

        $this->actingAs($user)
            ->get(route('kategori'))
            ->assertOk()
            ->assertSee('Pengaturan')
            ->assertSee('Makan &amp; Minuman', false)
            ->assertSee('Rp 250.000')
            ->assertSee('25%')
            ->assertDontSee('Kategori Siti');

        $this->actingAs($user);

        Livewire::test(SettingsManager::class)
            ->assertSee('Makan & Minuman')
            ->assertSee('data-confirm-wire="deleteCategory"', false)
            ->assertSee('data-confirm-tone="danger"', false)
            ->assertDontSee('openDeleteCategory', false)
            ->assertDontSee('cancelDeleteCategory', false)
            ->set('search', 'Makan')
            ->assertSee('Makan & Minuman')
            ->assertDontSee('Kategori Siti')
            ->set('search', '')
            ->call('setTab', 'recurring')
            ->assertSet('activeTab', 'recurring')
            ->assertSee('Internet rumah')
            ->assertSee('data-confirm-wire="deleteRecurring"', false)
            ->set('search', 'Tidak ada')
            ->assertSee('Tagihan tidak ditemukan.');
    }

    public function test_buat_dan_ubah_kategori_sendiri(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');

        $this->actingAs($user);

        Livewire::test(SettingsManager::class)
            ->call('openCreateCategory')
            ->assertSet('showCategoryModal', true)
            ->assertSee('data-currency-input', false)
            ->assertSee('wire:model.blur="categoryBudget"', false)
            ->set('categoryName', 'Transportasi')
            ->set('categoryIcon', '🚌')
            ->set('categoryColor', '#10B981')
            ->set('categoryBudget', '600000')
            ->assertSet('categoryBudget', '600.000')
            ->call('saveCategory')
            ->assertHasNoErrors()
            ->assertSet('showCategoryModal', false)
            ->assertSet('feedback', 'Kategori baru berhasil disimpan.')
            ->assertDispatched('duitku-toast', message: 'Kategori baru berhasil disimpan.', type: 'success')
            ->assertDontSee('wire:click="dismissFeedback"', false);

        $category = Category::query()->where('user_id', $user->id)->where('name', 'Transportasi')->firstOrFail();
        $this->assertSame('pengeluaran', $category->type);
        $this->assertSame('🚌', $category->icon);
        $this->assertSame('#10B981', $category->color);
        $this->assertEquals(600000, (float) $category->budget);

        Livewire::test(SettingsManager::class)
            ->call('openEditCategory', $category->id)
            ->assertSet('editingCategoryId', $category->id)
            ->assertSet('categoryName', 'Transportasi')
            ->assertSet('categoryBudget', '600.000')
            ->set('categoryName', 'Transportasi Harian')
            ->call('setCategoryType', 'pemasukan')
            ->set('categoryBudget', '500000')
            ->call('saveCategory')
            ->assertHasNoErrors();

        $category->refresh();
        $this->assertSame('Transportasi Harian', $category->name);
        $this->assertSame('pemasukan', $category->type);
        $this->assertEquals(0, (float) $category->budget);
        $this->assertDatabaseCount('categories', 1);
    }

    public function test_validasi_kategori(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');

        $this->actingAs($user);

        Livewire::test(SettingsManager::class)
            ->call('openCreateCategory')
            ->set('categoryName', '')
            ->set('categoryIcon', '')
            ->set('categoryType', 'lainnya')
            ->set('categoryColor', 'merah')
            ->set('categoryBudget', '99999999999999')
            ->call('saveCategory')
            ->assertHasErrors(['categoryName', 'categoryType', 'categoryIcon', 'categoryColor', 'categoryBudget']);

        Livewire::test(SettingsManager::class)
            ->call('openCreateCategory')
            ->set('categoryName', 'Makan')
            ->call('saveCategory')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('categories', 1);
    }

    public function test_tidak_bisa_mengubah_atau_menghapus_kategori_user_lain(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $userA = $this->makeUser('Budi', 'budi@example.com');
        $userB = $this->makeUser('Siti', 'siti@example.com');
        $categoryB = $this->makeCategory($userB, 'Makan Siti');

        $this->actingAs($userA);

        Livewire::test(SettingsManager::class)
            ->call('openEditCategory', $categoryB->id)
            ->assertNotFound();

        Livewire::test(SettingsManager::class)
            ->set('editingCategoryId', $categoryB->id)
            ->set('categoryName', 'Diubah')
            ->set('categoryIcon', '🍔')
            ->set('categoryColor', '#3B82F6')
            ->set('categoryType', 'pengeluaran')
            ->call('saveCategory')
            ->assertNotFound();

        Livewire::test(SettingsManager::class)
            ->call('deleteCategory', $categoryB->id)
            ->assertNotFound();

        $this->assertDatabaseHas('categories', [
            'id' => $categoryB->id,
            'name' => 'Makan Siti',
            'deleted_at' => null,
        ]);
    }

    public function test_hapus_kategori_sendiri_memakai_soft_delete(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');
        $category = $this->makeCategory($user, 'Hiburan');

        $this->actingAs($user);

        Livewire::test(SettingsManager::class)
            ->call('deleteCategory', $category->id)
            ->assertSet('feedback', 'Kategori telah dihapus dari daftar.')
            ->assertDispatched('duitku-toast', message: 'Kategori telah dihapus dari daftar.', type: 'success');

        $this->assertSoftDeleted('categories', ['id' => $category->id]);
    }

    public function test_buat_ubah_toggle_dan_hapus_tagihan_rutin_sendiri(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');
        $category = $this->makeCategory($user, 'Tagihan');

        $this->actingAs($user);

        Livewire::test(SettingsManager::class)
            ->call('openCreateRecurring')
            ->assertSet('showRecurringModal', true)
            ->assertSee('data-currency-input', false)
            ->assertSee('wire:model.blur="recurringAmount"', false)
            ->set('recurringNote', 'Listrik bulanan')
            ->set('recurringAmount', '250000')
            ->assertSet('recurringAmount', '250.000')
            ->call('selectRecurringCategory', $category->id)
            ->set('recurringBillingDate', '20')
            ->call('setRecurringPaymentMethod', 'cash')
            ->call('saveRecurring')
            ->assertHasNoErrors()
            ->assertSet('showRecurringModal', false);

        $recurring = RecurringTransaction::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame($category->id, $recurring->category_id);
        $this->assertEquals(250000, (float) $recurring->amount);
        $this->assertSame('Listrik bulanan', $recurring->note);
        $this->assertSame(20, $recurring->billing_date);
        $this->assertSame('cash', $recurring->payment_method);
        $this->assertTrue($recurring->is_active);
        $this->assertNull($recurring->last_processed_at);

        $recurring->forceFill(['last_processed_at' => '2026-11'])->save();

        Livewire::test(SettingsManager::class)
            ->call('openEditRecurring', $recurring->id)
            ->assertSet('recurringNote', 'Listrik bulanan')
            ->assertSet('recurringAmount', '250.000')
            ->assertSet('recurringCategoryId', $category->id)
            ->assertSet('recurringBillingDate', '20')
            ->assertSet('recurringPaymentMethod', 'cash')
            ->set('recurringNote', 'Listrik rumah')
            ->set('recurringAmount', '300000')
            ->call('saveRecurring')
            ->assertHasNoErrors();

        $recurring->refresh();
        $this->assertSame('Listrik rumah', $recurring->note);
        $this->assertEquals(300000, (float) $recurring->amount);
        $this->assertSame('cash', $recurring->payment_method);
        $this->assertSame('2026-11', $recurring->last_processed_at);
        $this->assertTrue($recurring->is_active);

        Livewire::test(SettingsManager::class)
            ->call('toggleRecurring', $recurring->id);

        $this->assertFalse($recurring->fresh()->is_active);

        Livewire::test(SettingsManager::class)
            ->call('toggleRecurring', $recurring->id);

        $this->assertTrue($recurring->fresh()->is_active);

        Livewire::test(SettingsManager::class)
            ->call('deleteRecurring', $recurring->id)
            ->assertSet('feedback', 'Pengingat tagihan rutin telah dihapus.')
            ->assertDispatched('duitku-toast', message: 'Pengingat tagihan rutin telah dihapus.', type: 'success');

        $this->assertDatabaseMissing('recurring_transactions', ['id' => $recurring->id]);
        $this->assertSame(0, RecurringTransaction::query()->count());
    }

    public function test_validasi_tagihan_rutin_menolak_kategori_user_lain_dan_nilai_tidak_valid(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com');
        $other = $this->makeUser('Siti', 'siti@example.com');
        $otherCategory = $this->makeCategory($other, 'Kategori Siti');

        $this->actingAs($user);

        Livewire::test(SettingsManager::class)
            ->call('openCreateRecurring')
            ->set('recurringNote', '')
            ->set('recurringAmount', '0')
            ->set('recurringBillingDate', '32')
            ->set('recurringCategoryId', $otherCategory->id)
            ->call('saveRecurring')
            ->assertHasErrors(['recurringNote', 'recurringAmount', 'recurringBillingDate', 'recurringCategoryId']);

        $this->assertDatabaseCount('recurring_transactions', 0);
    }

    public function test_ubah_tanggal_gajian_profil_sendiri(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = $this->makeUser('Budi', 'budi@example.com', 25);

        $this->actingAs($user);

        Livewire::test(SettingsManager::class)
            ->assertSet('payday', '25')
            ->call('setTab', 'profile')
            ->assertSet('activeTab', 'profile')
            ->assertSee('Tanggal gajian')
            ->assertSee('Siklus aktif saat ini')
            ->assertSee('25 Nov - 24 Des')
            ->set('payday', '10')
            ->call('savePayday')
            ->assertHasNoErrors()
            ->assertSet('payday', '10')
            ->assertSet('feedback', 'Tanggal gajian berhasil disimpan.')
            ->assertDispatched('duitku-toast', message: 'Tanggal gajian berhasil disimpan.', type: 'success')
            ->assertSee('10 Des - 9 Jan');

        $this->assertDatabaseHas('profiles', [
            'user_id' => $user->id,
            'payday' => 10,
        ]);
    }

    public function test_validasi_tanggal_gajian_dan_buat_profil_jika_belum_ada(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $user = User::create([
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'password' => null,
        ]);

        $this->actingAs($user);

        Livewire::test(SettingsManager::class)
            ->call('setTab', 'profile')
            ->assertSet('payday', '1')
            ->set('payday', '0')
            ->call('savePayday')
            ->assertHasErrors(['payday'])
            ->set('payday', '32')
            ->call('savePayday')
            ->assertHasErrors(['payday']);

        $this->assertDatabaseMissing('profiles', ['user_id' => $user->id]);

        Livewire::test(SettingsManager::class)
            ->call('setTab', 'profile')
            ->set('payday', '15')
            ->call('savePayday')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('profiles', [
            'user_id' => $user->id,
            'payday' => 15,
        ]);
    }

    public function test_tidak_bisa_mengubah_menghapus_atau_toggle_tagihan_rutin_user_lain(): void
    {
        Carbon::setTestNow('2026-12-23 10:00:00');

        $userA = $this->makeUser('Budi', 'budi@example.com');
        $userB = $this->makeUser('Siti', 'siti@example.com');
        $categoryA = $this->makeCategory($userA, 'Tagihan Budi');
        $categoryB = $this->makeCategory($userB, 'Tagihan Siti');
        $recurringB = $this->makeRecurring($userB, $categoryB, ['note' => 'Internet Siti', 'is_active' => true]);

        $this->actingAs($userA);

        Livewire::test(SettingsManager::class)
            ->call('openEditRecurring', $recurringB->id)
            ->assertNotFound();

        Livewire::test(SettingsManager::class)
            ->set('editingRecurringId', $recurringB->id)
            ->set('recurringNote', 'Diubah')
            ->set('recurringAmount', '100.000')
            ->set('recurringBillingDate', '10')
            ->set('recurringCategoryId', $categoryA->id)
            ->set('recurringPaymentMethod', 'transfer')
            ->call('saveRecurring')
            ->assertNotFound();

        Livewire::test(SettingsManager::class)
            ->call('toggleRecurring', $recurringB->id)
            ->assertNotFound();

        Livewire::test(SettingsManager::class)
            ->call('deleteRecurring', $recurringB->id)
            ->assertNotFound();

        $this->assertDatabaseHas('recurring_transactions', [
            'id' => $recurringB->id,
            'note' => 'Internet Siti',
            'is_active' => true,
        ]);
    }
}
