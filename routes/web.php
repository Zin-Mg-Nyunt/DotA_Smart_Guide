<?php

use App\Http\Controllers\Admin\FeedbackController as AdminFeedbackController;
use App\Http\Controllers\Admin\StatsController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\HeroController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\MatchController;
use App\Http\Controllers\PreferenceController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::inertia('privacy', 'Privacy')->name('privacy');

Route::post('preferences', [PreferenceController::class, 'store'])->name('preferences.store');

Route::get('heroes', [HeroController::class, 'index'])->name('heroes.index');
Route::get('heroes/{code}', [HeroController::class, 'show'])->whereAlphaNumeric('code')->name('heroes.show');
Route::get('items', [ItemController::class, 'index'])->name('items.index');
Route::get('items/{code}', [ItemController::class, 'show'])->whereAlphaNumeric('code')->name('items.show');

Route::middleware('throttle:60,1')->prefix('api')->name('api.')->group(function () {
    Route::get('heroes', [CatalogController::class, 'heroes'])->name('heroes');
    Route::get('items', [CatalogController::class, 'items'])->name('items');
});

Route::middleware(['guest', 'throttle:10,1,google'])->prefix('auth/google')->name('google.')->group(function () {
    Route::get('redirect', [GoogleAuthController::class, 'redirect'])->name('redirect');
    Route::get('callback', [GoogleAuthController::class, 'callback'])->name('callback');
});

// Registered and verified only; every action also checks its Gate.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('heroes/{code}/builds', [HeroController::class, 'builds'])
        ->whereAlphaNumeric('code')
        ->middleware('can:view-build-recommendations')
        ->name('heroes.builds');

    Route::middleware('can:use-match-mode')->group(function () {
        Route::get('match', [MatchController::class, 'show'])
            ->middleware('throttle:60,1,match')
            ->name('match.show');
        Route::post('match/recommend', [MatchController::class, 'recommend'])
            ->middleware('throttle:30,1,recommend')
            ->name('match.recommend');
    });

    Route::get('compare', [CompareController::class, 'show'])
        ->middleware(['can:compare-heroes', 'throttle:60,1,compare'])
        ->name('compare.show');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('feedback/new', [FeedbackController::class, 'create'])->name('feedback.create');
    Route::post('feedback', [FeedbackController::class, 'store'])
        ->middleware('throttle:feedback')
        ->name('feedback.store');
});

Route::middleware(['auth', 'can:access-admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', StatsController::class)->name('stats');
    Route::get('feedback', [AdminFeedbackController::class, 'index'])->name('feedback.index');
    Route::patch('feedback/{feedback}', [AdminFeedbackController::class, 'update'])->name('feedback.update');
});

require __DIR__.'/settings.php';

// Unknown URLs: run the web middleware so the 404 page has the language and account.
Route::fallback(fn () => abort(404));
