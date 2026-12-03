<?php

namespace App\Http\Controllers;

use App\Providers\Patienten\Index;
use Illuminate\View\View;

class PatientController extends Controller
{
    public function index(): View
    {
        $index = new Index();

        return view('patienten.index', $index->index());
    }
}
