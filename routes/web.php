<?php

use Addons\Statistik\Statistics;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Läuft schon hinter web, auth, verified und addon:statistik.
Route::get('statistik', function () {
    /** @var User $user */
    $user = auth()->user();

    return Inertia::render('statistik::Index', Statistics::for($user));
})->name('statistik.index');
