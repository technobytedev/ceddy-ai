<?php

use App\Http\Controllers\ChatbotController;
use App\Models\Chatbot;
use App\Support\Preview\PreviewData;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::inertia('/', 'welcome')->name('home');
Route::get('pricing', fn () => Inertia::render('pricing', [
    'pricing' => PreviewData::pricing(),
]))->name('pricing');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', fn () => Inertia::render('dashboard', PreviewData::userDashboard()))
        ->name('dashboard');

    Route::get('chatbots', [ChatbotController::class, 'index'])->name('chatbots.index');
    Route::get('chatbots/create', [ChatbotController::class, 'create'])->name('chatbots.create');
    Route::post('chatbots', [ChatbotController::class, 'store'])->name('chatbots.store');
    Route::get('chatbots/{chatbot}', [ChatbotController::class, 'show'])->name('chatbots.show');
    Route::get('chatbots/{chatbot}/edit', [ChatbotController::class, 'edit'])->name('chatbots.edit');
    Route::put('chatbots/{chatbot}', [ChatbotController::class, 'update'])->name('chatbots.update');
    Route::get('chatbots/{chatbot}/preview', function (Chatbot $chatbot) {
        Gate::authorize('view', $chatbot);

        $preview = PreviewData::widgetPreview($chatbot->slug);
        $preview['chatbot'] = [
            ...$preview['chatbot'],
            'id' => $chatbot->id,
            'name' => $chatbot->name,
            'domain' => $chatbot->domain,
        ];

        return Inertia::render('chatbots/preview', [
            'preview' => $preview,
        ]);
    })->name('chatbots.preview');

    Route::get('usage', fn () => Inertia::render('usage', [
        'summary' => PreviewData::usageSummary(),
    ]))->name('usage');

    Route::get('billing', fn () => Inertia::render('billing', [
        'billing' => PreviewData::billing(),
    ]))->name('billing');

    Route::redirect('admin', '/admin/dashboard');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('dashboard', fn () => Inertia::render('admin/dashboard', PreviewData::adminDashboard()))
            ->name('dashboard');

        Route::get('users', fn () => Inertia::render('admin/users/index', [
            'users' => PreviewData::adminUsers(),
        ]))->name('users.index');

        Route::get('users/{user}', fn (string $user) => Inertia::render('admin/users/show', [
            'user' => PreviewData::adminUserDetail($user),
        ]))->name('users.show');

        Route::get('chatbots', fn () => Inertia::render('admin/chatbots/index', [
            'chatbots' => PreviewData::adminChatbots(),
        ]))->name('chatbots.index');

        Route::get('chatbots/{chatbot}', fn (string $chatbot) => Inertia::render('admin/chatbots/show', [
            'chatbot' => PreviewData::adminChatbotDetail($chatbot),
        ]))->name('chatbots.show');

        Route::get('billing', fn () => Inertia::render('admin/billing', [
            'billing' => PreviewData::adminBilling(),
        ]))->name('billing');

        Route::get('settings', fn () => Inertia::render('admin/settings', [
            'settings' => PreviewData::adminSettings(),
        ]))->name('settings');
    });
});

require __DIR__.'/settings.php';
