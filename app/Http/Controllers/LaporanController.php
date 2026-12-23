<?php

namespace App\Http\Controllers;

use App\Services\LaporanService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class LaporanController extends Controller
{
    public function index(Request $request, LaporanService $laporanService): View
    {
        $user = $request->user();
        $range = $laporanService->defaultRange($user);

        $validator = Validator::make($request->query(), [
            'start' => ['nullable', 'date_format:Y-m-d'],
            'end' => ['nullable', 'date_format:Y-m-d'],
            'type' => ['nullable', Rule::in(['pemasukan', 'pengeluaran', 'mutasi'])],
            'category' => ['nullable', 'string', 'max:36'],
            'method' => ['nullable', Rule::in(['cash', 'transfer'])],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $validator->after(function ($validator) use ($request) {
            $start = $request->query('start');
            $end = $request->query('end');

            if (is_string($start) && is_string($end) && $start !== '' && $end !== '' && $end < $start) {
                $validator->errors()->add('end', 'Tanggal akhir harus sama atau setelah tanggal mulai.');
            }
        });

        $validated = $validator->validate();

        $filters = [
            'start' => $validated['start'] ?? $range['start'],
            'end' => $validated['end'] ?? $range['end'],
            'type' => $validated['type'] ?? null,
            'category' => $validated['category'] ?? null,
            'method' => $validated['method'] ?? null,
            'q' => $validated['q'] ?? null,
        ];

        $report = $laporanService->report($user, $filters);
        $rangeLabel = CarbonImmutable::parse($filters['start'])->locale('id')->translatedFormat('j M')
            .' - '
            .CarbonImmutable::parse($filters['end'])->locale('id')->translatedFormat('j M');

        return view('pages.laporan', [
            'user' => $user,
            'filters' => $filters,
            'summary' => $report['summary'],
            'transactions' => $report['transactions'],
            'categories' => $laporanService->categories($user),
            'range' => $range,
            'rangeLabel' => $rangeLabel,
        ]);
    }
}
