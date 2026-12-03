<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

// Voorlopige pagina's: de echte functionaliteit volgt in de PBI's voor afspraken.
class AfspraakController extends Controller
{
    public function index(): View
    {
        return view('afspraken.index');
    }

    public function create(): View
    {
        return view('afspraken.create');
    }
}
