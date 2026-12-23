<?php

namespace App\Http\Controllers;

use App\Services\StatistikService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class StatistikController extends Controller
{
    public function __invoke(Request $request, StatistikService $statistikService): View
    {
        $type = $request->query('type') === 'pemasukan' ? 'pemasukan' : 'pengeluaran';

        return view('pages.statistik', [
            'type' => $type,
            'stats' => $statistikService->forUser($request->user(), $type),
        ]);
    }
}
