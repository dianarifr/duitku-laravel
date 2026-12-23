<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use App\Services\GeminiCoachService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AiCoachController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboardService, GeminiCoachService $coachService): JsonResponse
    {
        $user = $request->user();
        $criticalBudgets = $dashboardService->forUser($user)['critical_budgets'];

        if ($criticalBudgets === []) {
            return response()->json(['advice' => null]);
        }

        return response()->json([
            'advice' => $coachService->advice($user, $criticalBudgets),
        ]);
    }
}
