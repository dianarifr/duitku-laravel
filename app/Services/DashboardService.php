<?php

namespace App\Services;

use App\Models\Category;
use App\Models\RecurringTransaction;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class DashboardService
{
    public function __construct(private FinancialCycleService $cycle) {}

    /**
     * Ringkasan dashboard untuk satu user. Semua query selalu dibatasi user_id.
     *
     * @return array<string, mixed>
     */
    public function forUser(User $user, ?CarbonInterface $now = null): array
    {
        $today = $now ? CarbonImmutable::instance($now)->startOfDay() : CarbonImmutable::now()->startOfDay();
        $payday = $this->cycle->normalizePayday((int) ($user->profile?->payday ?? 1));
        $cycle = $this->cycle->resolve($payday, $today);
        $progress = $this->cycle->progress($payday, $today);

        $transactions = Transaction::query()
            ->forUser($user)
            ->whereBetween('date', [$cycle['start'], $cycle['end']])
            ->get(['amount', 'type', 'date', 'payment_method', 'category_id', 'note']);

        $cashIn = $cashOut = $bankIn = $bankOut = 0.0;
        $totalIncome = $totalExpense = 0.0;

        foreach ($transactions as $transaction) {
            $amount = (float) $transaction->amount;
            $isTransfer = $transaction->payment_method === 'transfer';
            $note = (string) ($transaction->note ?? '');

            if ($transaction->type === 'pemasukan') {
                $totalIncome += $amount;
                $isTransfer ? $bankIn += $amount : $cashIn += $amount;
            } elseif ($transaction->type === 'pengeluaran') {
                $totalExpense += $amount;
                $isTransfer ? $bankOut += $amount : $cashOut += $amount;
            } elseif ($transaction->type === 'mutasi') {
                // Mutasi tersimpan dua sisi; tiap sisi menggerakkan kantong sesuai arahnya.
                if (str_contains($note, '[KELUAR]')) {
                    $isTransfer ? $bankOut += $amount : $cashOut += $amount;
                } elseif (str_contains($note, '[MASUK]')) {
                    $isTransfer ? $bankIn += $amount : $cashIn += $amount;
                }
            }
        }

        $budgetMonitoring = $this->buildBudgetMonitoring($user, $transactions);
        $criticalBudgets = $budgetMonitoring
            ->filter(fn (array $item) => $item['has_budget'] && $item['percentage'] >= 80)
            ->sortByDesc('percentage')
            ->values()
            ->all();

        $hasInputToday = Transaction::query()
            ->forUser($user)
            ->whereDate('date', $today->toDateString())
            ->exists();

        return [
            'payday' => $payday,
            'period' => $cycle,
            'summary' => [
                'income' => round($totalIncome, 2),
                'expense' => round($totalExpense, 2),
                'total' => round($totalIncome - $totalExpense, 2),
            ],
            'wallet' => [
                'dompet' => round($cashIn - $cashOut, 2),
                'bank' => round($bankIn - $bankOut, 2),
            ],
            'budget_monitoring' => $budgetMonitoring->all(),
            'critical_budgets' => $criticalBudgets,
            'has_input_today' => $hasInputToday,
            'pending_recurring' => $this->pendingRecurring($user, $payday, $cycle, $transactions, $today),
            'payday_progress' => [
                'progress' => $progress['progress'],
                'days_left' => $progress['days_left'],
                'start_label' => $progress['start_label'],
                'end_label' => $progress['end_label'],
                'today_label' => $progress['today_label'],
                'status' => $progress['status'],
            ],
        ];
    }

    /**
     * @param  Collection<int, Transaction>  $transactions
     * @return Collection<int, array<string, mixed>>
     */
    private function buildBudgetMonitoring(User $user, Collection $transactions): Collection
    {
        $usedByCategory = $transactions
            ->where('type', 'pengeluaran')
            ->groupBy('category_id')
            ->map(fn (Collection $items) => (float) $items->sum('amount'));

        return Category::query()
            ->forUser($user)
            ->orderBy('name')
            ->get(['id', 'name', 'icon', 'color', 'budget'])
            ->map(function (Category $category) use ($usedByCategory) {
                $budget = (float) $category->budget;
                $used = (float) ($usedByCategory[$category->id] ?? 0);
                $hasBudget = $budget > 0;
                $percentage = $hasBudget ? ($used / $budget) * 100 : 0;

                return [
                    'id' => $category->id,
                    'name' => $category->name,
                    'icon' => $category->icon,
                    'color' => $category->color,
                    'budget' => $budget,
                    'used' => round($used, 2),
                    'has_budget' => $hasBudget,
                    'percentage' => round(min($percentage, 100), 2),
                    'raw_percentage' => round($percentage, 2),
                    'is_over_budget' => $hasBudget && $used > $budget,
                ];
            });
    }

    /**
     * Tagihan rutin aktif yang sudah jatuh tempo di siklus ini dan belum dibayar.
     *
     * @param  array{start:string,end:string}  $cycle
     * @param  Collection<int, Transaction>  $transactions
     * @return list<array<string, mixed>>
     */
    private function pendingRecurring(User $user, int $payday, array $cycle, Collection $transactions, CarbonImmutable $today): array
    {
        $startMonth = CarbonImmutable::parse($cycle['start'])->startOfMonth();

        $paidCategoryIds = $transactions
            ->where('type', 'pengeluaran')
            ->pluck('category_id')
            ->filter()
            ->all();

        return RecurringTransaction::query()
            ->with('category:id,name,icon,color')
            ->forUser($user)
            ->where('is_active', true)
            ->orderBy('billing_date')
            ->get()
            ->map(function (RecurringTransaction $recurring) use ($payday, $startMonth, $today, $paidCategoryIds) {
                $targetMonth = $startMonth;

                // Tanggal tagihan sebelum tanggal gajian jatuh pada bulan berikutnya.
                if ((int) $recurring->billing_date < $payday) {
                    $targetMonth = $targetMonth->addMonthNoOverflow();
                }

                $billingDay = min(max(1, (int) $recurring->billing_date), $targetMonth->daysInMonth);
                $dueDate = CarbonImmutable::create($targetMonth->year, $targetMonth->month, $billingDay)->startOfDay();

                $alreadyPaid = in_array($recurring->category_id, $paidCategoryIds, true);

                if ($today->lt($dueDate) || $alreadyPaid) {
                    return null;
                }

                return [
                    'id' => $recurring->id,
                    'category_id' => $recurring->category_id,
                    'note' => $recurring->note,
                    'amount' => (float) $recurring->amount,
                    'payment_method' => $recurring->payment_method,
                    'billing_date' => (int) $recurring->billing_date,
                    'due_date' => $dueDate->toDateString(),
                    'category' => $recurring->category ? [
                        'name' => $recurring->category->name,
                        'icon' => $recurring->category->icon,
                        'color' => $recurring->category->color,
                    ] : null,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }
}
