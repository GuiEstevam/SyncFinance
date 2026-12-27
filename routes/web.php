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

    // Rotas para Transações (rate limit: 30 req/min por usuário)
    Route::middleware('throttle:transactions')->group(function () {
        Route::resource('transactions', App\Http\Controllers\TransactionController::class);
        Route::patch('/transactions/{transaction}/approve', [App\Http\Controllers\TransactionController::class, 'approve'])->name('transactions.approve');
        Route::patch('/transactions/{transaction}/reject', [App\Http\Controllers\TransactionController::class, 'reject'])->name('transactions.reject');
        Route::patch('/transactions/{transaction}/request-review', [App\Http\Controllers\TransactionController::class, 'requestReview'])->name('transactions.request-review');
    });

    // Rotas para Comentários
    Route::post('/transactions/{transaction}/comments', [App\Http\Controllers\CommentController::class, 'store'])->name('comments.store');
    Route::patch('/comments/{comment}', [App\Http\Controllers\CommentController::class, 'update'])->name('comments.update');
    Route::delete('/comments/{comment}', [App\Http\Controllers\CommentController::class, 'destroy'])->name('comments.destroy');

    // Rotas para Metas Financeiras
    Route::resource('goals', App\Http\Controllers\GoalController::class);
    Route::post('/goals/{goal}/contribution', [App\Http\Controllers\GoalController::class, 'addContribution'])->name('goals.add-contribution');
    Route::patch('/goals/{goal}/complete', [App\Http\Controllers\GoalController::class, 'markAsCompleted'])->name('goals.mark-completed');

    // Rotas para Parceiros
    Route::prefix('partner')->name('partner.')->group(function () {
        Route::get('/', [App\Http\Controllers\PartnerController::class, 'index'])->name('index');
        Route::post('/search', [App\Http\Controllers\PartnerController::class, 'search'])->middleware('throttle:partner-search')->name('search');
        Route::post('/link', [App\Http\Controllers\PartnerController::class, 'link'])->middleware('throttle:partner-link')->name('link');
        Route::delete('/unlink', [App\Http\Controllers\PartnerController::class, 'unlink'])->name('unlink');
        Route::patch('/auto-approve-settings', [App\Http\Controllers\PartnerController::class, 'updateAutoApproveSettings'])->name('auto-approve-settings');
    });

    // Rotas para Configurações
    Route::prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [App\Http\Controllers\SettingsController::class, 'index'])->name('index');
        Route::patch('/', [App\Http\Controllers\SettingsController::class, 'update'])->name('update');
        Route::patch('/notifications', [App\Http\Controllers\SettingsController::class, 'updateNotifications'])->name('update-notifications');
        Route::patch('/approval', [App\Http\Controllers\SettingsController::class, 'updateApprovalSettings'])->name('update-approval');
        Route::patch('/theme', [App\Http\Controllers\SettingsController::class, 'updateTheme'])->name('update-theme');
    });

    // Rotas para Notificações (sistema entre parceiros; rate limit: 60 req/min)
    Route::prefix('notifications')->name('notifications.')->middleware('throttle:notifications')->group(function () {
        Route::get('/', [App\Http\Controllers\NotificationController::class, 'index'])->name('index');
        Route::get('/unread-count', [App\Http\Controllers\NotificationController::class, 'unreadCount'])->name('unread-count');
        Route::get('/recent', [App\Http\Controllers\NotificationController::class, 'recent'])->name('recent');
        Route::get('/{notification}', [App\Http\Controllers\NotificationController::class, 'show'])->name('show');
        Route::patch('/{notification}/read', [App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('mark-read');
        Route::patch('/read-all', [App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('mark-all-read');
    });
});
