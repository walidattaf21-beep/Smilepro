<?php

use App\Http\Controllers\AfspraakController;
use App\Http\Controllers\AgendaController;
use App\Http\Controllers\BehandelingController;
use App\Http\Controllers\BeschikbaarheidController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FactuurController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MedischDossierController;
use App\Http\Controllers\OpenstaandeFactuurController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\RegistratieController;
use App\Http\Controllers\SessieController;
use App\Http\Controllers\UitgevoerdeBehandelingController;
use App\Http\Controllers\VrijeTijdController;
use Illuminate\Support\Facades\Route;

// Home
Route::get('/', [HomeController::class, 'index'])
    ->name('home');

// Alleen bezoekers
Route::middleware('guest')->group(function () {

    Route::get('/inloggen', [SessieController::class, 'create'])
        ->name('login');

    Route::post('/inloggen', [SessieController::class, 'store'])
        ->name('login.store');

    Route::get('/registreren', [RegistratieController::class, 'create'])
        ->name('registreren');

    Route::post('/registreren', [RegistratieController::class, 'store'])
        ->name('registreren.store');
});

// Alle ingelogde gebruikers
Route::middleware('auth')->group(function () {

    Route::post('/uitloggen', [SessieController::class, 'destroy'])
        ->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');
});

// Alleen patiënten
Route::middleware(['auth', 'rol:patient'])->group(function () {

    Route::get('/vrije-tijden', [VrijeTijdController::class, 'index'])
        ->name('vrije-tijden.index');

    Route::get('/afspraken/maken/{tijdslot}', [AfspraakController::class, 'create'])
        ->whereNumber('tijdslot')
        ->name('afspraken.create');

    Route::post('/afspraken', [AfspraakController::class, 'store'])
        ->name('afspraken.store');

    Route::get('/mijn-facturen', [FactuurController::class, 'index'])
        ->name('facturen.index');
});

// Alleen tandartsen
Route::middleware(['auth', 'rol:tandarts'])->group(function () {

    Route::get('/agenda', [AgendaController::class, 'index'])
        ->name('agenda.index');

    Route::get('/beschikbaarheid', [BeschikbaarheidController::class, 'create'])
        ->name('beschikbaarheid.create');

    Route::post('/beschikbaarheid', [BeschikbaarheidController::class, 'store'])
        ->name('beschikbaarheid.store');

    // User story 1: Medisch dossier bekijken (READ)
    Route::get('/medisch-dossier/{patient}', [MedischDossierController::class, 'show'])
        ->whereNumber('patient')
        ->name('medische-dossiers.show');

    // User story 2: Behandeling registreren (CREATE)
    Route::get('/behandeling-registreren/{afspraak}', [UitgevoerdeBehandelingController::class, 'create'])
        ->whereNumber('afspraak')
        ->name('uitgevoerde-behandelingen.create');

    Route::post('/behandeling-registreren', [UitgevoerdeBehandelingController::class, 'store'])
        ->name('uitgevoerde-behandelingen.store');
});

// Tandartsen en assistenten
Route::middleware(['auth', 'rol:tandarts,assistent'])->group(function () {

    // Patiënten bekijken (READ)
    Route::get('/patienten', [PatientController::class, 'index'])
        ->name('patienten.index');

    Route::get('/patienten/{patient}', [PatientController::class, 'show'])
        ->whereNumber('patient')
        ->name('patienten.show');

    // Behandelingenoverzicht bekijken (READ)
    Route::get('/behandelingen/overzicht', [UitgevoerdeBehandelingController::class, 'index'])
        ->name('uitgevoerde-behandelingen.index');
});

// Alleen assistenten
Route::middleware(['auth', 'rol:assistent'])->group(function () {

    // User story 3: Behandeling toevoegen (CREATE)
    Route::get('/behandelingen/toevoegen', [BehandelingController::class, 'create'])
        ->name('behandelingen.create');

    Route::post('/behandelingen', [BehandelingController::class, 'store'])
        ->name('behandelingen.store');

    // User story 4: Patiëntgegevens wijzigen (UPDATE)
    Route::get('/patienten/{patient}/wijzigen', [PatientController::class, 'edit'])
        ->whereNumber('patient')
        ->name('patienten.edit');

    Route::put('/patienten/{patient}', [PatientController::class, 'update'])
        ->whereNumber('patient')
        ->name('patienten.update');

    // Facturen
    Route::get('/facturen/aanmaken', [FactuurController::class, 'create'])
        ->name('facturen.create');

    Route::post('/facturen', [FactuurController::class, 'store'])
        ->name('facturen.store');

    Route::get('/facturen/openstaand', [OpenstaandeFactuurController::class, 'index'])
        ->name('openstaande-facturen.index');
});