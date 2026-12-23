<?php

use App\Http\Controllers\AiCoachController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\RecurringPaymentController;
use App\Http\Controllers\StatistikController;
use App\Http\Controllers\TransactionController;
use App\Livewire\MutationForm;
use App\Livewire\SettingsManager;
use App\Livewire\TransactionForm;
use Illuminate\Support\Facades\Route;

Route::get('/login', fn () => view('pages.login'))->middleware('guest')->name('login');
Route::get('/auth/google/redirect', [GoogleController::class, 'redirect'])->name('auth.google.redirect');
Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('auth.google.callback');
Route::post('/logout', [GoogleController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');
    Route::delete('/transaksi/{transaction}', [TransactionController::class, 'destroy'])->name('transaksi.destroy');
    Route::post('/tagihan-rutin/{recurring}/bayar', [RecurringPaymentController::class, 'pay'])->name('recurring.pay');
    Route::post('/ai-coach', AiCoachController::class)->middleware('throttle:10,1')->name('ai-coach');
    Route::get('/kategori', SettingsManager::class)->name('kategori');
    Route::get('/statistik', StatistikController::class)->name('statistik');
    Route::get('/transaksi/baru', TransactionForm::class)->name('transaksi.baru');
    Route::get('/transaksi/{transaction}/edit', TransactionForm::class)->name('transaksi.edit');
    Route::get('/mutasi/baru', MutationForm::class)->name('mutasi.baru');
    Route::get('/mutasi/{transaction}/edit', MutationForm::class)->name('mutasi.edit');
});
