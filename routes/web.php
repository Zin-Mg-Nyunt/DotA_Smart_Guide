<?php

use App\Http\Controllers\PreferenceController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Home')->name('home');

Route::post('preferences', [PreferenceController::class, 'store'])->name('preferences.store');

// Placeholders until the Hero/Item (M3) and Match/Compare (M5) pages exist.
Route::inertia('heroes', 'ComingSoon', ['section' => 'heroes'])->name('heroes.index');
Route::inertia('items', 'ComingSoon', ['section' => 'items'])->name('items.index');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('match', 'ComingSoon', ['section' => 'match'])
        ->middleware('can:use-match-mode')
        ->name('match.show');

    Route::inertia('compare', 'ComingSoon', ['section' => 'compare'])
        ->middleware('can:compare-heroes')
        ->name('compare.show');
});

require __DIR__.'/settings.php';
