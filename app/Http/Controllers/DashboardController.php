<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class DashboardController extends Controller
{
    // Nog geen provider nodig: deze pagina haalt niets uit de database op.
    public function index(): View
    {
        return view('dashboard.index');
    }
}
