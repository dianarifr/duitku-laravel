<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function destroy(Request $request, string $transaction): RedirectResponse
    {
        $user = $request->user();
        $model = Transaction::query()->forUser($user)->findOrFail($transaction);

        $deletedCount = 1;

        // Mutasi tersimpan sebagai dua baris; hapus keduanya lewat related_id.
        if ($model->type === 'mutasi' && $model->related_id) {
            $deletedCount = Transaction::query()
                ->forUser($user)
                ->where(function ($query) use ($model) {
                    $query->where('id', $model->id)
                        ->orWhere('related_id', $model->related_id);
                })
                ->delete();
        } else {
            $model->delete();
        }

        return redirect()
            ->route('laporan', $request->only(['start', 'end', 'type', 'category', 'method', 'q', 'page']))
            ->with('success', $deletedCount > 1
                ? 'Kedua sisi transaksi mutasi telah dihapus.'
                : 'Transaksi telah dihapus dari laporan.');
    }
}
