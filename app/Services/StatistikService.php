<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class StatistikService
{
    public function __construct(private FinancialCycleService $cycle) {}

    /**
     * Ringkasan proporsi transaksi per kategori dalam siklus gaji aktif.
     *
     * @return array<string, mixed>
     */
    public function forUser(User $user, string $type = 'pengeluaran', ?CarbonInterface $now = null): array
    {
        $type = in_array($type, ['pemasukan', 'pengeluaran'], true) ? $type : 'pengeluaran';
        $today = $now ? CarbonImmutable::instance($now)->startOfDay() : CarbonImmutable::now()->startOfDay();
        $payday = $this->cycle->normalizePayday((int) ($user->profile?->payday ?? 1));
        $cycle = $this->cycle->resolve($payday, $today);

        $transactions = Transaction::query()
            ->forUser($user)
            ->where('type', $type)
            ->whereBetween('date', [$cycle['start'], $cycle['end']])
            ->with('category:id,name,icon,color')
            ->get(['amount', 'category_id']);

        $grouped = $transactions
            ->groupBy(fn (Transaction $transaction) => $transaction->category_id ?? 'none')
            ->map(function ($items) {
                /** @var Transaction $first */
                $first = $items->first();
                $category = $first->category;

                return [
                    'name' => $category?->name ?? 'Lainnya',
                    'icon' => $category?->icon ?: '❓',
                    'color' => $category?->color ?: '#CBD5E1',
                    'value' => round((float) $items->sum('amount'), 2),
                ];
            })
            ->sortByDesc('value')
            ->values();

        $total = round((float) $grouped->sum('value'), 2);
        $items = $grouped
            ->map(fn (array $item) => $item + [
                'percentage' => $total > 0 ? round(($item['value'] / $total) * 100, 2) : 0,
            ])
            ->all();

        $daysPassed = (int) CarbonImmutable::parse($cycle['start'])->diffInDays($today) + 1;
        $daysPassed = min(max($daysPassed, 1), 31);

        return [
            'type' => $type,
            'period' => $cycle,
            'items' => $items,
            'total' => $total,
            'days_passed' => $daysPassed,
            'daily_avg' => $total > 0 ? round($total / $daysPassed, 2) : 0.0,
            'top_category' => $items[0] ?? null,
        ];
    }
}
