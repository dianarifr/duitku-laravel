<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Transaction;
use App\Support\Currency;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Duitku — Catat Transaksi')]
class TransactionForm extends Component
{
    public ?string $transactionId = null;

    public string $type = 'pengeluaran';

    public string $amount = '';

    public string $categoryId = '';

    public string $note = '';

    public string $date = '';

    public string $paymentMethod = 'cash';

    public string $categoryFilter = '';

    public function mount(?string $transaction = null): void
    {
        $user = auth()->user();
        $this->date = now()->toDateString();

        if ($transaction) {
            $model = Transaction::query()->forUser($user)->findOrFail($transaction);

            if ($model->type === 'mutasi') {
                abort(404);
            }

            $this->transactionId = $model->id;
            $this->type = $model->type;
            $this->amount = number_format((float) $model->amount, 0, ',', '.');
            $this->categoryId = $model->category_id ?? '';
            $this->note = $model->note ?? '';
            $this->date = $model->date->toDateString();
            $this->paymentMethod = $model->payment_method ?: 'cash';

            return;
        }

        $this->type = request()->query('type') === 'pemasukan' ? 'pemasukan' : 'pengeluaran';
    }

    public function updatedAmount(mixed $value): void
    {
        $this->amount = Currency::formatInput($value);
    }

    public function setType(string $type): void
    {
        if (! in_array($type, ['pemasukan', 'pengeluaran'], true) || $this->type === $type) {
            return;
        }

        $this->type = $type;
        $this->categoryId = '';
        $this->categoryFilter = '';
        $this->resetValidation();
    }

    public function selectCategory(string $categoryId): void
    {
        $this->categoryId = $categoryId;
        $this->resetValidation('categoryId');
    }

    public function selectPaymentMethod(string $method): void
    {
        if (in_array($method, ['cash', 'transfer'], true)) {
            $this->paymentMethod = $method;
        }
    }

    public function applySuggestion(int $index): void
    {
        $suggestions = $this->noteSuggestions();

        if (isset($suggestions[$index])) {
            $this->note = $suggestions[$index];
        }
    }

    public function save(): void
    {
        $this->validate($this->rules(), $this->messages());

        $user = auth()->user();
        $amount = Currency::digits($this->amount);

        $payload = [
            'category_id' => $this->categoryId,
            'amount' => $amount,
            'note' => trim($this->note) !== '' ? trim($this->note) : null,
            'date' => $this->date,
            'type' => $this->type,
            'payment_method' => $this->paymentMethod,
        ];

        if ($this->transactionId) {
            $model = Transaction::query()->forUser($user)->findOrFail($this->transactionId);

            if ($model->type === 'mutasi') {
                abort(404);
            }

            $model->update($payload);
            session()->flash('success', 'Perubahan transaksi berhasil disimpan.');
            $this->redirect(route('laporan'));

            return;
        }

        Transaction::create(['user_id' => $user->id] + $payload);
        session()->flash('success', 'Transaksi berhasil disimpan.');
        $this->redirect(route('dashboard'));
    }

    /**
     * @return Collection<int, string>
     */
    private function noteSuggestions(): Collection
    {
        $query = mb_strtolower(trim($this->note));

        return Transaction::query()
            ->forUser(auth()->user())
            ->where('type', $this->type)
            ->whereNotNull('note')
            ->where('note', '!=', '')
            ->orderByDesc('created_at')
            ->limit(50)
            ->pluck('note')
            ->unique()
            ->map(fn ($note) => trim((string) $note))
            ->filter(fn (string $note) => $note !== '')
            ->reject(fn (string $note) => $query !== '' && mb_strtolower($note) === $query)
            ->filter(fn (string $note) => $query === '' || str_contains(mb_strtolower($note), $query))
            ->take(6)
            ->values();
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['pemasukan', 'pengeluaran'])],
            'amount' => [
                'required',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if (Currency::digits($value) <= 0) {
                        $fail('Nominal belum diisi atau tidak valid.');
                    }
                },
            ],
            'categoryId' => [
                'required',
                Rule::exists('categories', 'id')->where(function ($query) {
                    $query->where('user_id', auth()->id())
                        ->where('type', $this->type)
                        ->whereNull('deleted_at');
                }),
            ],
            'date' => ['required', 'date_format:Y-m-d'],
            'paymentMethod' => ['required', Rule::in(['cash', 'transfer'])],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'amount.required' => 'Nominal belum diisi.',
            'categoryId.required' => 'Kategori belum dipilih.',
            'categoryId.exists' => 'Kategori tidak valid untuk tipe transaksi ini.',
            'date.required' => 'Tanggal wajib diisi.',
            'date.date_format' => 'Format tanggal tidak valid.',
        ];
    }

    public function render(): View
    {
        $user = auth()->user();

        $categories = Category::query()
            ->forUser($user)
            ->where('type', $this->type)
            ->when(trim($this->categoryFilter) !== '', function ($query) {
                $query->where('name', 'like', '%'.trim($this->categoryFilter).'%');
            })
            ->orderBy('name')
            ->get(['id', 'name', 'icon', 'color']);

        $suggestions = mb_strlen(trim($this->note)) > 1 ? $this->noteSuggestions() : collect();

        return view('livewire.transaction-form', [
            'categories' => $categories,
            'suggestions' => $suggestions,
            'isEditing' => $this->transactionId !== null,
        ]);
    }
}
