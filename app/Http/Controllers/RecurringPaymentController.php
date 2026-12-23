<?php

namespace App\Http\Controllers;

use App\Models\RecurringTransaction;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RecurringPaymentController extends Controller
{
    public function pay(Request $request, string $recurring): RedirectResponse
    {
        $user = $request->user();
        $model = RecurringTransaction::query()->forUser($user)->findOrFail($recurring);

        if (! $model->is_active) {
            return back()->with('error', 'Tagihan rutin ini sedang tidak aktif.');
        }

        $note = '[Rutin] '.trim((string) ($model->note ?? 'Tagihan rutin'));

        $alreadyPaidToday = Transaction::query()
            ->forUser($user)
            ->whereDate('date', now()->toDateString())
            ->where('note', $note)
            ->exists();

        if ($alreadyPaidToday) {
            return back()->with('error', 'Tagihan rutin ini sudah dibayar hari ini.');
        }

        DB::transaction(function () use ($model, $user, $note) {
            Transaction::create([
                'user_id' => $user->id,
                'category_id' => $model->category_id,
                'amount' => $model->amount,
                'note' => $note,
                'date' => now()->toDateString(),
                'type' => 'pengeluaran',
                'payment_method' => $model->payment_method,
            ]);

            // Kolom last_processed_at bertipe string(7) berisi periode YYYY-MM.
            $model->forceFill(['last_processed_at' => now()->format('Y-m')])->save();
        });

        return back()->with('success', 'Tagihan rutin '.$model->note.' berhasil dicatat sebagai pengeluaran.');
    }
}
