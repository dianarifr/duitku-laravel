<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Services\FinancialCycleService;
use App\Support\Currency;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Duitku — Pengaturan')]
class SettingsManager extends Component
{
    public string $activeTab = 'list';

    public string $search = '';

    public string $feedback = '';

    public string $feedbackType = 'success';

    public bool $showCategoryModal = false;

    public ?string $editingCategoryId = null;

    public string $categoryName = '';

    public string $categoryType = 'pengeluaran';

    public string $categoryIcon = '🍔';

    public string $categoryColor = '#3B82F6';

    public string $categoryBudget = '';

    public ?string $deleteCategoryId = null;

    public bool $showRecurringModal = false;

    public ?string $editingRecurringId = null;

    public string $recurringNote = '';

    public string $recurringAmount = '';

    public string $recurringCategoryId = '';

    public string $recurringBillingDate = '1';

    public string $recurringPaymentMethod = 'transfer';

    public string $recurringCategorySearch = '';

    public ?string $deleteRecurringId = null;

    public string $payday = '1';

    public function mount(): void
    {
        $this->payday = (string) app(FinancialCycleService::class)
            ->normalizePayday((int) (auth()->user()?->profile?->payday ?? 1));
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['list', 'recurring', 'profile'], true)) {
            $this->activeTab = $tab;

            if ($tab === 'profile') {
                $this->payday = (string) app(FinancialCycleService::class)
                    ->normalizePayday((int) (auth()->user()?->profile?->payday ?? 1));
                $this->resetValidation();
            }
        }
    }

    public function dismissFeedback(): void
    {
        $this->feedback = '';
        $this->feedbackType = 'success';
    }

    public function openCreateCategory(): void
    {
        $this->resetCategoryForm();
        $this->showCategoryModal = true;
    }

    public function openEditCategory(string $categoryId): void
    {
        $category = Category::query()->forUser(auth()->user())->findOrFail($categoryId);

        $this->resetCategoryForm();
        $this->editingCategoryId = $category->id;
        $this->categoryName = $category->name;
        $this->categoryType = $category->type;
        $this->categoryIcon = $category->icon ?? '📁';
        $this->categoryColor = $category->color ?? '#3B82F6';
        $this->categoryBudget = $this->categoryType === 'pengeluaran' && (float) $category->budget > 0
            ? number_format((float) $category->budget, 0, ',', '.')
            : '';
        $this->showCategoryModal = true;
    }

    public function closeCategoryModal(): void
    {
        $this->showCategoryModal = false;
        $this->editingCategoryId = null;
        $this->resetValidation();
    }

    public function setCategoryType(string $type): void
    {
        if (in_array($type, ['pengeluaran', 'pemasukan'], true)) {
            $this->categoryType = $type;

            if ($type === 'pemasukan') {
                $this->categoryBudget = '';
                $this->resetValidation('categoryBudget');
            }
        }
    }

    public function selectCategoryColor(string $color): void
    {
        if (preg_match('/^#[0-9A-Fa-f]{6}$/', $color) === 1) {
            $this->categoryColor = $color;
        }
    }

    public function updatedCategoryBudget(mixed $value): void
    {
        $this->categoryBudget = Currency::formatInput($value);
    }

    public function saveCategory(): void
    {
        $this->validate($this->categoryRules(), $this->categoryMessages());

        $user = auth()->user();
        $payload = [
            'name' => trim($this->categoryName),
            'type' => $this->categoryType,
            'icon' => trim($this->categoryIcon),
            'color' => $this->categoryColor,
            'budget' => $this->categoryType === 'pengeluaran' ? Currency::digits($this->categoryBudget) : 0,
        ];

        if ($this->editingCategoryId) {
            $category = Category::query()->forUser($user)->findOrFail($this->editingCategoryId);
            $category->update($payload);
            $this->notify('Perubahan kategori berhasil disimpan.');
        } else {
            Category::create(['user_id' => $user->id] + $payload);
            $this->notify('Kategori baru berhasil disimpan.');
        }

        $this->showCategoryModal = false;
        $this->editingCategoryId = null;
        $this->resetCategoryForm();
    }

    public function openDeleteCategory(string $categoryId): void
    {
        $category = Category::query()->forUser(auth()->user())->findOrFail($categoryId);
        $this->deleteCategoryId = $category->id;
    }

    public function cancelDeleteCategory(): void
    {
        $this->deleteCategoryId = null;
    }

    public function deleteCategory(): void
    {
        if (! $this->deleteCategoryId) {
            return;
        }

        $category = Category::query()->forUser(auth()->user())->findOrFail($this->deleteCategoryId);
        $category->delete();

        $this->deleteCategoryId = null;
        $this->notify('Kategori telah dihapus dari daftar.');
    }

    public function openCreateRecurring(): void
    {
        $this->resetRecurringForm();
        $this->showRecurringModal = true;
    }

    public function openEditRecurring(string $recurringId): void
    {
        $recurring = RecurringTransaction::query()->forUser(auth()->user())->findOrFail($recurringId);

        $this->resetRecurringForm();
        $this->editingRecurringId = $recurring->id;
        $this->recurringNote = $recurring->note ?? '';
        $this->recurringAmount = number_format((float) $recurring->amount, 0, ',', '.');
        $this->recurringCategoryId = $recurring->category_id ?? '';
        $this->recurringBillingDate = (string) $recurring->billing_date;
        $this->recurringPaymentMethod = $recurring->payment_method === 'cash' ? 'cash' : 'transfer';
        $this->showRecurringModal = true;
    }

    public function closeRecurringModal(): void
    {
        $this->showRecurringModal = false;
        $this->editingRecurringId = null;
        $this->resetValidation();
    }

    public function updatedRecurringAmount(mixed $value): void
    {
        $this->recurringAmount = Currency::formatInput($value);
    }

    public function setRecurringPaymentMethod(string $method): void
    {
        if (in_array($method, ['cash', 'transfer'], true)) {
            $this->recurringPaymentMethod = $method;
        }
    }

    public function selectRecurringCategory(string $categoryId): void
    {
        $this->recurringCategoryId = $categoryId;
        $this->resetValidation('recurringCategoryId');
    }

    public function saveRecurring(): void
    {
        $this->validate($this->recurringRules(), $this->recurringMessages());

        $user = auth()->user();
        $payload = [
            'category_id' => $this->recurringCategoryId,
            'amount' => Currency::digits($this->recurringAmount),
            'note' => trim($this->recurringNote),
            'billing_date' => (int) $this->recurringBillingDate,
            'payment_method' => $this->recurringPaymentMethod,
        ];

        if ($this->editingRecurringId) {
            $recurring = RecurringTransaction::query()->forUser($user)->findOrFail($this->editingRecurringId);
            $recurring->update($payload);
            $this->notify('Perubahan tagihan rutin berhasil disimpan.');
        } else {
            RecurringTransaction::create(['user_id' => $user->id] + $payload);
            $this->notify('Tagihan rutin berhasil disimpan.');
        }

        $this->showRecurringModal = false;
        $this->editingRecurringId = null;
        $this->resetRecurringForm();
    }

    public function toggleRecurring(string $recurringId): void
    {
        $recurring = RecurringTransaction::query()->forUser(auth()->user())->findOrFail($recurringId);
        $recurring->is_active = ! $recurring->is_active;
        $recurring->save();

        $this->notify($recurring->is_active ? 'Tagihan rutin diaktifkan kembali.' : 'Tagihan rutin dinonaktifkan sementara.');
    }

    public function openDeleteRecurring(string $recurringId): void
    {
        $recurring = RecurringTransaction::query()->forUser(auth()->user())->findOrFail($recurringId);
        $this->deleteRecurringId = $recurring->id;
    }

    public function cancelDeleteRecurring(): void
    {
        $this->deleteRecurringId = null;
    }

    public function deleteRecurring(): void
    {
        if (! $this->deleteRecurringId) {
            return;
        }

        $recurring = RecurringTransaction::query()->forUser(auth()->user())->findOrFail($this->deleteRecurringId);
        $recurring->delete();

        $this->deleteRecurringId = null;
        $this->notify('Pengingat tagihan rutin telah dihapus.');
    }

    public function savePayday(): void
    {
        $this->validate([
            'payday' => ['required', 'integer', 'between:1,31'],
        ], [
            'payday.required' => 'Tanggal gajian wajib dipilih.',
            'payday.integer' => 'Tanggal gajian tidak valid.',
            'payday.between' => 'Tanggal gajian harus antara 1 sampai 31.',
        ]);

        $user = auth()->user();
        $payday = (int) $this->payday;

        $user->profile()->updateOrCreate([], ['payday' => $payday]);
        $user->unsetRelation('profile');

        $this->payday = (string) $payday;
        $this->resetValidation();
        $this->notify('Tanggal gajian berhasil disimpan.');
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function categoryRules(): array
    {
        return [
            'categoryName' => ['required', 'string', 'max:255'],
            'categoryType' => ['required', Rule::in(['pengeluaran', 'pemasukan'])],
            'categoryIcon' => ['required', 'string', 'max:8'],
            'categoryColor' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'categoryBudget' => [
                'nullable',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($this->categoryType !== 'pemasukan' && Currency::digits($value) > 9999999999999) {
                        $fail('Budget bulanan terlalu besar.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function categoryMessages(): array
    {
        return [
            'categoryName.required' => 'Nama kategori wajib diisi.',
            'categoryName.max' => 'Nama kategori maksimal 255 karakter.',
            'categoryType.required' => 'Tipe kategori wajib dipilih.',
            'categoryType.in' => 'Tipe kategori tidak valid.',
            'categoryIcon.required' => 'Ikon kategori wajib diisi.',
            'categoryIcon.max' => 'Ikon kategori terlalu panjang.',
            'categoryColor.required' => 'Warna kategori wajib dipilih.',
            'categoryColor.regex' => 'Warna kategori tidak valid.',
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function recurringRules(): array
    {
        return [
            'recurringNote' => ['required', 'string', 'max:255'],
            'recurringAmount' => [
                'required',
                function (string $attribute, mixed $value, \Closure $fail) {
                    $amount = Currency::digits($value);

                    if ($amount <= 0) {
                        $fail('Nominal tagihan belum diisi atau tidak valid.');
                    } elseif ($amount > 9999999999999) {
                        $fail('Nominal tagihan terlalu besar.');
                    }
                },
            ],
            'recurringBillingDate' => ['required', 'integer', 'between:1,31'],
            'recurringCategoryId' => [
                'required',
                Rule::exists('categories', 'id')->where(function ($query) {
                    $query->where('user_id', auth()->id())
                        ->whereNull('deleted_at');
                }),
            ],
            'recurringPaymentMethod' => ['required', Rule::in(['cash', 'transfer'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function recurringMessages(): array
    {
        return [
            'recurringNote.required' => 'Nama tagihan wajib diisi.',
            'recurringNote.max' => 'Nama tagihan maksimal 255 karakter.',
            'recurringAmount.required' => 'Nominal tagihan wajib diisi.',
            'recurringBillingDate.required' => 'Tanggal tagihan wajib dipilih.',
            'recurringBillingDate.integer' => 'Tanggal tagihan tidak valid.',
            'recurringBillingDate.between' => 'Tanggal tagihan harus antara 1 sampai 31.',
            'recurringCategoryId.required' => 'Kategori wajib dipilih.',
            'recurringCategoryId.exists' => 'Kategori tidak valid.',
            'recurringPaymentMethod.in' => 'Metode pembayaran tidak valid.',
        ];
    }

    private function resetCategoryForm(): void
    {
        $this->editingCategoryId = null;
        $this->categoryName = '';
        $this->categoryType = 'pengeluaran';
        $this->categoryIcon = '🍔';
        $this->categoryColor = '#3B82F6';
        $this->categoryBudget = '';
        $this->resetValidation();
    }

    private function resetRecurringForm(): void
    {
        $this->editingRecurringId = null;
        $this->recurringNote = '';
        $this->recurringAmount = '';
        $this->recurringCategoryId = '';
        $this->recurringBillingDate = '1';
        $this->recurringPaymentMethod = 'transfer';
        $this->recurringCategorySearch = '';
        $this->resetValidation();
    }

    private function notify(string $message, string $type = 'success'): void
    {
        $this->feedback = $message;
        $this->feedbackType = $type;
    }

    public function render(): View
    {
        $user = auth()->user();
        $search = trim($this->search);
        $cycleService = app(FinancialCycleService::class);
        $payday = $cycleService->normalizePayday((int) ($user->profile?->payday ?? 1));
        $cycle = $cycleService->resolve($payday);

        $usedByCategory = Transaction::query()
            ->forUser($user)
            ->whereBetween('date', [$cycle['start'], $cycle['end']])
            ->where('type', 'pengeluaran')
            ->whereNotNull('category_id')
            ->get(['category_id', 'amount'])
            ->groupBy('category_id')
            ->map(fn ($rows) => (float) $rows->sum('amount'));

        $categories = Category::query()
            ->forUser($user)
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderByDesc('created_at')
            ->orderBy('name')
            ->get();

        $recurringTransactions = RecurringTransaction::query()
            ->with('category:id,name,icon,color')
            ->forUser($user)
            ->when($search !== '', function ($query) use ($search) {
                $term = '%'.$search.'%';
                $query->where(function ($nested) use ($term) {
                    $nested->where('note', 'like', $term)
                        ->orWhereHas('category', fn ($categoryQuery) => $categoryQuery->where('name', 'like', $term));
                });
            })
            ->orderBy('billing_date')
            ->orderBy('note')
            ->get();

        $categorySearch = trim($this->recurringCategorySearch);
        $categoryOptions = Category::query()
            ->forUser($user)
            ->when($categorySearch !== '', fn ($query) => $query->where('name', 'like', '%'.$categorySearch.'%'))
            ->orderBy('name')
            ->get(['id', 'name', 'icon', 'color']);

        return view('livewire.settings-manager', [
            'categories' => $categories,
            'recurringTransactions' => $recurringTransactions,
            'categoryOptions' => $categoryOptions,
            'usedByCategory' => $usedByCategory,
            'cycle' => $cycle,
            'colorOptions' => ['#EF4444', '#F97316', '#F59E0B', '#10B981', '#3B82F6', '#8B5CF6', '#EC4899'],
        ]);
    }
}
