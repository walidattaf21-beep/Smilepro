<?php

namespace App\Http\Controllers;

use App\Providers\Patienten\Index;
use App\Providers\Patienten\Show;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PatientController extends Controller
{
    public function index(): View
    {
        $index = new Index();

        return view('patienten.index', $index->index());
    }

    public function show(int $patient): View|RedirectResponse
    {
        $show = new Show();

        return $show->show($patient);
    }
}
