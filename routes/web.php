<?php

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
})->name('welcome');

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
    
    // Rotas para Categorias
    Route::resource('categories', App\Http\Controllers\CategoryController::class);
    Route::patch('/categories/{category}/toggle', [App\Http\Controllers\CategoryController::class, 'toggle'])->name('categories.toggle');
    
    // Rotas para Transações
    Route::resource('transactions', App\Http\Controllers\TransactionController::class);
    Route::patch('/transactions/{transaction}/approve', [App\Http\Controllers\TransactionController::class, 'approve'])->name('transactions.approve');
    Route::patch('/transactions/{transaction}/reject', [App\Http\Controllers\TransactionController::class, 'reject'])->name('transactions.reject');
    
    // Rotas para estatísticas e métricas financeiras
    Route::get('/transactions/statistics', [App\Http\Controllers\TransactionController::class, 'statistics'])->name('transactions.statistics');
    Route::get('/transactions/balance-history', [App\Http\Controllers\TransactionController::class, 'balanceHistory'])->name('transactions.balance-history');
    Route::get('/transactions/financial-metrics', [App\Http\Controllers\TransactionController::class, 'financialMetrics'])->name('transactions.financial-metrics');
    
    // Rotas para Parceiros
    Route::prefix('partner')->name('partner.')->group(function () {
        Route::get('/', [App\Http\Controllers\PartnerController::class, 'index'])->name('index');
        Route::post('/search', [App\Http\Controllers\PartnerController::class, 'search'])->name('search');
        Route::post('/link', [App\Http\Controllers\PartnerController::class, 'link'])->name('link');
        Route::delete('/unlink', [App\Http\Controllers\PartnerController::class, 'unlink'])->name('unlink');
        Route::patch('/auto-approve-settings', [App\Http\Controllers\PartnerController::class, 'updateAutoApproveSettings'])->name('auto-approve-settings');
    });
});
