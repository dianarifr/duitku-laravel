<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Contracts\View\View;

class DummyPageController extends Controller
{
    public function dashboard(): View
    {
        $payday = 25;
        $now = Carbon::now();
        $start = $now->day >= $payday
            ? Carbon::create($now->year, $now->month, $payday)->startOfDay()
            : Carbon::create($now->year, $now->month, $payday)->subMonthNoOverflow()->startOfDay();
        $end = $start->copy()->addMonthNoOverflow();

        $totalDays = max(1, (int) $start->diffInDays($end));
        $daysPassed = max(0, (int) $start->diffInDays($now));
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

        return view('pages.dashboard', [
            'userName' => auth()->user()->name ?? 'Budi Santoso',
            'avatarUrl' => auth()->user()->avatar ?? 'https://ui-avatars.com/api/?name=Budi+Santoso&background=A83C1D&color=fffdf8&rounded=true&bold=true',
            'summary' => ['total' => 4250000, 'income' => 7500000, 'expense' => 3250000],
            'wallet' => ['dompet' => 850000, 'bank' => 3400000],
            'periodLabel' => $start->locale('id')->translatedFormat('j M').' - '.$end->copy()->subDay()->locale('id')->translatedFormat('j M'),
            'hasInputToday' => false,
            'paydayProgress' => [
                'progress' => $progress,
                'daysLeft' => $daysLeft,
                'startLabel' => $start->locale('id')->translatedFormat('j M'),
                'endLabel' => $end->locale('id')->translatedFormat('j M'),
                'status' => $status,
            ],
            'aiAdvice' => 'Pengeluaran pada kategori **Hiburan** sudah melewati batas yang perlu diperhatikan. Sebaiknya tetapkan batas hiburan bulanan dan tunda pengeluaran non-esensial hingga periode berikutnya. Keuangan yang sehat terbentuk dari keputusan kecil yang konsisten.',
            'budgetMonitoring' => [
                ['name' => 'Makan & Minuman', 'icon' => '🍔', 'color' => '#3B82F6', 'budget' => 1500000, 'used' => 1250000],
                ['name' => 'Transportasi', 'icon' => '🚌', 'color' => '#10B981', 'budget' => 600000, 'used' => 420000],
                ['name' => 'Hiburan', 'icon' => '🎬', 'color' => '#F59E0B', 'budget' => 500000, 'used' => 560000],
                ['name' => 'Belanja', 'icon' => '🛍️', 'color' => '#8B5CF6', 'budget' => 0, 'used' => 300000],
            ],
        ]);
    }

    public function kategori(): View
    {
        return view('pages.kategori');
    }

    public function statistik(): View
    {
        return view('pages.statistik');
    }
}
