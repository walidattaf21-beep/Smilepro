<?php

use App\Http\Controllers\AfspraakController;
use App\Http\Controllers\BeschikbaarheidController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\RegistratieController;
use App\Http\Controllers\SessieController;
use App\Http\Controllers\VrijeTijdController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

// Alleen voor bezoekers die nog niet zijn ingelogd; wie al is ingelogd gaat naar het dashboard.
Route::middleware('guest')->group(function () {
    Route::get('/inloggen', [SessieController::class, 'create'])->name('login');
    Route::post('/inloggen', [SessieController::class, 'store'])->name('login.store');
    Route::get('/registreren', [RegistratieController::class, 'create'])->name('registreren');
    Route::post('/registreren', [RegistratieController::class, 'store'])->name('registreren.store');
});

// Alleen voor ingelogde gebruikers; een gast wordt naar de route 'login' gestuurd.
Route::middleware('auth')->group(function () {
    Route::post('/uitloggen', [SessieController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/afspraken', [AfspraakController::class, 'index'])->name('afspraken.index');
    Route::get('/afspraken/maken', [AfspraakController::class, 'create'])->name('afspraken.create');
});

// Alleen voor patiënten (middleware ControleerRol); een andere rol krijgt foutcode 403.
Route::middleware(['auth', 'rol:patient'])->group(function () {
    Route::get('/vrije-tijden', [VrijeTijdController::class, 'index'])->name('vrije-tijden.index');
});

// Alleen voor tandartsen (middleware ControleerRol); een andere rol krijgt foutcode 403.
Route::middleware(['auth', 'rol:tandarts'])->group(function () {
    Route::get('/beschikbaarheid', [BeschikbaarheidController::class, 'create'])->name('beschikbaarheid.create');
    Route::post('/beschikbaarheid', [BeschikbaarheidController::class, 'store'])->name('beschikbaarheid.store');
});
