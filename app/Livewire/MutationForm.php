<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Transaction;
use App\Support\Currency;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Duitku — Mutasi Saldo')]
class MutationForm extends Component
{
    public ?string $transactionId = null;

    public string $amount = '';

    public string $categoryId = '';

    public string $note = '';

    public string $source = 'transfer';

    public string $date = '';

    public function mount(?string $transaction = null): void
    {
        $user = auth()->user();
        $this->date = now()->toDateString();

        if (! $transaction) {
            return;
        }

        $model = Transaction::query()->forUser($user)->findOrFail($transaction);

        if ($model->type !== 'mutasi') {
            abort(404);
        }

        $pair = $model->related_id
            ? Transaction::query()->forUser($user)->where('related_id', $model->related_id)->get()
            : collect([$model]);

        $outgoing = $pair->first(fn (Transaction $item) => str_contains((string) $item->note, '[KELUAR]'));
        $incoming = $pair->first(fn (Transaction $item) => str_contains((string) $item->note, '[MASUK]'));

        $sourceMethod = $outgoing?->payment_method
            ?: ($incoming ? ($incoming->payment_method === 'cash' ? 'transfer' : 'cash') : 'transfer');

        $this->transactionId = $model->id;
        $this->amount = number_format((float) $model->amount, 0, ',', '.');
        $this->categoryId = $model->category_id ?? '';
        $this->note = trim(str_replace(['[KELUAR]', '[MASUK]'], '', (string) ($outgoing?->note ?? $model->note)));
        $this->source = $sourceMethod === 'cash' ? 'cash' : 'transfer';
        $this->date = $model->date->toDateString();
    }

    public function updatedAmount(mixed $value): void
    {
        $this->amount = Currency::formatInput($value);
    }

    public function setSource(string $source): void
    {
        if (in_array($source, ['cash', 'transfer'], true)) {
            $this->source = $source;
        }
    }

    public function selectCategory(string $categoryId): void
    {
        $this->categoryId = $categoryId;
        $this->resetValidation('categoryId');
    }

    public function save(): void
    {
        $this->validate($this->rules(), $this->messages());

        $user = auth()->user();
        $amount = Currency::digits($this->amount);
        $note = trim($this->note);
        $destination = $this->source === 'cash' ? 'transfer' : 'cash';
        $relatedId = (string) Str::uuid();
        $isEditing = $this->transactionId !== null;

        DB::transaction(function () use ($user, $amount, $note, $destination, $relatedId, $isEditing) {
            if ($isEditing) {
                $model = Transaction::query()->forUser($user)->findOrFail($this->transactionId);

                if ($model->type !== 'mutasi') {
                    abort(404);
                }

                Transaction::query()
                    ->forUser($user)
                    ->where(function ($query) use ($model) {
                        $query->where('id', $model->id);

                        if ($model->related_id) {
                            $query->orWhere('related_id', $model->related_id);
                        }
                    })
                    ->delete();
            }

            Transaction::create([
                'user_id' => $user->id,
                'category_id' => $this->categoryId,
                'amount' => $amount,
                'note' => trim('[KELUAR] '.$note),
                'date' => $this->date,
                'type' => 'mutasi',
                'payment_method' => $this->source,
                'related_id' => $relatedId,
            ]);

            Transaction::create([
                'user_id' => $user->id,
                'category_id' => $this->categoryId,
                'amount' => $amount,
                'note' => trim('[MASUK] '.$note),
                'date' => $this->date,
                'type' => 'mutasi',
                'payment_method' => $destination,
                'related_id' => $relatedId,
            ]);
        });

        session()->flash('success', $isEditing ? 'Perubahan mutasi berhasil disimpan.' : 'Mutasi berhasil disimpan.');
        $this->redirect(route($isEditing ? 'laporan' : 'dashboard'));
    }

    public function delete(): void
    {
        if (! $this->transactionId) {
            return;
        }

        $user = auth()->user();
        $model = Transaction::query()->forUser($user)->findOrFail($this->transactionId);

        if ($model->type !== 'mutasi') {
            abort(404);
        }

        Transaction::query()
            ->forUser($user)
            ->where(function ($query) use ($model) {
                $query->where('id', $model->id);

                if ($model->related_id) {
                    $query->orWhere('related_id', $model->related_id);
                }
            })
            ->delete();

        session()->flash('success', 'Kedua sisi transaksi mutasi telah dihapus.');
        $this->redirect(route('laporan'));
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function rules(): array
    {
        return [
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
                        ->where('type', 'pemasukan')
                        ->whereNull('deleted_at');
                }),
            ],
            'date' => ['required', 'date_format:Y-m-d'],
            'source' => ['required', Rule::in(['cash', 'transfer'])],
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
            'categoryId.exists' => 'Kategori tidak valid untuk mutasi.',
            'date.required' => 'Tanggal wajib diisi.',
            'date.date_format' => 'Format tanggal tidak valid.',
        ];
    }

    public function render(): View
    {
        $categories = Category::query()
            ->forUser(auth()->user())
            ->where('type', 'pemasukan')
            ->orderBy('name')
            ->get(['id', 'name', 'icon', 'color']);

        return view('livewire.mutation-form', [
            'categories' => $categories,
            'isEditing' => $this->transactionId !== null,
        ]);
    }
}
