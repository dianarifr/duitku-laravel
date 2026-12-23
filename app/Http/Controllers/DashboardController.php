<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use App\Services\GeminiCoachService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboardService, GeminiCoachService $coachService): View
    {
        $user = $request->user();
        $dashboard = $dashboardService->forUser($user);

        return view('pages.dashboard', [
            'user' => $user,
            'dashboard' => $dashboard,
            'aiAdvice' => $coachService->cachedAdvice($user, $dashboard['critical_budgets']),
        ]);
    }
}
