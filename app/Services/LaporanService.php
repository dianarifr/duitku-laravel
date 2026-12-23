<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class LaporanService
{
    public function __construct(private FinancialCycleService $cycle) {}

    /**
     * Rentang default laporan mengikuti siklus gaji user.
     *
     * @return array{payday:int,start:string,end:string,next_payday:string,label:string}
     */
    public function defaultRange(User $user, ?CarbonInterface $now = null): array
    {
        $payday = $this->cycle->normalizePayday((int) ($user->profile?->payday ?? 1));

        return $this->cycle->resolve($payday, $now);
    }

    /**
     * @return Collection<int, Category>
     */
    public function categories(User $user): Collection
    {
        return Category::query()
            ->forUser($user)
            ->orderBy('name')
            ->get(['id', 'name', 'type']);
    }

    /**
     * @param  array{start:string,end:string,type:?string,category:?string,method:?string,q:?string}  $filters
     * @return array{summary:array{income:float,expense:float,mutation:float},transactions:LengthAwarePaginator}
     */
    public function report(User $user, array $filters, int $perPage = 20): array
    {
        $base = Transaction::query()
            ->forUser($user)
            ->whereBetween('date', [$filters['start'], $filters['end']]);

        $summaryRow = (clone $base)->selectRaw(
            "COALESCE(SUM(CASE WHEN type = 'pemasukan' THEN amount ELSE 0 END), 0) AS income,
             COALESCE(SUM(CASE WHEN type = 'pengeluaran' THEN amount ELSE 0 END), 0) AS expense,
             COALESCE(SUM(CASE WHEN type = 'mutasi' AND note LIKE '%[KELUAR]%' THEN amount ELSE 0 END), 0) AS mutation"
        )->first();

        $query = (clone $base)->with('category:id,name,icon,color');

        if (! empty($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (! empty($filters['category'])) {
            $query->where('category_id', $filters['category']);
        }

        if (! empty($filters['method'])) {
            $query->where('payment_method', $filters['method']);
        }

        if (! empty($filters['q'])) {
            $term = '%'.$filters['q'].'%';
            $query->where(function ($sub) use ($term) {
                $sub->where('note', 'like', $term)
                    ->orWhereHas('category', fn ($category) => $category->where('name', 'like', $term));
            });
        }

        $transactions = $query
            ->orderByDesc('date')
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();

        return [
            'summary' => [
                'income' => (float) ($summaryRow->income ?? 0),
                'expense' => (float) ($summaryRow->expense ?? 0),
                'mutation' => (float) ($summaryRow->mutation ?? 0),
            ],
            'transactions' => $transactions,
        ];
    }
}
