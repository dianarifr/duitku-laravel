<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class FinancialCycleService
{
    /**
     * Rentang siklus keuangan aktif berdasarkan tanggal gajian.
     *
     * @return array{payday:int,start:string,end:string,next_payday:string,label:string}
     */
    public function resolve(int $payday = 1, ?CarbonInterface $now = null): array
    {
        $payday = $this->normalizePayday($payday);
        $today = $this->today($now);

        $currentPayday = $this->paydayInMonth($today->year, $today->month, $payday);
        $start = $today->lt($currentPayday)
            ? $this->paydayInMonth(
                $today->subMonthNoOverflow()->year,
                $today->subMonthNoOverflow()->month,
                $payday,
            )
            : $currentPayday;

        $nextPayday = $this->paydayInMonth(
            $start->addMonthNoOverflow()->year,
            $start->addMonthNoOverflow()->month,
            $payday,
        );
        $end = $nextPayday->subDay();

        return [
            'payday' => $payday,
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
            'next_payday' => $nextPayday->toDateString(),
            'label' => $start->locale('id')->translatedFormat('j M').' - '.$end->locale('id')->translatedFormat('j M'),
        ];
    }

    /**
     * Progres siklus gaji untuk ditampilkan di dashboard.
     *
     * @return array{progress:float,days_left:int,total_days:int,days_passed:int,start_label:string,end_label:string,today_label:string,status:array{msg:string,color:string,text:string,icon:string}}
     */
    public function progress(int $payday = 1, ?CarbonInterface $now = null): array
    {
        $cycle = $this->resolve($payday, $now);
        $today = $this->today($now);
        $start = CarbonImmutable::parse($cycle['start']);
        $nextPayday = CarbonImmutable::parse($cycle['next_payday']);

        $totalDays = max(1, (int) $start->diffInDays($nextPayday));
        $daysPassed = min($totalDays, max(0, (int) $start->diffInDays($today)));
        $daysLeft = max(0, $totalDays - $daysPassed);
        $progress = min(100, max(0, ($daysPassed / $totalDays) * 100));

        if ($progress < 20) {
            $status = ['msg' => 'Siklus baru dimulai. Jaga ritme pengeluaran.', 'color' => 'bg-pos', 'text' => 'text-pos', 'icon' => 'zap'];
        } elseif ($progress < 60) {
            $status = ['msg' => 'Pertengahan siklus. Pengeluaran masih terkendali.', 'color' => 'bg-focus', 'text' => 'text-focus', 'icon' => 'trending-up'];
        } elseif ($daysLeft <= 7) {
            $status = ['msg' => 'Sisa anggaran menipis. Prioritaskan kebutuhan pokok.', 'color' => 'bg-neg', 'text' => 'text-neg', 'icon' => 'trending-down'];
        } else {
            $status = ['msg' => 'Tanggal gajian semakin dekat. Pertahankan pengeluaran.', 'color' => 'bg-accent', 'text' => 'text-accent', 'icon' => 'sparkles'];
        }

        return [
            'progress' => $progress,
            'days_left' => $daysLeft,
            'total_days' => $totalDays,
            'days_passed' => $daysPassed,
            'start_label' => $start->locale('id')->translatedFormat('j M'),
            'end_label' => $nextPayday->locale('id')->translatedFormat('j M'),
            'today_label' => $today->locale('id')->translatedFormat('j M'),
            'status' => $status,
        ];
    }

    public function normalizePayday(int $payday): int
    {
        return max(1, min(31, $payday));
    }

    private function today(?CarbonInterface $now): CarbonImmutable
    {
        return $now ? CarbonImmutable::instance($now)->startOfDay() : CarbonImmutable::now()->startOfDay();
    }

    private function paydayInMonth(int $year, int $month, int $payday): CarbonImmutable
    {
        $daysInMonth = CarbonImmutable::create($year, $month, 1)->daysInMonth;

        return CarbonImmutable::create($year, $month, min($payday, $daysInMonth))->startOfDay();
    }
}
