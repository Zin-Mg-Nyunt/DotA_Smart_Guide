<?php

use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\HeroController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\MatchController;
use App\Http\Controllers\PreferenceController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Home')->name('home');

Route::post('preferences', [PreferenceController::class, 'store'])->name('preferences.store');

Route::get('heroes', [HeroController::class, 'index'])->name('heroes.index');
Route::get('heroes/{code}', [HeroController::class, 'show'])->whereAlphaNumeric('code')->name('heroes.show');
Route::get('items', [ItemController::class, 'index'])->name('items.index');
Route::get('items/{code}', [ItemController::class, 'show'])->whereAlphaNumeric('code')->name('items.show');

Route::middleware('throttle:60,1')->prefix('api')->name('api.')->group(function () {
    Route::get('heroes', [CatalogController::class, 'heroes'])->name('heroes');
    Route::get('items', [CatalogController::class, 'items'])->name('items');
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

require __DIR__.'/settings.php';

// Unknown URLs: run the web middleware so the 404 page has the language and account.
Route::fallback(fn () => abort(404));
